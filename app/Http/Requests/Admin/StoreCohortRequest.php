<?php

namespace App\Http\Requests\Admin;

use App\Models\Cohort;
use Illuminate\Validation\Rule;

class StoreCohortRequest extends AdminRequest
{
    public function rules(): array
    {
        return [
            'cohort_name' => [
                'required',
                'string',
                'max:100',
                Rule::unique(
                    'cohorts',
                    'cohort_name',
                )->where(
                    fn ($query) => $query->where(
                        'academic_year',
                        $this->input('academic_year'),
                    ),
                ),
            ],
            'academic_year' => [
                'required',
                'string',
                'max:20',
                Rule::in(Cohort::selectableAcademicYears()),
            ],
            'target_phle_date' => [
                'nullable',
                'date',
                'after_or_equal:today',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'academic_year.in' => 'Select the current or an upcoming academic year.',
            'target_phle_date.after_or_equal' => 'Target PhLE date cannot be in the past.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'cohort_name' => trim(
                (string) $this->input('cohort_name'),
            ),
            'academic_year' => trim(
                (string) $this->input('academic_year'),
            ),
            'target_phle_date' => $this->input(
                'target_phle_date',
            ) ?: null,
        ]);
    }
}
