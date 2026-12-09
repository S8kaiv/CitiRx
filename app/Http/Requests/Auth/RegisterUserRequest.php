<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use App\Rules\AcceptableEmailDomain;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;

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

            'terms' => [
                'accepted',
            ],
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

        $this->merge([
            'student_id' => $this->normalizeStudentId($this->input('student_id')),
            'first_name' => $this->normalizeName($this->input('first_name')),
            'middle_name' => $middleName === '' ? null : $middleName,
            'last_name' => $this->normalizeName($this->input('last_name')),
            'email' => $this->normalizeEmail($this->input('email')),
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
