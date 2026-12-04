<x-app-layout surface="admin">
    <x-slot name="header">
        <x-admin.page-header title="Research Participants">
            <x-slot:actions>
                <x-ui.button variant="secondary" :href="route('admin.research-analytics.index')">
                    Open analytics
                </x-ui.button>
            </x-slot:actions>
        </x-admin.page-header>
    </x-slot>

    @php
        $activeCohorts = $cohorts->whereNull('archived_at')->values();

        $allStatuses = [...$statuses, \App\Models\ResearchParticipant::STATUS_UNREGISTERED];

        $hasFilters = filled($filters['q'])
            || filled($filters['status'])
            || filled($filters['cohort_id'])
            || $filters['account_status'] !== 'active';

        $participantGroups = $participants->getCollection()
            ->groupBy(fn ($student) => $student->cohort_id ?? 'unassigned');

        $statusTone = static fn (string $status): string => match ($status) {
            \App\Models\ResearchParticipant::STATUS_INCLUDED => 'success',
            \App\Models\ResearchParticipant::STATUS_ELIGIBLE => 'info',
            \App\Models\ResearchParticipant::STATUS_UNREGISTERED => 'warning',
            \App\Models\ResearchParticipant::STATUS_EXCLUDED,
            \App\Models\ResearchParticipant::STATUS_WITHDRAWN => 'danger',
            default => 'neutral',
        };

        $activeChips = array_values(array_filter([
            filled($filters['q']) ? [
                'label' => 'Search: “'.$filters['q'].'”',
                'url' => route('admin.research-participants.index', [...$filters, 'q' => null]),
            ] : null,
            filled($filters['status']) ? [
                'label' => 'Status: '.\App\Models\ResearchParticipant::label($filters['status']),
                'url' => route('admin.research-participants.index', [...$filters, 'status' => null]),
            ] : null,
            $selectedCohort ? [
                'label' => 'Cohort: '.$selectedCohort->cohort_name,
                'url' => route('admin.research-participants.index', [...$filters, 'cohort_id' => null]),
            ] : null,
            $filters['account_status'] !== 'active' ? [
                'label' => 'Accounts: '.ucfirst($filters['account_status']),
                'url' => route('admin.research-participants.index', [...$filters, 'account_status' => 'active']),
            ] : null,
        ]));
    @endphp

    <div class="admin-surface py-6 sm:pb-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <x-admin.flash />

            {{-- Clickable scope summary strip --}}
            <section aria-label="Participant scope summary" class="space-y-2">
                <p class="text-xs font-medium text-ink-muted">
                    Only students marked <strong class="text-ink">Included</strong> are counted in official research analytics. Click any count below to filter.
                </p>

                <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    @foreach ($statusCounts as $statusKey => $count)
                        @php
                            $isSelectedStatus = $filters['status'] === $statusKey;
                            $tone = $statusTone($statusKey);
                        @endphp

                        <a href="{{ route('admin.research-participants.index', [...$filters, 'status' => $isSelectedStatus ? null : $statusKey]) }}"
                            class="group block min-w-0 rounded-2xl border px-4 py-3 transition-[background-color,border-color,transform] duration-150 ease-out active:scale-[0.985] motion-reduce:transform-none
                                {{ $isSelectedStatus
                                    ? 'border-primary/40 bg-primary-tint/50'
                                    : 'border-line bg-surface hover:border-primary/40 hover:bg-surface-2/60' }}">
                            <dt class="text-xs font-bold text-ink-muted transition-colors duration-150 group-hover:text-ink">
                                {{ \App\Models\ResearchParticipant::label($statusKey) }}
                            </dt>
                            <dd class="mt-1 font-display text-2xl font-extrabold tabular-nums {{ match ($tone) {
                                'success' => 'text-success-ink',
                                'warning' => 'text-warning-ink',
                                'danger' => 'text-danger-ink',
                                default => 'text-ink',
                            } }}">
                                {{ number_format($count) }}
                            </dd>
                        </a>
                    @endforeach
                </dl>
            </section>

            {{-- Always-discoverable Bulk Cohort Inclusion workflow --}}
            <section id="bulk-participant-inclusion" aria-labelledby="bulk-inclusion-heading"
                class="scroll-mt-24 rounded-2xl border border-primary/30 bg-surface p-4 sm:p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 id="bulk-inclusion-heading" class="font-display text-base font-extrabold text-ink">
                                Include a whole cohort
                            </h2>
                            <x-ui.badge variant="info">Bulk action</x-ui.badge>
                        </div>
                        <p class="mt-1 text-sm text-ink-muted">
                            Pick a cohort to preview all active, email-verified students who are not yet included, then confirm them together.
                        </p>
                    </div>

                    @if ($bulkStudents !== null && $selectedCohort)
                        <x-ui.button variant="ghost" class="min-h-10 text-xs"
                            :href="route('admin.research-participants.index', ['cohort_id' => $selectedCohort->cohort_id])">
                            Cancel preview
                        </x-ui.button>
                    @endif
                </div>

                @if ($errors->any())
                    <div class="mt-4">
                        <x-ui.alert variant="danger">
                            <p class="font-bold">Bulk inclusion was not completed:</p>
                            <ul class="mt-1 list-disc space-y-0.5 pl-5 text-sm">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </x-ui.alert>
                    </div>
                @endif

                {{-- Step 1: Pick cohort & preview --}}
                <form method="GET" action="{{ route('admin.research-participants.index') }}#bulk-participant-inclusion"
                    class="mt-4 grid items-end gap-3 sm:grid-cols-[minmax(0,1fr)_auto]">
                    <input type="hidden" name="bulk_preview" value="1">

                    <div class="min-w-0 space-y-1.5">
                        <label for="bulk-cohort-picker" class="block text-sm font-bold text-ink">
                            Step 1 · Choose a cohort to review
                        </label>
                        <select id="bulk-cohort-picker" name="cohort_id" class="ui-field-control" required>
                            <option value="">Select a cohort…</option>
                            @foreach ($activeCohorts as $cohort)
                                <option value="{{ $cohort->cohort_id }}"
                                    @selected($selectedCohort?->cohort_id === $cohort->cohort_id)>
                                    {{ $cohort->cohort_name }} ({{ $cohort->academic_year }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <x-ui.button type="submit" variant="secondary"
                        class="min-h-11 w-full transition-[background-color,border-color,transform] duration-150 ease-out active:scale-[0.98] motion-reduce:transform-none sm:w-auto">
                        {{ $bulkStudents !== null ? 'Refresh preview' : 'Preview eligible students' }}
                    </x-ui.button>
                </form>

                {{-- Step 2: Review candidates & accept inclusion --}}
                @if ($selectedCohort && $bulkStudents !== null)
                    <div class="mt-5 border-t border-line pt-5">
                        @if ($bulkStudents->isEmpty())
                            <div class="rounded-xl border border-line bg-surface-2 px-4 py-4 text-sm text-ink-muted">
                                <p class="font-bold text-ink">{{ $selectedCohort->cohort_name }} is all set.</p>
                                <p class="mt-0.5">
                                    This cohort has no active, email-verified unregistered or eligible students waiting to be included.
                                </p>
                            </div>
                        @else
                            <div class="space-y-4">
                                <div class="flex flex-wrap items-baseline justify-between gap-2">
                                    <div>
                                        <p class="text-sm font-extrabold text-ink">
                                            Step 2 · Review &amp; accept {{ number_format($bulkStudents->count()) }}
                                            {{ str('student')->plural($bulkStudents->count()) }} from {{ $selectedCohort->cohort_name }}
                                        </p>
                                        <p class="mt-0.5 text-xs text-ink-muted">
                                            Includes every eligible student in this cohort, including those on other pages.
                                        </p>
                                    </div>

                                    <x-ui.badge variant="primary" class="tabular-nums">
                                        {{ number_format($bulkStudents->count()) }} ready
                                    </x-ui.badge>
                                </div>

                                <ul class="max-h-56 divide-y divide-line overflow-y-auto rounded-xl border border-line bg-surface-2/40 px-3.5 text-sm text-ink"
                                    tabindex="0" aria-label="Students in the bulk inclusion preview">
                                    @foreach ($bulkStudents->sortBy([['last_name', 'asc'], ['first_name', 'asc']]) as $student)
                                        <li class="flex flex-wrap items-baseline justify-between gap-x-3 gap-y-0.5 py-2.5">
                                            <span class="font-semibold text-ink">{{ $student->fullName() }}</span>
                                            <span class="text-xs text-ink-muted [overflow-wrap:anywhere]">
                                                {{ $student->student_id ? $student->student_id.' · ' : '' }}{{ $student->email }}
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>

                                <form method="POST"
                                    action="{{ route('admin.research-participants.bulk-include', $selectedCohort) }}"
                                    class="space-y-4 rounded-xl border border-primary/25 bg-primary-tint/20 p-4">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="snapshot" value="{{ $bulkSnapshot }}">

                                    <label class="flex min-h-11 cursor-pointer items-start gap-3 rounded-xl border border-line bg-surface p-3.5 text-sm transition-[background-color,border-color] duration-150 ease-out hover:border-primary/40 has-[:checked]:border-primary has-[:checked]:bg-primary-tint/40">
                                        <input type="checkbox" name="confirmed_eligibility" value="1" required
                                            class="mt-0.5 rounded border-line">
                                        <span class="min-w-0">
                                            <span class="block font-bold text-ink">
                                                Confirm study eligibility
                                            </span>
                                            <span class="mt-0.5 block text-xs text-ink-muted">
                                                I confirmed that every student listed above meets the approved study inclusion criteria.
                                            </span>
                                        </span>
                                    </label>

                                    <div class="grid gap-3 md:grid-cols-2">
                                        <x-ui.field id="bulk-include-reason" name="reason" type="textarea"
                                            label="Documented reason (saved to Audit History)"
                                            :value="old('reason')" :rows="2" minlength="10" maxlength="500"
                                            placeholder="e.g., Confirmed consented BS Pharmacy Batch 2026 roster." required />

                                        <x-ui.field id="bulk-include-password" name="current_password" type="password"
                                            label="Current administrator password"
                                            autocomplete="current-password" required />
                                    </div>

                                    <div class="flex flex-wrap items-center gap-3">
                                        <x-ui.button type="submit"
                                            class="min-h-11 transition-[background-color,transform] duration-150 ease-out active:scale-[0.98] motion-reduce:transform-none">
                                            Accept &amp; include {{ number_format($bulkStudents->count()) }} {{ str('student')->plural($bulkStudents->count()) }}
                                        </x-ui.button>

                                        <x-ui.button variant="ghost"
                                            :href="route('admin.research-participants.index', ['cohort_id' => $selectedCohort->cohort_id])">
                                            Cancel
                                        </x-ui.button>
                                    </div>
                                </form>
                            </div>
                        @endif
                    </div>
                @endif
            </section>

            {{-- Directory search & filters --}}
            <section aria-labelledby="participants-directory-heading" class="space-y-4">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="participants-directory-heading" class="font-display text-lg font-extrabold text-ink">
                        Student participant list
                    </h2>

                    <p class="text-sm font-medium tabular-nums text-ink-muted">
                        @if ($participants->total() > 0)
                            Showing {{ number_format($participants->firstItem()) }}–{{ number_format($participants->lastItem()) }}
                            of {{ number_format($participants->total()) }}
                            {{ str('student')->plural($participants->total()) }}
                        @else
                            0 students
                        @endif
                    </p>
                </div>

                <form method="GET" action="{{ route('admin.research-participants.index') }}"
                    class="space-y-4 rounded-2xl border border-line bg-surface p-4 sm:p-5">
                    <div class="grid items-end gap-3 sm:grid-cols-2 lg:grid-cols-[minmax(0,2fr)_minmax(0,1.1fr)_minmax(0,1fr)_minmax(0,1fr)_auto]">
                        <div class="min-w-0 sm:col-span-2 lg:col-span-1">
                            <x-ui.field id="participants-search" name="q" type="search" label="Find a student"
                                :value="$filters['q']" placeholder="Name, email, or student ID…" />
                        </div>

                        <div class="min-w-0 space-y-1.5">
                            <label for="participants-cohort" class="block text-sm font-bold text-ink">Cohort</label>
                            <select id="participants-cohort" name="cohort_id" class="ui-field-control">
                                <option value="">All cohorts</option>
                                @foreach ($cohorts as $cohort)
                                    <option value="{{ $cohort->cohort_id }}"
                                        @selected($filters['cohort_id'] === $cohort->cohort_id)>
                                        {{ $cohort->cohort_name }} ({{ $cohort->academic_year }}){{ $cohort->archived_at ? ' · Archived' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="min-w-0 space-y-1.5">
                            <label for="participants-status" class="block text-sm font-bold text-ink">Research status</label>
                            <select id="participants-status" name="status" class="ui-field-control">
                                <option value="">All statuses</option>
                                @foreach ($allStatuses as $statusOption)
                                    <option value="{{ $statusOption }}" @selected($filters['status'] === $statusOption)>
                                        {{ \App\Models\ResearchParticipant::label($statusOption) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="min-w-0 space-y-1.5">
                            <label for="participants-account" class="block text-sm font-bold text-ink">Account</label>
                            <select id="participants-account" name="account_status" class="ui-field-control">
                                <option value="active" @selected($filters['account_status'] === 'active')>Active only</option>
                                <option value="deleted" @selected($filters['account_status'] === 'deleted')>Deleted only</option>
                                <option value="all" @selected($filters['account_status'] === 'all')>Active &amp; deleted</option>
                            </select>
                        </div>

                        <x-ui.button type="submit" class="min-h-11 w-full sm:col-span-2 lg:col-span-1 lg:w-auto">
                            Search
                        </x-ui.button>
                    </div>

                    @if ($activeChips !== [])
                        <div class="flex flex-wrap items-center gap-2 border-t border-line pt-3" aria-label="Active filters">
                            <span class="text-xs font-bold text-ink-muted">Showing:</span>

                            @foreach ($activeChips as $chip)
                                <a href="{{ $chip['url'] }}"
                                    class="inline-flex min-h-9 items-center gap-1.5 rounded-full border border-line bg-surface-2 px-3 py-1 text-xs font-bold text-ink transition-colors duration-150 ease-out hover:border-primary/40 hover:bg-primary-tint hover:text-primary-ink">
                                    <span>{{ $chip['label'] }}</span>
                                    <span aria-hidden="true" class="text-ink-muted">&times;</span>
                                    <span class="sr-only">Remove filter</span>
                                </a>
                            @endforeach

                            <a href="{{ route('admin.research-participants.index') }}"
                                class="ml-auto inline-flex min-h-9 items-center text-xs font-bold text-primary-ink underline underline-offset-4 hover:text-primary">
                                Clear all
                            </a>
                        </div>
                    @endif
                </form>

                {{-- Cohort-grouped student list --}}
                @if ($participants->isEmpty())
                    <div class="rounded-2xl border border-line bg-surface p-8 text-center">
                        <p class="font-display text-base font-extrabold text-ink">
                            {{ $hasFilters ? 'No students match your filters' : 'No student accounts yet' }}
                        </p>
                        <p class="mt-1 text-sm text-ink-muted">
                            {{ $hasFilters
                                ? 'Try a different search term or clear one of the active filters above.'
                                : 'Registered students will appear here once accounts are created.' }}
                        </p>

                        @if ($hasFilters)
                            <div class="mt-4">
                                <x-ui.button variant="secondary" :href="route('admin.research-participants.index')">
                                    Clear all filters
                                </x-ui.button>
                            </div>
                        @endif
                    </div>
                @else
                    @if ($participants->hasPages())
                        <div class="overflow-hidden rounded-2xl border border-line bg-surface">
                            <x-admin.pager :paginator="$participants" label="Participants at top" />
                        </div>
                    @endif

                    @foreach ($participantGroups as $group)
                        @php
                            $groupCohort = $group->first()->cohort;
                        @endphp

                        <div class="overflow-hidden rounded-2xl border border-line bg-surface">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line {{ $groupCohort ? 'bg-surface-2' : 'bg-warning-tint/60' }} px-4 py-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="font-display text-sm font-extrabold {{ $groupCohort ? 'text-ink' : 'text-warning-ink' }}">
                                        {{ $groupCohort?->cohort_name ?? 'Unassigned (no cohort yet)' }}
                                    </h3>

                                    @if ($groupCohort)
                                        <span class="text-xs font-medium text-ink-muted">
                                            {{ $groupCohort->academic_year }}{{ $groupCohort->archived_at ? ' · Archived' : '' }}
                                        </span>
                                    @else
                                        <span class="text-xs font-medium text-warning-ink">
                                            Assign a cohort before including in official research
                                        </span>
                                    @endif
                                </div>

                                <div class="flex items-center gap-3">
                                    <span class="text-xs font-bold tabular-nums text-ink-muted">
                                        {{ $group->count() }} on this page
                                    </span>

                                    @if ($groupCohort && ! $groupCohort->archived_at)
                                        <a href="{{ route('admin.research-participants.index', ['cohort_id' => $groupCohort->cohort_id, 'bulk_preview' => 1]) }}#bulk-participant-inclusion"
                                            class="text-xs font-bold text-primary-ink underline underline-offset-4 hover:text-primary">
                                            Bulk include
                                        </a>
                                    @endif
                                </div>
                            </div>

                            <ul class="divide-y divide-line">
                                @foreach ($group as $student)
                                    @php
                                        $scopeStatus = $student->researchParticipant?->status
                                            ?? \App\Models\ResearchParticipant::STATUS_UNREGISTERED;
                                        $fullName = trim($student->fullName());
                                        $parts = preg_split('/\s+/', $fullName, -1, PREG_SPLIT_NO_EMPTY);
                                        $initials = strtoupper(
                                            substr($parts[0] ?? 'S', 0, 1)
                                            . (count($parts) > 1 ? substr($parts[array_key_last($parts)], 0, 1) : '')
                                        );
                                    @endphp

                                    <li class="grid grid-cols-[minmax(0,1fr)_auto] items-start gap-x-3 gap-y-2.5 px-4 py-3.5 transition-colors duration-150 ease-out hover:bg-surface-2/40
                                        md:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)_minmax(0,1.1fr)_auto] md:items-center md:gap-x-4 md:py-4">
                                        {{-- Student identity --}}
                                        <div class="col-start-1 row-start-1 flex min-w-0 items-center gap-3">
                                            <span aria-hidden="true"
                                                class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-line bg-surface-2 font-display text-xs font-extrabold text-ink">
                                                {{ $initials }}
                                            </span>

                                            <div class="min-w-0">
                                                <p class="break-words text-sm font-bold leading-snug text-ink sm:text-base">
                                                    {{ $fullName }}
                                                </p>
                                                <p class="mt-0.5 text-xs leading-5 text-ink-muted [overflow-wrap:anywhere]">
                                                    {{ $student->student_id ?? 'No student ID' }} &middot; {{ $student->email }}
                                                </p>
                                            </div>
                                        </div>

                                        {{-- Cohort pill & account state --}}
                                        <div class="col-span-2 flex flex-wrap items-center gap-1.5 pl-[3.25rem] md:col-span-1 md:pl-0">
                                            <x-ui.badge :variant="$student->cohort ? 'primary' : 'warning'">
                                                {{ $student->cohort?->cohort_name ?? 'Unassigned' }}
                                            </x-ui.badge>

                                            @if ($student->trashed())
                                                <x-ui.badge variant="danger">Soft-deleted</x-ui.badge>
                                            @endif
                                        </div>

                                        {{-- Research status & last change --}}
                                        <div class="col-span-2 space-y-1 pl-[3.25rem] md:col-span-1 md:pl-0">
                                            <div>
                                                <x-ui.badge :variant="$statusTone($scopeStatus)">
                                                    {{ \App\Models\ResearchParticipant::label($scopeStatus) }}
                                                </x-ui.badge>
                                            </div>

                                            <p class="text-xs text-ink-muted">
                                                @if ($student->researchParticipant)
                                                    Updated {{ $student->researchParticipant->changed_at->format('M j, Y') }}
                                                    by {{ $student->researchParticipant->changedBy?->fullName() ?? 'Unavailable admin' }}
                                                @else
                                                    Not yet reviewed
                                                @endif
                                            </p>
                                        </div>

                                        {{-- Row action --}}
                                        <div class="col-start-2 row-start-1 justify-self-end md:col-start-4">
                                            <x-ui.button variant="secondary"
                                                class="min-h-11 px-3.5 transition-[background-color,border-color,color,transform] duration-150 ease-out active:scale-[0.98] motion-reduce:transform-none"
                                                :href="route('admin.research-participants.edit', ['userId' => $student->user_id])"
                                                :aria-label="'Manage '.$fullName">
                                                Manage
                                            </x-ui.button>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endforeach

                    <x-admin.pager :paginator="$participants" label="Participants" />
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
