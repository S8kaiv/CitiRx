<?php

namespace App\Http\Requests\Admin;

use App\Models\Cohort;
use Illuminate\Validation\Rule;
use Override;

class UpdateCohortRequest extends AdminRequest
{
    public function rules(): array
    {
        /** @var Cohort $cohort */
        $cohort = $this->route('cohort');

        return [
            'cohort_name' => [
                'required',
                'string',
                'max:100',
                Rule::unique(
                    'cohorts',
                    'cohort_name',
                )
                    ->where(
                        fn ($query) => $query->where(
                            'academic_year',
                            $this->input('academic_year'),
                        ),
                    )
                    ->ignore(
                        $cohort->cohort_id,
                        'cohort_id',
                    ),
            ],
            'academic_year' => [
                'required',
                'string',
                'max:20',
                Rule::in(Cohort::selectableAcademicYears($cohort->academic_year)),
            ],
            'target_phle_date' => [
                'nullable',
                'date',
                function (string $attribute, mixed $value, \Closure $fail) use ($cohort): void {
                    $existing = $cohort->target_phle_date?->format('Y-m-d');
                    $today = now('Asia/Manila')->toDateString();

                    if ($value !== null && $value !== $existing && $value < $today) {
                        $fail('Target PhLE date cannot be in the past.');
                    }
                },
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    #[Override]
    public function messages(): array
    {
        return [
            'academic_year.in' => 'Select the current or an upcoming academic year',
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
