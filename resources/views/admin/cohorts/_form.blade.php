@php
    $editing = isset($cohort);

    $cohortName = old(
        'cohort_name',
        $editing ? $cohort->cohort_name : '',
    );

    $academicYears = \App\Models\Cohort::selectableAcademicYears(
        $editing ? $cohort->academic_year : null,
    );

    $academicYear = old(
        'academic_year',
        $editing ? $cohort->academic_year : ($academicYears[0] ?? ''),
    );

    $targetPhleDate = old(
        'target_phle_date',
        $editing ? $cohort->target_phle_date?->format('Y-m-d') : '',
    );
@endphp

<div class="space-y-5">
    <x-ui.field
        name="cohort_name"
        label="Cohort name"
        :value="$cohortName"
        maxlength="100"
        autocomplete="off"
        placeholder="Example: BS Pharmacy Batch 2027"
        required
    />

    <div class="space-y-1.5">
        <label for="academic_year" class="block text-sm font-bold text-ink">
            Academic year <span class="text-danger-ink" aria-hidden="true">*</span>
        </label>
        <select
            id="academic_year"
            name="academic_year"
            required
            class="ui-field-control"
        >
            @foreach ($academicYears as $year)
                <option value="{{ $year }}" @selected($academicYear === $year)>
                    {{ $year }}
                </option>
            @endforeach
        </select>
        <p class="text-xs text-ink-muted">Only the current and upcoming academic years can be selected.</p>
        @error('academic_year')
            <p class="text-xs font-semibold text-danger-ink" role="alert">{{ $message }}</p>
        @enderror
    </div>

    @php
        $todayManila = now('Asia/Manila')->toDateString();
        $minTargetDate = (! $editing || ! $targetPhleDate || $targetPhleDate >= $todayManila)
            ? $todayManila
            : null;
    @endphp

    <x-ui.field
        name="target_phle_date"
        label="Target PhLE date"
        type="date"
        :value="$targetPhleDate"
        :min="$minTargetDate"
        hint="Optional. This is the expected licensure examination date."
    />

    <div class="rx-admin-actions flex flex-wrap gap-3 border-t border-line pt-5">
        <x-ui.button type="submit">
            {{ $submitLabel }}
        </x-ui.button>

        <x-ui.button
            variant="secondary"
            :href="$editing
                ? route('admin.cohorts.show', ['cohort' => $cohort])
                : route('admin.cohorts.index')"
        >
            Cancel
        </x-ui.button>
    </div>
</div>
