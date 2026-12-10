<?php

namespace App\Services;

use App\Models\AssessmentSession;
use App\Models\Cohort;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use LogicException;

class CohortClassCodeService
{
    public function __construct(
        protected AdminAuditService $audit,
    ) {}

    public function normalizeCode(?string $raw): string
    {
        return strtoupper(preg_replace('/\s+/', '', trim((string) $raw)) ?? '');
    }

    public function findJoinableCohort(string $rawCode): ?Cohort
    {
        $code = $this->normalizeCode($rawCode);

        if ($code === '') {
            return null;
        }

        return Cohort::query()
            ->active()
            ->where('class_code', $code)
            ->where('class_code_enabled', true)
            ->first();
    }

    public function regenerate(User $actor, Cohort $cohort): Cohort
    {
        return DB::transaction(function () use ($actor, $cohort): Cohort {
            $cohort = Cohort::query()->lockForUpdate()->findOrFail($cohort->cohort_id);

            if ($cohort->archived_at !== null) {
                throw new LogicException('Unarchive this cohort before regenerating its class code.');
            }

            $oldCode = $cohort->class_code;
            $cohort->class_code = Cohort::generateUniqueClassCode();
            $cohort->save();

            if (in_array($actor->role, ['admin', 'dean'], true)) {
                $this->audit->record($actor, 'cohort.class_code_regenerated', $cohort, [
                    'class_code' => ['old' => $oldCode, 'new' => $cohort->class_code],
                ]);
            }

            return $cohort;
        });
    }

    public function setEnabled(User $actor, Cohort $cohort, bool $enabled): Cohort
    {
        return DB::transaction(function () use ($actor, $cohort, $enabled): Cohort {
            $cohort = Cohort::query()->lockForUpdate()->findOrFail($cohort->cohort_id);

            if ($cohort->archived_at !== null) {
                throw new LogicException('Archived cohorts cannot accept students via class code.');
            }

            $old = (bool) $cohort->class_code_enabled;
            $cohort->class_code_enabled = $enabled;
            $cohort->save();

            if ($old !== $enabled && in_array($actor->role, ['admin', 'dean'], true)) {
                $this->audit->record($actor, 'cohort.class_code_toggled', $cohort, [
                    'class_code_enabled' => ['old' => $old, 'new' => $enabled],
                ]);
            }

            return $cohort;
        });
    }

    public function joinByCode(User $student, string $rawCode): Cohort
    {
        if ($student->role !== 'student') {
            throw new LogicException('Only student accounts can join a cohort using a class code.');
        }

        $code = $this->normalizeCode($rawCode);

        if ($code === '') {
            throw new LogicException('Please enter a valid cohort class code.');
        }

        return DB::transaction(function () use ($student, $code): Cohort {
            $student = User::query()->lockForUpdate()->findOrFail($student->user_id);

            $cohort = Cohort::query()
                ->where('class_code', $code)
                ->first();

            if (! $cohort || $cohort->archived_at !== null) {
                throw new LogicException('That class code was not found or belongs to an archived cohort.');
            }

            if (! $cohort->class_code_enabled) {
                throw new LogicException('Joining this cohort via class code is currently locked. Ask your faculty advisor or dean.');
            }

            if ($student->cohort_id === $cohort->cohort_id) {
                throw new LogicException("You are already a member of {$cohort->cohort_name}.");
            }

            if ($student->cohort_id !== null) {
                $researchLocked = AssessmentSession::query()
                    ->where('user_id', $student->user_id)
                    ->whereIn('research_phase', ['pre_test', 'post_test'])
                    ->exists();

                if ($researchLocked) {
                    throw new LogicException('You cannot switch cohorts after starting a diagnostic or mock board exam.');
                }
            }

            $student->forceFill(['cohort_id' => $cohort->cohort_id])->save();

            return $cohort;
        });
    }
}
