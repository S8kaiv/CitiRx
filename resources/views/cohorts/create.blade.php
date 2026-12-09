@php
    $academicYears = \App\Models\Cohort::selectableAcademicYears();
    $selectedAcademicYear = old('academic_year', $academicYears[0] ?? '');
@endphp

<x-app-layout>
    <x-slot name="header">
        <x-ui.page-header title="Create cohort">
            <x-slot:actions>
                <x-ui.button variant="secondary" :href="route('dean.cohorts.index')">Back to cohorts</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot>

    <div class="mx-auto max-w-2xl px-4 py-6 sm:px-6">
        <x-ui.card>
            <form method="POST" action="{{ route('dean.cohorts.store') }}" class="space-y-5">
                @csrf

                <x-ui.field name="cohort_name" label="Cohort name" placeholder="Example: BS Pharmacy Batch 2027" maxlength="100" required />

                <div class="space-y-1.5">
                    <label for="academic_year" class="block text-sm font-bold text-ink">
                        Academic year <span class="text-danger-ink" aria-hidden="true">*</span>
                    </label>
                    <select id="academic_year" name="academic_year" required class="ui-field-control">
                        @foreach ($academicYears as $year)
                            <option value="{{ $year }}" @selected($selectedAcademicYear === $year)>
                                {{ $year }}
                            </option>
                        @endforeach
                    </select>
                    <p class="text-xs text-ink-muted">Only the current and upcoming academic years can be selected.</p>
                    @error('academic_year')
                        <p class="text-xs font-semibold text-danger-ink" role="alert">{{ $message }}</p>
                    @enderror
                </div>

                <x-ui.field name="target_phle_date" label="Target PhLE date (optional)" type="date" :min="now('Asia/Manila')->toDateString()" />

                <p class="text-sm text-ink-muted">Creating a cohort does not open a post-test window or change any existing student or Faculty assignment.</p>

                <div class="flex flex-wrap gap-3">
                    <x-ui.button type="submit">Create cohort</x-ui.button>
                    <x-ui.button variant="secondary" :href="route('dean.cohorts.index')">Cancel</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-app-layout>
