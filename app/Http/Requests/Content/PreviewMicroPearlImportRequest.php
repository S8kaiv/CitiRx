<?php

namespace App\Http\Requests\Content;

use Illuminate\Foundation\Http\FormRequest;

class PreviewMicroPearlImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return in_array(
            $this->user()?->role,
            ['admin', 'dean', 'faculty'],
            true,
        );
    }

    public function rules(): array
    {
        return [
            'csv' => [
                'required',
                'file',
                'extensions:csv,xlsx',
                'mimes:csv,txt,xlsx',
                'max:2048',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'csv.extensions' => 'Upload an Excel (.xlsx) or UTF-8 .csv file.',
            'csv.max' => 'The Micro Pearl file must not exceed 2 MB.',
        ];
    }
}
