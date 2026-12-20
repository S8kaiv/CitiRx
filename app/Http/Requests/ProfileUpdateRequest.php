<?php

namespace App\Http\Requests;

use App\Http\Requests\Auth\RegisterUserRequest;
use App\Models\User;
use App\Rules\AcceptableEmailDomain;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfileUpdateRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $currentEmail = mb_strtolower((string) $this->user()?->email);
        $submittedEmail = mb_strtolower(trim((string) $this->input('email')));
        $emailChanged = $submittedEmail !== '' && $submittedEmail !== $currentEmail;

        return [
            'first_name' => [
                'required',
                'string',
                'max:100',
                'regex:'.RegisterUserRequest::NAME_REGEX,
            ],

            'middle_name' => [
                'nullable',
                'string',
                'max:100',
                'regex:'.RegisterUserRequest::NAME_REGEX,
            ],

            'last_name' => [
                'required',
                'string',
                'max:100',
                'regex:'.RegisterUserRequest::NAME_REGEX,
            ],

            'email' => [
                'required',
                'string',
                'lowercase',
                'email:rfc',
                'max:255',
                Rule::when($emailChanged, [new AcceptableEmailDomain]),
                Rule::unique(User::class)->ignore($this->user()),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'first_name.regex' => 'First name cannot contain numbers or special symbols.',
            'middle_name.regex' => 'Middle name cannot contain numbers or special symbols.',
            'last_name.regex' => 'Last name cannot contain numbers or special symbols.',
        ];
    }
}
