<?php

namespace App\Http\Requests\Auth;

use App\Models\EnrolledStudent;
use App\Models\User;
use App\Rules\AcceptableEmailDomain;
use App\Services\CohortClassCodeService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\Validation\Validator;

class RegisterUserRequest extends FormRequest
{
    public const NAME_REGEX = "/^[\p{L}\s'\-\.]+$/u";

    public const STUDENT_ID_REGEX = '/^\d{2}-QC\d{5}$/';

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'student_id' => [
                'required',
                'string',
                'max:50',
                'regex:'.self::STUDENT_ID_REGEX,
                Rule::unique(User::class, 'student_id'),
            ],

            'first_name' => [
                'required',
                'string',
                'max:100',
                'regex:'.self::NAME_REGEX,
            ],

            'middle_name' => [
                'nullable',
                'string',
                'max:100',
                'regex:'.self::NAME_REGEX,
            ],

            'last_name' => [
                'required',
                'string',
                'max:100',
                'regex:'.self::NAME_REGEX,
            ],

            'email' => [
                'required',
                'string',
                'max:255',
                'email:rfc',
                new AcceptableEmailDomain,
                Rule::unique(User::class, 'email'),
            ],

            'password' => [
                'required',
                'confirmed',
                Rules\Password::defaults(),
            ],

            'class_code' => [
                'nullable',
                'string',
                'max:20',
            ],

            'terms' => [
                'accepted',
            ],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (! $validator->errors()->hasAny(['student_id', 'first_name', 'last_name'])) {
                    $roster = EnrolledStudent::query()
                        ->where('student_id', (string) $this->input('student_id'))
                        ->first();

                    if (! $roster) {
                        $validator->errors()->add(
                            'student_id',
                            'This student number is not on the official enrolled student roster. Please contact your administrator or dean.',
                        );
                    } elseif ($roster->isClaimed()) {
                        $validator->errors()->add(
                            'student_id',
                            'This student number has already been claimed by an existing CitiRx account.',
                        );
                    } elseif (! $roster->matchesIdentity((string) $this->input('first_name'), (string) $this->input('last_name'))) {
                        $validator->errors()->add(
                            'last_name',
                            'Your first and last name do not match the official school record for this student number.',
                        );
                    }
                }

                $code = $this->input('class_code');
                if (is_string($code) && $code !== '') {
                    $cohort = app(CohortClassCodeService::class)->findJoinableCohort($code);
                    if (! $cohort) {
                        $validator->errors()->add(
                            'class_code',
                            'That class code is invalid, archived, or currently locked.',
                        );
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'student_id.required' => 'Please enter your student number.',
            'student_id.regex' => 'Use the format YY-QCNNNNN (for example, 22-QC00123).',
            'student_id.unique' => 'This student number is already registered in CitiRx.',
            'first_name.regex' => 'First name cannot contain numbers or special symbols.',
            'middle_name.regex' => 'Middle name cannot contain numbers or special symbols.',
            'last_name.regex' => 'Last name cannot contain numbers or special symbols.',
            'terms.accepted' => 'Please agree to the Terms of Service and Privacy Policy to continue.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $middleName = $this->normalizeName($this->input('middle_name'));
        $classCode = strtoupper(preg_replace('/\s+/', '', trim((string) $this->input('class_code'))) ?? '');

        $this->merge([
            'student_id' => $this->normalizeStudentId($this->input('student_id')),
            'first_name' => $this->normalizeName($this->input('first_name')),
            'middle_name' => $middleName === '' ? null : $middleName,
            'last_name' => $this->normalizeName($this->input('last_name')),
            'email' => $this->normalizeEmail($this->input('email')),
            'class_code' => $classCode === '' ? null : $classCode,
        ]);
    }

    private function normalizeStudentId(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return strtoupper(trim($value));
    }

    private function normalizeName(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return trim(preg_replace('/\s+/u', ' ', $value) ?? $value);
    }

    private function normalizeEmail(mixed $value): mixed
    {
        if (! is_string($value)) {
            return $value;
        }

        return mb_strtolower(trim($value));
    }
}
