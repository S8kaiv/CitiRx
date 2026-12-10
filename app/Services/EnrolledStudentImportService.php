<?php

namespace App\Services;

use App\Http\Requests\Auth\RegisterUserRequest;
use App\Models\Cohort;
use App\Models\EnrolledStudent;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EnrolledStudentImportService
{
    /** @var list<string> */
    public const HEADERS = [
        'student_id',
        'first_name',
        'middle_name',
        'last_name',
        'cohort_name',
    ];

    public function __construct(
        protected TabularImportReader $reader,
        protected AdminAuditService $audit,
    ) {}

    /**
     * Parse and validate an uploaded .xlsx or .csv student roster without writing to the database.
     *
     * @return array{
     *     filename: string,
     *     valid_rows: list<array{row_number: int, student_id: string, first_name: string, middle_name: ?string, last_name: string, cohort_id: ?string, cohort_name: ?string}>,
     *     error_rows: list<array{row_number: int, student_id: string, full_name: string, errors: list<string>}>
     * }
     */
    public function preview(UploadedFile $file, ?string $defaultCohortId = null): array
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: 'xlsx');

        $parsed = $this->reader->read(
            $file->getRealPath(),
            $extension,
            self::HEADERS,
            preferredSheets: ['Students'],
            maxRows: 500,
            field: 'file',
        );

        $normalizedHeaders = array_map('mb_strtolower', $parsed['headers']);
        if ($normalizedHeaders !== self::HEADERS) {
            throw ValidationException::withMessages([
                'file' => [
                    'Invalid column headers. Expected: '.implode(', ', self::HEADERS).'. Please use the downloaded Excel template.',
                ],
            ]);
        }

        if ($parsed['rows'] === []) {
            throw ValidationException::withMessages([
                'file' => ['The uploaded file has no student rows to import.'],
            ]);
        }

        $activeCohorts = Cohort::query()->active()->get(['cohort_id', 'cohort_name']);
        $cohortsByName = $activeCohorts->keyBy(fn (Cohort $c): string => mb_strtolower(trim($c->cohort_name)));
        $defaultCohort = $defaultCohortId ? $activeCohorts->firstWhere('cohort_id', $defaultCohortId) : null;

        $existingRosterIds = EnrolledStudent::query()
            ->pluck('student_id')
            ->map(fn (string $id): string => strtoupper(trim($id)))
            ->flip()
            ->all();

        $existingUserIds = User::withTrashed()
            ->whereNotNull('student_id')
            ->pluck('student_id')
            ->map(fn (string $id): string => strtoupper(trim($id)))
            ->flip()
            ->all();

        $seenInFile = [];
        $validRows = [];
        $errorRows = [];

        foreach ($parsed['rows'] as $row) {
            $rowNum = $row['row_number'];
            $cells = $row['cells'];

            $studentId = strtoupper(trim($cells[0] ?? ''));
            $firstName = $this->cleanName($cells[1] ?? '');
            $middleName = $this->cleanName($cells[2] ?? '');
            $lastName = $this->cleanName($cells[3] ?? '');
            $cohortNameInput = trim($cells[4] ?? '');

            $errors = [];

            if ($studentId === '') {
                $errors[] = 'Student number is required.';
            } elseif (! preg_match(RegisterUserRequest::STUDENT_ID_REGEX, $studentId)) {
                $errors[] = 'Student number must follow YY-QCNNNNN (e.g. 22-QC00123).';
            } elseif (isset($seenInFile[$studentId])) {
                $errors[] = "Duplicate student number in this file (first seen on row {$seenInFile[$studentId]}).";
            } elseif (isset($existingRosterIds[$studentId])) {
                $errors[] = 'Student number is already on the official roster.';
            } elseif (isset($existingUserIds[$studentId])) {
                $errors[] = 'A CitiRx account already exists with this student number.';
            }

            if ($firstName === '') {
                $errors[] = 'First name is required.';
            } elseif (! preg_match(RegisterUserRequest::NAME_REGEX, $firstName)) {
                $errors[] = 'First name cannot contain numbers or special symbols.';
            }

            if ($middleName !== '' && ! preg_match(RegisterUserRequest::NAME_REGEX, $middleName)) {
                $errors[] = 'Middle name cannot contain numbers or special symbols.';
            }

            if ($lastName === '') {
                $errors[] = 'Last name is required.';
            } elseif (! preg_match(RegisterUserRequest::NAME_REGEX, $lastName)) {
                $errors[] = 'Last name cannot contain numbers or special symbols.';
            }

            $resolvedCohort = $defaultCohort;
            if ($cohortNameInput !== '') {
                $matched = $cohortsByName->get(mb_strtolower($cohortNameInput));
                if (! $matched) {
                    $errors[] = "Active cohort \"{$cohortNameInput}\" was not found.";
                } else {
                    $resolvedCohort = $matched;
                }
            }

            if ($studentId !== '' && ! isset($seenInFile[$studentId])) {
                $seenInFile[$studentId] = $rowNum;
            }

            if ($errors !== []) {
                $errorRows[] = [
                    'row_number' => $rowNum,
                    'student_id' => $studentId !== '' ? $studentId : '—',
                    'full_name' => trim("{$firstName} {$middleName} {$lastName}") ?: '—',
                    'errors' => $errors,
                ];

                continue;
            }

            $validRows[] = [
                'row_number' => $rowNum,
                'student_id' => $studentId,
                'first_name' => $firstName,
                'middle_name' => $middleName !== '' ? $middleName : null,
                'last_name' => $lastName,
                'cohort_id' => $resolvedCohort?->cohort_id,
                'cohort_name' => $resolvedCohort?->cohort_name,
            ];
        }

        return [
            'filename' => $file->getClientOriginalName(),
            'valid_rows' => $validRows,
            'error_rows' => $errorRows,
        ];
    }

    /**
     * Persist validated roster rows inside a transaction and audit the import.
     *
     * @param  list<array{student_id: string, first_name: string, middle_name: ?string, last_name: string, cohort_id: ?string}>  $validRows
     */
    public function commit(User $actor, array $validRows): int
    {
        if ($validRows === []) {
            return 0;
        }

        return DB::transaction(function () use ($actor, $validRows): int {
            $inserted = 0;
            $firstInserted = null;

            foreach ($validRows as $row) {
                $alreadyExists = EnrolledStudent::query()
                    ->where('student_id', $row['student_id'])
                    ->exists();

                if ($alreadyExists) {
                    continue;
                }

                $record = EnrolledStudent::query()->create([
                    'student_id' => $row['student_id'],
                    'first_name' => $row['first_name'],
                    'middle_name' => $row['middle_name'] ?? null,
                    'last_name' => $row['last_name'],
                    'cohort_id' => $row['cohort_id'] ?? null,
                    'uploaded_by' => $actor->user_id,
                ]);

                $firstInserted ??= $record;
                $inserted++;
            }

            if ($inserted > 0 && $firstInserted && in_array($actor->role, ['admin', 'dean'], true)) {
                $this->audit->record($actor, 'enrolled_students.bulk_imported', $firstInserted, [
                    'imported_count' => ['old' => 0, 'new' => $inserted],
                ]);
            }

            return $inserted;
        });
    }

    private function cleanName(string $value): string
    {
        return trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
    }
}
