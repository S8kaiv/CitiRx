<x-app-layout>
    @php
        $isNamesTab = $tab === 'names';
        $activeFilter = $assessmentFilter ?? 'all';
        $hasAssessmentFilter = filled($selectedCohortId) || $search !== '' || $activeFilter !== 'all';

        $counts = $summaryCounts ?? [
            'total' => $totalStudents,
            'diagnostic_pending' => 0,
            'at_risk' => 0,
            'mock_board_done' => 0,
        ];

        $copyLines = '';
        if (! $isNamesTab && $students && $students->isNotEmpty()) {
            $copyLines = $students->map(function ($student, $idx) use ($students) {
                $num = ($students->firstItem() ?? 1) + $idx;
                $idPart = $student->student_id ? ' ('.$student->student_id.')' : '';
                $cohortPart = $student->cohort?->cohort_name ? ' · '.$student->cohort->cohort_name : '';
                $readiness = $student->predicted_readiness_pct !== null
                    ? number_format((float) $student->predicted_readiness_pct, 1).'% readiness'
                    : ($student->is_diagnostic_completed ? 'Diagnostic done' : 'Diagnostic pending');

                return $num.'. '.$student->fullName().$idPart.$cohortPart.' — '.$readiness;
            })->implode("\n");
        }
    @endphp

    <x-slot name="header">
        <x-ui.page-header title="Students">
            <x-slot:actions>
                <x-ui.button variant="secondary" :href="route('dean.cohorts.assignments')">
                    Assign to Cohort
                </x-ui.button>
                <x-ui.button variant="secondary" :href="route('dean.reports.student-analysis', $selectedCohortId ? ['cohort_id' => $selectedCohortId] : [])">
                    Export Analysis (.xlsx)
                </x-ui.button>
                <x-ui.button :href="route('dean.dashboard').'#dean-assign-intervention'">
                    Assign Support
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot>

    <div x-data="{ expanded: {}, declining: {} }" class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        @if (session('status'))
            <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
        @endif

        @if ($errors->any())
            <x-ui.alert variant="danger">
                <ul class="list-disc pl-5 text-sm">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        {{-- 1. Top Segmented Section Bar + Quick KPI Strip --}}
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <nav aria-label="Student sections" class="inline-flex w-full rounded-2xl border border-line bg-surface p-1.5 sm:w-auto">
                <a
                    href="{{ route('dean.students.index', array_filter(['cohort_id' => $selectedCohortId])) }}"
                    @if (! $isNamesTab) aria-current="page" @endif
                    class="inline-flex min-h-[44px] flex-1 items-center justify-center gap-2 rounded-xl px-4 text-sm font-bold transition-colors duration-150 ease-out sm:flex-none {{ ! $isNamesTab
                        ? 'bg-primary-tint text-primary-ink'
                        : 'text-ink-muted hover:text-ink' }}"
                >
                    <span>Student Assessments</span>
                    <span class="rounded-full bg-surface-2 px-2 py-0.5 text-xs tabular-nums text-ink-muted">
                        {{ number_format($totalStudents) }}
                    </span>
                </a>

                <a
                    href="{{ route('dean.names.index') }}"
                    @if ($isNamesTab) aria-current="page" @endif
                    class="inline-flex min-h-[44px] flex-1 items-center justify-center gap-2 rounded-xl px-4 text-sm font-bold transition-colors duration-150 ease-out sm:flex-none {{ $isNamesTab
                        ? 'bg-primary-tint text-primary-ink'
                        : 'text-ink-muted hover:text-ink' }}"
                >
                    <span>Name Requests</span>
                    @if ($nameCounts['pending'] > 0)
                        <span class="rounded-full bg-warning-tint px-2 py-0.5 text-xs font-extrabold tabular-nums text-warning-ink">
                            {{ number_format($nameCounts['pending']) }} pending
                        </span>
                    @else
                        <span class="rounded-full bg-surface-2 px-2 py-0.5 text-xs tabular-nums text-ink-muted">0</span>
                    @endif
                </a>
            </nav>

            @if (! $isNamesTab && $nameCounts['pending'] > 0)
                <a
                    href="{{ route('dean.names.index') }}"
                    class="inline-flex min-h-[44px] items-center justify-between gap-3 rounded-2xl border border-warning-strong/40 bg-warning-tint/40 px-4 text-xs font-bold text-warning-ink transition-colors duration-150 ease-out hover:border-warning-strong"
                >
                    <span>{{ number_format($nameCounts['pending']) }} student name {{ \Illuminate\Support\Str::plural('request', $nameCounts['pending']) }} waiting for approval</span>
                    <span aria-hidden="true">Review →</span>
                </a>
            @endif
        </div>

        {{-- ============================================================ --}}
        {{-- TAB 2: NAME REQUESTS (Redesigned Verification Cards)         --}}
        {{-- ============================================================ --}}
        @if ($isNamesTab)
            <x-ui.card class="space-y-4">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="font-display text-lg font-extrabold text-ink">Official Name Change Requests</h2>
                        <p class="mt-0.5 text-xs text-ink-muted sm:text-sm">
                            Review each student’s requested spelling. Their official record stays unchanged until you approve.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter name requests by status">
                        @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'declined' => 'Declined', 'superseded' => 'Superseded'] as $key => $label)
                            <a
                                href="{{ route('dean.names.index', ['status' => $key]) }}"
                                class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border px-3 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none {{ $nameStatus === $key
                                    ? 'border-primary-strong bg-primary-tint text-primary-ink'
                                    : 'border-line bg-surface text-ink-muted hover:text-ink' }}"
                            >
                                <span>{{ $label }}</span>
                                <span class="tabular-nums opacity-75">({{ number_format($nameCounts[$key]) }})</span>
                            </a>
                        @endforeach
                    </div>
                </div>
            </x-ui.card>

            <div class="space-y-4">
                @forelse ($nameRequests as $item)
                    @php
                        $currentName = $item->student?->fullName() ?? 'Unavailable student';
                        $requestedName = $item->requestedFullName();
                        $initials = collect(preg_split('/\s+/', trim($currentName), -1, PREG_SPLIT_NO_EMPTY))
                            ->take(2)
                            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                            ->implode('') ?: 'ST';
                        $badgeVariant = match ($item->status) {
                            'approved' => 'success',
                            'declined' => 'danger',
                            'pending' => 'warning',
                            default => 'neutral',
                        };
                    @endphp
                    <x-ui.card class="space-y-4">
                        {{-- Card Header: Identity & Timestamp --}}
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3.5">
                                <span aria-hidden="true" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-line bg-surface-2 font-display text-sm font-extrabold text-ink">
                                    {{ $initials }}
                                </span>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="font-display text-base font-extrabold text-ink">{{ $currentName }}</h3>
                                        <x-ui.badge :variant="$badgeVariant">{{ ucfirst($item->status) }}</x-ui.badge>
                                    </div>
                                    <p class="mt-0.5 text-xs text-ink-muted">
                                        {{ $item->student?->cohort?->cohort_name ?? 'No cohort' }}
                                        @if ($item->student?->student_id) · <span class="tabular-nums">{{ $item->student->student_id }}</span> @endif
                                        @if ($item->created_at) · Requested {{ $item->created_at->diffForHumans() }} @endif
                                    </p>
                                </div>
                            </div>

                            @if ($item->student)
                                <x-ui.button variant="secondary" :href="route('dean.students.show', $item->student)">
                                    View profile
                                </x-ui.button>
                            @endif
                        </div>

                        {{-- Visual Before -> After Name Comparison --}}
                        <div class="grid items-center gap-3 rounded-2xl border border-line bg-surface-2/50 p-4 md:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)]">
                            <div class="rounded-xl border border-line bg-surface p-3.5">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">Current official name</p>
                                <p class="mt-1 break-words text-sm font-semibold text-ink">{{ $currentName }}</p>
                            </div>

                            <span aria-hidden="true" class="hidden text-center font-display text-lg font-extrabold text-primary-ink md:block">→</span>

                            <div class="rounded-xl border border-primary-strong/35 bg-primary-tint/50 p-3.5">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-primary-ink">Requested new name</p>
                                <p class="mt-1 break-words text-sm font-extrabold text-ink">{{ $requestedName }}</p>
                            </div>
                        </div>

                        {{-- Progressive-Disclosure Decision Controls --}}
                        @if ($item->status === 'pending')
                            <div class="border-t border-line pt-4">
                                <div x-show="!declining[@js($item->id)]" class="flex flex-wrap items-center justify-between gap-3">
                                    <p class="text-xs text-ink-muted">Approving updates the student’s official name immediately.</p>

                                    <div class="flex flex-wrap items-center gap-2">
                                        <form
                                            method="POST"
                                            action="{{ route('dean.names.decide', $item) }}"
                                            data-confirm="Approve this student's new official name?"
                                        >
                                            @csrf
                                            @method('PATCH')
                                            <input type="hidden" name="decision" value="approve">
                                            <x-ui.button type="submit">Approve Name</x-ui.button>
                                        </form>

                                        <button
                                            type="button"
                                            x-on:click="declining[@js($item->id)] = true"
                                            class="inline-flex min-h-[44px] items-center rounded-xl border border-line-strong bg-surface px-4 text-xs font-bold text-danger-ink transition-colors duration-150 ease-out hover:border-danger-strong/50 hover:bg-danger-tint active:scale-[0.97] motion-reduce:transition-none"
                                        >
                                            Decline...
                                        </button>
                                    </div>
                                </div>

                                {{-- Inline Decline Reason Drawer --}}
                                <form
                                    x-cloak
                                    x-show="!!declining[@js($item->id)]"
                                    x-transition.opacity.duration.150ms
                                    method="POST"
                                    action="{{ route('dean.names.decide', $item) }}"
                                    data-confirm="Decline this name change request?"
                                    class="space-y-3 rounded-2xl border border-danger-strong/30 bg-danger-tint/20 p-4"
                                >
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="decision" value="decline">

                                    <div>
                                        <label for="note-{{ $item->id }}" class="block text-sm font-bold text-ink">
                                            Reason for declining <span class="text-danger-ink">*</span>
                                        </label>
                                        <p class="mt-0.5 text-xs text-ink-muted">This note will be shown to the student so they know what to fix.</p>
                                        <textarea
                                            id="note-{{ $item->id }}"
                                            name="decision_note"
                                            rows="2"
                                            maxlength="1000"
                                            required
                                            placeholder="e.g. Please match the exact spelling on your school ID or birth certificate."
                                            class="ui-field-control mt-2 w-full resize-none"
                                        ></textarea>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2">
                                        <button
                                            type="submit"
                                            class="ui-button ui-button-danger inline-flex items-center justify-center px-4 text-sm font-bold"
                                        >
                                            Confirm Decline
                                        </button>
                                        <button
                                            type="button"
                                            x-on:click="declining[@js($item->id)] = false"
                                            class="inline-flex min-h-[44px] items-center rounded-xl border border-line-strong bg-surface px-4 text-xs font-bold text-ink hover:bg-surface-2"
                                        >
                                            Cancel
                                        </button>
                                    </div>
                                </form>
                            </div>
                        @elseif (filled($item->decision_note) || $item->reviewer)
                            <div class="rounded-xl bg-surface-2/60 px-4 py-2.5 text-xs text-ink-muted">
                                @if (filled($item->decision_note))
                                    <strong class="text-ink">Decision note:</strong> {{ $item->decision_note }}
                                    <span aria-hidden="true">·</span>
                                @endif
                                Reviewed by <strong class="text-ink">{{ $item->reviewer?->fullName() ?? 'Dean' }}</strong>
                            </div>
                        @endif
                    </x-ui.card>
                @empty
                    <x-ui.card class="py-12 text-center">
                        <span class="inline-flex rounded-full bg-success-tint px-3 py-1 text-xs font-bold text-success-ink">
                            {{ $nameStatus === 'pending' ? 'All caught up' : 'Empty' }}
                        </span>
                        <h3 class="mt-3 font-display text-lg font-extrabold text-ink">
                            No {{ $nameStatus }} name requests
                        </h3>
                        <p class="mx-auto mt-1.5 max-w-md text-sm text-ink-muted">
                            {{ $nameStatus === 'pending' ? 'Every student name change request has been reviewed.' : 'No name requests match this status.' }}
                        </p>
                    </x-ui.card>
                @endforelse
            </div>

            @if ($nameRequests->hasPages())
                <div>{{ $nameRequests->links() }}</div>
            @endif

        {{-- ============================================================ --}}
        {{-- TAB 1: STUDENT ASSESSMENTS (Remade Student Progress Cards)   --}}
        {{-- ============================================================ --}}
        @else
            {{-- Filter & Triage Bar --}}
            <x-ui.card class="space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-display text-lg font-extrabold text-ink">Student Progress &amp; Assessments</h2>
                        <p class="mt-0.5 text-xs text-ink-muted sm:text-sm">
                            @if ($students->total() > 0)
                                Showing {{ $students->firstItem() }}–{{ $students->lastItem() }} of {{ number_format($students->total()) }}
                                {{ \Illuminate\Support\Str::plural('student', $students->total()) }}. Click <strong>Domains</strong> on any card to see individual PhLE subject scores.
                            @else
                                No students match your current filter.
                            @endif
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($students->isNotEmpty())
                            <button
                                type="button"
                                x-data="{ copied: false }"
                                data-copy-list="{{ $copyLines }}"
                                x-on:click="
                                    navigator.clipboard?.writeText($el.dataset.copyList).then(() => {
                                        copied = true;
                                        setTimeout(() => { copied = false; }, 2200);
                                    });
                                "
                                class="inline-flex min-h-[44px] items-center rounded-xl border border-line-strong bg-surface px-3.5 text-xs font-bold text-ink transition-colors duration-150 ease-out hover:border-primary-ink/50 hover:bg-primary-tint hover:text-primary-ink active:scale-[0.97] motion-reduce:transition-none"
                            >
                                <span x-text="copied ? 'Copied {{ $students->count() }} students ✓' : 'Copy visible list'">Copy visible list</span>
                            </button>
                        @endif

                        @if ($hasAssessmentFilter)
                            <a href="{{ route('dean.students.index') }}" class="inline-flex min-h-[44px] items-center px-2 text-xs font-bold text-primary-ink underline hover:no-underline">
                                Clear filters
                            </a>
                        @endif
                    </div>
                </div>

                <form method="GET" action="{{ route('dean.students.index') }}" class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    @if ($activeFilter !== 'all')
                        <input type="hidden" name="filter" value="{{ $activeFilter }}">
                    @endif

                    <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter students">
                        @php
                            $triagePills = [
                                'all' => ['All', $counts['total']],
                                'diagnostic_pending' => ['Pending diagnostic', $counts['diagnostic_pending']],
                                'at_risk' => ['At risk (<25%)', $counts['at_risk']],
                                'mock_board_done' => ['Mock board done', $counts['mock_board_done']],
                            ];
                        @endphp
                        @foreach ($triagePills as $pillKey => [$pillLabel, $pillCount])
                            <a
                                href="{{ route('dean.students.index', array_filter([
                                    'cohort_id' => $selectedCohortId,
                                    'q' => $search !== '' ? $search : null,
                                    'filter' => $pillKey !== 'all' ? $pillKey : null,
                                ])) }}"
                                class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border px-3 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none {{ $activeFilter === $pillKey
                                    ? 'border-primary-strong bg-primary-tint text-primary-ink'
                                    : 'border-line bg-surface text-ink-muted hover:text-ink' }}"
                            >
                                <span>{{ $pillLabel }}</span>
                                <span class="tabular-nums opacity-75">({{ number_format($pillCount) }})</span>
                            </a>
                        @endforeach
                    </div>

                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <div class="sm:w-52">
                            <label for="students-cohort-filter" class="sr-only">Filter by cohort</label>
                            <select id="students-cohort-filter" name="cohort_id" onchange="this.form.submit()" class="ui-field-control w-full">
                                <option value="">All cohorts</option>
                                @foreach ($cohorts as $cohort)
                                    <option value="{{ $cohort->cohort_id }}" @selected($selectedCohortId === $cohort->cohort_id)>{{ $cohort->cohort_name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="flex items-center gap-2">
                            <label for="students-search" class="sr-only">Search students</label>
                            <input
                                id="students-search"
                                type="search"
                                name="q"
                                value="{{ $search }}"
                                maxlength="100"
                                placeholder="Search name or ID..."
                                class="w-full rounded-xl border border-line-strong bg-surface px-3.5 py-2 text-sm text-ink placeholder:text-ink-muted sm:w-52"
                            />
                            <x-ui.button type="submit" variant="secondary">Search</x-ui.button>
                        </div>
                    </div>
                </form>
            </x-ui.card>

            {{-- Redesigned Student Progress Cards --}}
            <div class="space-y-4">
                @forelse ($students as $student)
                    @php
                        $fullName = $student->fullName();
                        $initials = collect(preg_split('/\s+/', trim($fullName), -1, PREG_SPLIT_NO_EMPTY))
                            ->take(2)
                            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                            ->implode('') ?: 'ST';

                        $readinessPct = $student->predicted_readiness_pct !== null ? (float) $student->predicted_readiness_pct : null;
                        $readinessBadge = match (true) {
                            $readinessPct === null => 'neutral',
                            $readinessPct >= 75 => 'success',
                            $readinessPct >= 50 => 'info',
                            $readinessPct >= 25 => 'warning',
                            default => 'danger',
                        };

                        $domains = $studentDomainMastery[$student->user_id] ?? [];
                        $lowestDomain = collect($domains)->sortBy('pct')->first();
                    @endphp
                    <x-ui.card class="space-y-4">
                        {{-- Row 1: Student Identity + Readiness + Actions --}}
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex min-w-0 items-center gap-3.5">
                                <span aria-hidden="true" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-line bg-surface-2 font-display text-sm font-extrabold text-ink">
                                    {{ $initials }}
                                </span>

                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h3 class="font-display text-base font-extrabold text-ink">{{ $fullName }}</h3>
                                        @if ($readinessPct !== null)
                                            <x-ui.badge :variant="$readinessBadge">
                                                {{ number_format($readinessPct, 1) }}% ready
                                            </x-ui.badge>
                                        @endif
                                    </div>

                                    <p class="mt-0.5 text-xs text-ink-muted">
                                        {{ $student->cohort?->cohort_name ?? 'No cohort' }}
                                        @if ($student->student_id)
                                            · <span class="tabular-nums">{{ $student->student_id }}</span>
                                        @endif
                                        @if ($lowestDomain)
                                            · Weakest: <strong class="text-ink">D{{ $lowestDomain['domain_number'] }} ({{ number_format($lowestDomain['pct'], 0) }}%)</strong>
                                        @endif
                                    </p>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if ($domains !== [])
                                    <button
                                        type="button"
                                        x-on:click="expanded[@js($student->user_id)] = !expanded[@js($student->user_id)]"
                                        :aria-expanded="(!!expanded[@js($student->user_id)]).toString()"
                                        class="inline-flex min-h-[44px] items-center rounded-xl border border-line bg-surface-2/60 px-3.5 text-xs font-bold text-ink transition-colors duration-150 ease-out hover:border-primary-ink/40 hover:bg-surface-2 active:scale-[0.97] motion-reduce:transition-none"
                                    >
                                        <span x-text="expanded[@js($student->user_id)] ? 'Hide domains' : 'Domains ▾'">Domains ▾</span>
                                    </button>
                                @endif

                                <a
                                    href="{{ route('dean.dashboard', array_filter(['student' => $student->user_id, 'domain' => $lowestDomain['domain_id'] ?? null])).'#dean-assign-intervention' }}"
                                    class="inline-flex min-h-[44px] items-center rounded-xl border border-primary-strong/40 bg-primary-tint px-3.5 text-xs font-bold text-primary-ink transition-colors duration-150 ease-out hover:brightness-95 active:scale-[0.97] motion-reduce:transition-none"
                                >
                                    Assign support
                                </a>

                                <x-ui.button variant="secondary" :href="route('dean.students.show', $student)">
                                    View profile
                                </x-ui.button>
                            </div>
                        </div>

                        {{-- Row 2: Two Visual Exam Tiles (Form A & Form B) --}}
                        <div class="grid gap-3 sm:grid-cols-2">
                            @foreach (['diagnostic' => 'Diagnostic (Form A)', 'mock_board' => 'Mock Board (Form B)'] as $type => $label)
                                @php
                                    $attempt = $student->assessmentSessions->firstWhere('session_type', $type);
                                    $isMockBoard = $type === 'mock_board';
                                    $total = $attempt?->total_items ?: $attempt?->target_length;
                                    [$statusLabel, $variant] = match (true) {
                                        $attempt === null => ['Not started', 'neutral'],
                                        $attempt->completed_at === null => ['In progress', 'info'],
                                        $attempt->submission_reason === 'expired' => ['Timed out', 'warning'],
                                        $isMockBoard && $attempt->answered_items < $total => [
                                            $attempt->submission_reason === 'manual' ? 'Submitted incomplete' : 'Finalized incomplete',
                                            'warning',
                                        ],
                                        default => ['Completed', 'success'],
                                    };
                                @endphp
                                <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-line bg-surface-2/40 px-4 py-3" aria-label="{{ $label }}" role="group">
                                    <div>
                                        <p class="text-xs font-bold text-ink-muted">{{ $label }}</p>
                                        <div class="mt-1">
                                            <x-ui.badge :variant="$variant">{{ $statusLabel }}</x-ui.badge>
                                        </div>
                                    </div>

                                    <div class="text-right">
                                        @if ($attempt?->completed_at && $total > 0)
                                            <p class="font-display text-base font-extrabold tabular-nums text-ink">
                                                {{ $attempt->correct_items }}/{{ $total }}
                                                <span class="text-xs font-semibold text-ink-muted">
                                                    ({{ number_format(100 * $attempt->correct_items / $total, 2) }}%)
                                                </span>
                                            </p>
                                            @if ($isMockBoard && $attempt->answered_items < $total)
                                                <p class="mt-0.5 text-xs text-ink-muted">
                                                    {{ $attempt->answered_items }} of {{ $total }} answered
                                                </p>
                                            @endif
                                        @else
                                            <p class="text-xs text-ink-muted">No score yet</p>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>

                        {{-- Row 3: Expandable Individual 6-Domain Mastery Grid --}}
                        @if ($domains !== [])
                            <div
                                x-cloak
                                x-show="!!expanded[@js($student->user_id)]"
                                x-transition.opacity.duration.150ms
                                class="rounded-2xl border border-line bg-surface-2/50 p-4"
                            >
                                <p class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                                    Individual PhLE Domain Mastery — {{ $fullName }}
                                </p>

                                <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                    @foreach ($domains as $d)
                                        @php
                                            $dColor = match (true) {
                                                $d['pct'] >= 75 => 'bg-success-strong',
                                                $d['pct'] >= 50 => 'bg-info-strong',
                                                $d['pct'] >= 25 => 'bg-warning-strong',
                                                default => 'bg-danger-strong',
                                            };
                                        @endphp
                                        <div class="flex items-center justify-between gap-3 rounded-xl border border-line bg-surface p-3">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-baseline justify-between gap-2">
                                                    <p class="truncate text-xs font-bold text-ink" title="Domain {{ $d['domain_number'] }} — {{ $d['domain_name'] }}">
                                                        D{{ $d['domain_number'] }} · {{ $d['domain_name'] }}
                                                    </p>
                                                    <span class="shrink-0 text-xs font-extrabold tabular-nums text-ink">
                                                        {{ number_format($d['pct'], 1) }}%
                                                    </span>
                                                </div>
                                                <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-surface-2">
                                                    <div class="h-full rounded-full {{ $dColor }}" style="width: {{ min(100, max(0, $d['pct'])) }}%"></div>
                                                </div>
                                            </div>

                                            <a
                                                href="{{ route('dean.dashboard', ['student' => $student->user_id, 'domain' => $d['domain_id']]).'#dean-assign-intervention' }}"
                                                class="inline-flex min-h-[44px] shrink-0 items-center rounded-lg border border-line bg-surface-2 px-2.5 text-[11px] font-bold text-primary-ink transition-colors duration-150 ease-out hover:bg-primary-tint active:scale-[0.97] motion-reduce:transition-none"
                                            >
                                                Focus
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </x-ui.card>
                @empty
                    <x-ui.card class="py-12 text-center">
                        <h3 class="font-display text-lg font-extrabold text-ink">No students match these filters</h3>
                        <p class="mx-auto mt-1.5 max-w-md text-sm text-ink-muted">Try clearing your search or switching cohorts.</p>
                        @if ($hasAssessmentFilter)
                            <x-ui.button variant="secondary" class="mt-4" :href="route('dean.students.index')">Clear filters</x-ui.button>
                        @endif
                    </x-ui.card>
                @endforelse
            </div>

            @if ($students->hasPages())
                <div>{{ $students->links() }}</div>
            @endif
        @endif
    </div>
</x-app-layout>
