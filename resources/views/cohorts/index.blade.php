<x-app-layout>
    @php
        $isFaculty = auth()->user()->role === 'faculty';
        $isDean = auth()->user()->role === 'dean';
        $searchTerm = $search ?? '';
        $statusTab = $statusFilter ?? 'all';
    @endphp

    <x-slot name="header">
        @if ($isFaculty)
            <x-faculty.page-header title="My Cohort">
                @if ($cohorts->isNotEmpty())
                    <x-slot:actions>
                        <x-ui.button variant="secondary" type="button" onclick="window.print()">
                            Print Roster
                        </x-ui.button>
                        <x-ui.button :href="route('faculty.dashboard').'#assign-intervention'">
                            Send Support
                        </x-ui.button>
                    </x-slot:actions>
                @endif
            </x-faculty.page-header>
        @else
            <x-ui.page-header title="Cohorts">
                <x-slot:actions>
                    <x-ui.button variant="secondary" :href="route('dean.roster.index')">
                        Official roster
                    </x-ui.button>
                    <x-ui.button variant="secondary" :href="route('dean.cohorts.assignments')">
                        Assign students
                    </x-ui.button>
                    <x-ui.button :href="route('dean.cohorts.create')">
                        Create cohort
                    </x-ui.button>
                </x-slot:actions>
            </x-ui.page-header>
        @endif
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        @if ($isDean && session('status'))
            <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
        @endif

        @if ($isFaculty)
            @php
                $myCohort = $cohorts->first();
            @endphp

            @if ($myCohort && $facultyHub)
                @php
                    $students = $facultyHub['students'];
                    $facultyMembers = $facultyHub['faculty'];
                    $activeFilter = $facultyHub['studentFilter'] ?? 'all';
                    $openSupportStudentCount = $facultyHub['openSupportStudentCount'] ?? 0;
                    $hasFilter = $searchTerm !== '' || $activeFilter !== 'all';

                    $diagDone = (int) ($myCohort->diagnostic_completed_count ?? 0);
                    $totalStudents = (int) ($myCohort->students_count ?? 0);
                    $pendingCount = max(0, $totalStudents - $diagDone);
                    $atRiskCount = (int) ($myCohort->at_risk_count ?? 0);
                    $diagPct = $totalStudents > 0 ? round(($diagDone / $totalStudents) * 100, 1) : 0;

                    $windowStatus = $myCohort->postTestWindowStatus();
                    $windowLabel = match ($windowStatus) {
                        'open' => 'Open now',
                        'scheduled' => 'Scheduled',
                        'closed' => 'Closed',
                        default => 'Not scheduled yet',
                    };

                    $daysUntilPhle = null;
                    if ($myCohort->target_phle_date) {
                        $diff = (int) now()->startOfDay()->diffInDays($myCohort->target_phle_date->copy()->startOfDay(), false);
                        $daysUntilPhle = $diff > 0
                            ? $diff.' '.\Illuminate\Support\Str::plural('day', $diff).' away'
                            : ($diff === 0 ? 'Today' : abs($diff).' '.\Illuminate\Support\Str::plural('day', abs($diff)).' ago');
                    }

                    $copyLines = $students->map(function ($student, $idx) use ($students) {
                        $num = ($students->firstItem() ?? 1) + $idx;
                        $idPart = $student->student_id ? ' ('.$student->student_id.')' : '';
                        $statusPart = $student->is_diagnostic_completed
                            ? ($student->predicted_readiness_pct !== null
                                ? number_format((float) $student->predicted_readiness_pct, 1).'% readiness'
                                : 'Diagnostic done')
                            : 'Diagnostic pending';

                        return $num.'. '.$student->fullName().$idPart.' — '.$statusPart;
                    })->implode("\n");
                @endphp

                {{-- 1. Top 2-Column Overview: Cohort Timeline & Stats (Left) + Teaching Team & Quick Actions (Right) --}}
                <section class="grid gap-6 lg:grid-cols-12 lg:items-stretch" aria-label="Cohort overview">
                    <x-ui.card class="flex flex-col justify-between space-y-5 lg:col-span-8">
                        <div class="space-y-5">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h2 class="font-display text-xl font-extrabold tracking-tight text-ink sm:text-2xl">
                                            {{ $myCohort->cohort_name }}
                                        </h2>
                                        <span class="inline-flex items-center rounded-full bg-surface-2 px-2.5 py-0.5 text-xs font-bold text-ink-muted">
                                            AY {{ $myCohort->academic_year }}
                                        </span>
                                        <x-ui.badge :variant="$myCohort->archived_at ? 'neutral' : 'success'">
                                            {{ $myCohort->archived_at ? 'Archived' : 'Active' }}
                                        </x-ui.badge>
                                    </div>
                                    <p class="text-xs text-ink-muted sm:text-sm">
                                        Track exam milestones, filter your student list, or copy a reminder list for your class chat.
                                    </p>
                                </div>
                            </div>

                            {{-- 3-Step Review Timeline --}}
                            <div class="grid gap-3 sm:grid-cols-3">
                                <div class="rounded-xl border border-line bg-surface-2/50 p-3.5">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">1. Diagnostic Exam</p>
                                    <p class="mt-1 font-display text-lg font-extrabold tabular-nums text-ink">
                                        {{ $diagDone }} of {{ $totalStudents }}
                                        <span class="text-xs font-semibold text-ink-muted">({{ $diagPct }}%)</span>
                                    </p>
                                    <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-surface-2">
                                        <div class="h-full rounded-full bg-primary-strong" style="width: {{ min(100, max(0, $diagPct)) }}%"></div>
                                    </div>
                                </div>

                                <div class="rounded-xl border border-line bg-surface-2/50 p-3.5">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">2. Post-Test Window</p>
                                    <p class="mt-1 font-display text-lg font-extrabold text-ink">
                                        {{ $windowLabel }}
                                    </p>
                                    <p class="mt-1 text-xs text-ink-muted">
                                        @if ($myCohort->post_test_opens_at && $myCohort->post_test_closes_at)
                                            {{ $myCohort->post_test_opens_at->copy()->timezone('Asia/Manila')->format('M j') }}
                                            – {{ $myCohort->post_test_closes_at->copy()->timezone('Asia/Manila')->format('M j, Y') }}
                                        @else
                                            Set by administrator
                                        @endif
                                    </p>
                                </div>

                                <div class="rounded-xl border border-line bg-surface-2/50 p-3.5">
                                    <p class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">3. Target PhLE</p>
                                    <p class="mt-1 font-display text-lg font-extrabold text-ink">
                                        {{ $myCohort->target_phle_date?->format('M j, Y') ?? 'Not set' }}
                                    </p>
                                    <p class="mt-1 text-xs text-ink-muted">
                                        {{ $daysUntilPhle ?? 'Awaiting exam date' }}
                                    </p>
                                </div>
                            </div>
                            <x-cohort-class-code-card :cohort="$myCohort" route-prefix="faculty.cohorts" />
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3.5 text-xs text-ink-muted">
                            <span>Enrollment and assessment schedules are managed by administrators.</span>
                            <span class="tabular-nums font-semibold text-ink">
                                {{ $pendingCount }} pending · {{ $atRiskCount }} at risk · {{ $openSupportStudentCount }} with open support
                            </span>
                        </div>
                    </x-ui.card>

                    {{-- Right: Teaching Team & Quick Links --}}
                    <x-ui.card class="flex flex-col justify-between space-y-5 lg:col-span-4">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <h2 class="font-display text-lg font-extrabold text-ink">Teaching Team</h2>
                                <span class="rounded-full bg-surface-2 px-2.5 py-0.5 text-xs font-bold tabular-nums text-ink-muted">
                                    {{ $facultyMembers->count() }}
                                </span>
                            </div>

                            <ul class="mt-3 divide-y divide-line text-sm">
                                @forelse ($facultyMembers as $member)
                                    <li class="flex items-center justify-between gap-2 py-2">
                                        <span class="break-words font-semibold text-ink">{{ $member->fullName() }}</span>
                                        @if ($member->user_id === auth()->id())
                                            <span class="shrink-0 rounded-full bg-primary-tint px-2 py-0.5 text-[11px] font-bold text-primary-ink">
                                                You
                                            </span>
                                        @endif
                                    </li>
                                @empty
                                    <li class="py-2 text-ink-muted">No faculty listed.</li>
                                @endforelse
                            </ul>
                        </div>

                        <div class="space-y-2 border-t border-line pt-4 print:hidden">
                            <p class="text-xs font-bold text-ink-muted">Quick actions</p>
                            <div class="grid gap-2">
                                <a
                                    href="{{ route('faculty.interventions.index', ['status' => 'open']) }}"
                                    class="inline-flex min-h-[44px] items-center justify-between rounded-xl border border-line bg-surface-2/50 px-3.5 text-xs font-bold text-ink transition-colors duration-150 ease-out hover:border-primary-ink/40 hover:bg-primary-tint hover:text-primary-ink active:scale-[0.98] motion-reduce:transition-none"
                                >
                                    <span>Open Support Plans</span>
                                    <span class="tabular-nums text-primary-ink">{{ $openSupportStudentCount }} →</span>
                                </a>
                                <a
                                    href="{{ route('content.pearls.index') }}"
                                    class="inline-flex min-h-[44px] items-center justify-between rounded-xl border border-line bg-surface-2/50 px-3.5 text-xs font-bold text-ink transition-colors duration-150 ease-out hover:border-primary-ink/40 hover:bg-primary-tint hover:text-primary-ink active:scale-[0.98] motion-reduce:transition-none"
                                >
                                    <span>Manage Micro Pearls</span>
                                    <span class="text-ink-muted" aria-hidden="true">→</span>
                                </a>
                            </div>
                        </div>
                    </x-ui.card>
                </section>

                {{-- 2. Full Searchable Student Roster (directly on My Cohort — zero extra click) --}}
                <x-ui.card
                    :padded="false"
                    id="cohort-students"
                    class="overflow-hidden"
                >
                    <div class="border-b border-line p-4 sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 class="font-display text-lg font-extrabold text-ink">
                                    Students in {{ $myCohort->cohort_name }}
                                </h2>
                                <p class="mt-1 text-sm text-ink-muted">
                                    @if ($students->total() > 0)
                                        Showing {{ $students->firstItem() }}–{{ $students->lastItem() }} of {{ number_format($students->total()) }}
                                        {{ \Illuminate\Support\Str::plural('student', $students->total()) }}.
                                    @else
                                        No students match this view.
                                    @endif
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 print:hidden">
                                @if ($students->isNotEmpty())
                                    <button
                                        type="button"
                                        x-data="{ copied: false }"
                                        data-copy-list="{{ $copyLines }}"
                                        x-on:click="
                                            navigator.clipboard?.writeText($el.dataset.copyList).then(() => {
                                                copied = true;
                                                setTimeout(() => { copied = false; }, 2200);
                                            });"
                                        class="inline-flex min-h-[44px] items-center rounded-xl border border-line-strong bg-surface px-3.5 text-xs font-bold text-ink transition-colors duration-150 ease-out hover:border-primary-ink/50 hover:bg-primary-tint hover:text-primary-ink active:scale-[0.97] motion-reduce:transition-none">
                                        <span x-text="copied ? 'Copied {{ $students->count() }} students ✓' : 'Copy visible list'">Copy visible list</span>
                                    </button>
                                @endif

                                @if ($hasFilter)
                                    <a
                                        href="{{ route('faculty.cohorts.index') }}#cohort-students"
                                        class="inline-flex min-h-[44px] items-center px-2 text-xs font-bold text-primary-ink underline hover:no-underline"
                                    >
                                        Clear filters
                                    </a>
                                @endif
                            </div>
                        </div>

                        <form
                            method="GET"
                            action="{{ route('faculty.cohorts.index') }}#cohort-students"
                            class="mt-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between print:hidden"
                        >
                            <div class="flex flex-wrap items-center gap-1.5">
                                @php
                                    $filterTabs = [
                                        'all' => ['All', $totalStudents],
                                        'diagnostic_pending' => ['Pending diagnostic', $pendingCount],
                                        'at_risk' => ['At risk (<25%)', $atRiskCount],
                                        'diagnostic_done' => ['Diagnostic done', $diagDone],
                                        'open_support' => ['Open support', $openSupportStudentCount],
                                    ];
                                @endphp
                                @foreach ($filterTabs as $tabKey => [$tabLabel, $tabCount])
                                    <a
                                        href="{{ route('faculty.cohorts.index', array_filter([
                                            'search' => $searchTerm !== '' ? $searchTerm : null,
                                            'filter' => $tabKey !== 'all' ? $tabKey : null,
                                        ])) }}#cohort-students"
                                        class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border px-3 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none {{ $activeFilter === $tabKey
                                            ? 'border-primary-strong bg-primary-tint text-primary-ink'
                                            : 'border-line bg-surface text-ink-muted hover:text-ink' }}"
                                    >
                                        <span>{{ $tabLabel }}</span>
                                        <span class="tabular-nums opacity-75">({{ number_format($tabCount) }})</span>
                                    </a>
                                @endforeach
                            </div>

                            <div class="flex items-center gap-2">
                                @if ($activeFilter !== 'all')
                                    <input type="hidden" name="filter" value="{{ $activeFilter }}">
                                @endif
                                <label for="faculty-cohort-search" class="sr-only">Search students by name or ID</label>
                                <input
                                    id="faculty-cohort-search"
                                    type="search"
                                    name="search"
                                    value="{{ $searchTerm }}"
                                    placeholder="Search name or Student ID..."
                                    class="w-full rounded-xl border border-line-strong bg-surface px-3.5 py-2 text-sm text-ink placeholder:text-ink-muted sm:w-60"
                                />
                                <x-ui.button type="submit" variant="secondary">Search</x-ui.button>
                            </div>
                        </form>
                    </div>

                    {{-- Mobile Cards (< md) --}}
                    <ul class="divide-y divide-line md:hidden">
                        @forelse ($students as $student)
                            @php
                                $pct = $student->predicted_readiness_pct !== null ? (float) $student->predicted_readiness_pct : null;
                                $openCount = (int) ($student->open_interventions_count ?? 0);
                            @endphp
                            <li class="space-y-3 p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <a href="{{ route('faculty.students.show', $student) }}" class="break-words font-semibold text-ink underline-offset-2 hover:text-primary-ink hover:underline">
                                            {{ $student->fullName() }}
                                        </a>
                                        <p class="mt-0.5 text-xs text-ink-muted">
                                            ID: {{ $student->student_id ?? 'Not assigned' }}
                                        </p>
                                    </div>
                                    <span class="shrink-0 font-display text-base font-extrabold tabular-nums text-ink">
                                        {{ $pct !== null ? number_format($pct, 1).'%' : '—' }}
                                    </span>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <x-ui.badge :variant="$student->is_diagnostic_completed ? 'success' : 'warning'">
                                            {{ $student->is_diagnostic_completed ? 'Diagnostic completed' : 'Diagnostic not completed' }}
                                        </x-ui.badge>
                                        @if ($openCount > 0)
                                            <x-ui.badge variant="info">{{ $openCount }} open support</x-ui.badge>
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 print:hidden">
                                        <x-ui.button variant="secondary" :href="route('faculty.students.show', $student)">
                                            View mastery
                                        </x-ui.button>
                                        <x-ui.button
                                            variant="secondary"
                                            :href="route('faculty.dashboard', ['student' => $student->user_id]).'#assign-intervention'"
                                        >
                                            Send support
                                        </x-ui.button>
                                    </div>
                                </div>
                            </li>
                        @empty
                            <li class="p-8 text-center text-sm text-ink-muted">
                                @if ($hasFilter)
                                    No students match your current search or filter.
                                @else
                                    No students assigned to this cohort yet.
                                @endif
                            </li>
                        @endforelse
                    </ul>

                    {{-- Desktop Table (md+) --}}
                    <div class="hidden md:block">
                        <table class="w-full text-sm">
                            <thead class="bg-surface-2 text-left text-ink-muted">
                                <tr>
                                    <th scope="col" class="px-6 py-3 font-bold">Student</th>
                                    <th scope="col" class="px-4 py-3 font-bold">Student ID</th>
                                    <th scope="col" class="px-4 py-3 font-bold">Diagnostic</th>
                                    <th scope="col" class="px-4 py-3 text-right font-bold">Readiness</th>
                                    <th scope="col" class="px-4 py-3 font-bold">Support</th>
                                    <th scope="col" class="px-6 py-3 text-right font-bold print:hidden">Action</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-line">
                                @forelse ($students as $student)
                                    @php
                                        $pct = $student->predicted_readiness_pct !== null ? (float) $student->predicted_readiness_pct : null;
                                        $openCount = (int) ($student->open_interventions_count ?? 0);
                                    @endphp
                                    <tr>
                                        <td class="px-6 py-3.5 font-semibold text-ink">
                                            <a href="{{ route('faculty.students.show', $student) }}" class="underline-offset-2 hover:text-primary-ink hover:underline">
                                                {{ $student->fullName() }}
                                            </a>
                                        </td>

                                        <td class="px-4 py-3.5 tabular-nums text-ink-muted">
                                            {{ $student->student_id ?? 'Not assigned' }}
                                        </td>

                                        <td class="px-4 py-3.5">
                                            <x-ui.badge :variant="$student->is_diagnostic_completed ? 'success' : 'warning'">
                                                {{ $student->is_diagnostic_completed ? 'Diagnostic completed' : 'Diagnostic not completed' }}
                                            </x-ui.badge>
                                        </td>

                                        <td class="px-4 py-3.5 text-right font-semibold tabular-nums text-ink">
                                            {{ $pct !== null ? number_format($pct, 1).'%' : '—' }}
                                        </td>

                                        <td class="px-4 py-3.5">
                                            @if ($openCount > 0)
                                                <a
                                                    href="{{ route('faculty.interventions.index', ['status' => 'open']) }}"
                                                    class="inline-flex items-center rounded-full bg-info-tint px-2.5 py-0.5 text-xs font-bold text-info-ink hover:underline"
                                                >
                                                    {{ $openCount }} open
                                                </a>
                                            @else
                                                <span class="text-xs text-ink-muted">None open</span>
                                            @endif
                                        </td>

                                        <td class="px-6 py-3.5 text-right print:hidden">
                                            <div class="inline-flex items-center justify-end gap-2">
                                                <x-ui.button
                                                    variant="secondary"
                                                    :href="route('faculty.students.show', $student)"
                                                    :aria-label="'View mastery for '.$student->fullName()"
                                                >
                                                    View mastery
                                                </x-ui.button>
                                                <x-ui.button
                                                    variant="secondary"
                                                    :href="route('faculty.dashboard', ['student' => $student->user_id]).'#assign-intervention'"
                                                    :aria-label="'Send support to '.$student->fullName()"
                                                >
                                                    Send support
                                                </x-ui.button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-6 py-10 text-center text-ink-muted">
                                            @if ($hasFilter)
                                                No students match your current search or filter.
                                            @else
                                                No students assigned to this cohort yet.
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($students->hasPages())
                        <div class="border-t border-line px-4 py-4 sm:px-6 print:hidden">
                            {{ $students->links() }}
                        </div>
                    @endif
                </x-ui.card>
            @else
                <x-ui.card class="py-12 text-center">
                    <h2 class="font-display text-xl font-extrabold text-ink">No cohort assigned</h2>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-ink-muted">
                        Ask an administrator to assign your faculty account to a cohort.
                    </p>
                </x-ui.card>
            @endif
        @else
            {{-- Dean Cohorts Hub --}}
            @php
                $summary = $deanSummary ?? [
                    'active_cohorts' => 0,
                    'archived_cohorts' => 0,
                    'assigned_students' => 0,
                    'unassigned_students' => 0,
                ];
                $totalCohortsCount = $summary['active_cohorts'] + $summary['archived_cohorts'];
                $hasDeanFilter = $searchTerm !== '' || $statusTab !== 'all';
            @endphp

            {{-- 1. Executive Cohort Pulse Strip --}}
            <section aria-label="Cohort summary" class="grid gap-3 sm:grid-cols-3 sm:gap-4">
                <div class="rounded-2xl border border-line bg-surface p-4 sm:p-5">
                    <p class="text-xs font-bold text-ink-muted">Active Cohorts</p>
                    <p class="mt-2 font-display text-2xl font-extrabold tabular-nums text-ink sm:text-3xl">
                        {{ number_format($summary['active_cohorts']) }}
                    </p>
                    <p class="mt-1 text-xs text-ink-muted">
                        {{ number_format($summary['archived_cohorts']) }} archived
                    </p>
                </div>

                <div class="rounded-2xl border border-line bg-surface p-4 sm:p-5">
                    <p class="text-xs font-bold text-ink-muted">Assigned Students</p>
                    <p class="mt-2 font-display text-2xl font-extrabold tabular-nums text-ink sm:text-3xl">
                        {{ number_format($summary['assigned_students']) }}
                    </p>
                    <p class="mt-1 text-xs text-ink-muted">Placed in a batch</p>
                </div>

                <a
                    href="{{ route('dean.cohorts.assignments') }}"
                    class="group flex flex-col justify-between rounded-2xl border p-4 transition-colors duration-150 ease-out active:scale-[0.98] motion-reduce:transition-none sm:p-5 {{ $summary['unassigned_students'] > 0
                        ? 'border-warning-strong/40 bg-warning-tint/40 hover:border-warning-strong'
                        : 'border-line bg-surface hover:border-primary-ink/40 hover:bg-surface-2' }}"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold {{ $summary['unassigned_students'] > 0 ? 'text-warning-ink' : 'text-ink-muted' }}">
                            Unassigned Students
                        </span>
                        <span class="text-xs font-bold text-primary-ink transition-transform duration-150 ease-out group-hover:translate-x-0.5 motion-reduce:transition-none" aria-hidden="true">→</span>
                    </div>
                    <p class="mt-2 font-display text-2xl font-extrabold tabular-nums text-ink sm:text-3xl">
                        {{ number_format($summary['unassigned_students']) }}
                    </p>
                    <p class="mt-1 text-xs {{ $summary['unassigned_students'] > 0 ? 'font-semibold text-warning-ink' : 'text-ink-muted' }}">
                        {{ $summary['unassigned_students'] > 0 ? 'Needs cohort placement' : 'All students placed' }}
                    </p>
                </a>
            </section>

            {{-- 2. Search & Status Filter Bar --}}
            <x-ui.card>
                <form
                    method="GET"
                    action="{{ route('dean.cohorts.index') }}"
                    class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between"
                >
                    <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter cohorts by status">
                        @php
                            $tabs = [
                                'all' => ['All cohorts', $totalCohortsCount],
                                'active' => ['Active', $summary['active_cohorts']],
                                'archived' => ['Archived', $summary['archived_cohorts']],
                            ];
                        @endphp
                        @foreach ($tabs as $key => [$label, $tabCount])
                            <a
                                href="{{ route('dean.cohorts.index', array_filter([
                                    'search' => $searchTerm !== '' ? $searchTerm : null,
                                    'status' => $key !== 'all' ? $key : null,
                                ])) }}"
                                class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border px-3.5 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none {{ $statusTab === $key
                                    ? 'border-primary-strong bg-primary-tint text-primary-ink'
                                    : 'border-line bg-surface text-ink-muted hover:text-ink' }}"
                            >
                                <span>{{ $label }}</span>
                                <span class="tabular-nums opacity-75">({{ number_format($tabCount) }})</span>
                            </a>
                        @endforeach
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if ($statusTab !== 'all')
                            <input type="hidden" name="status" value="{{ $statusTab }}">
                        @endif
                        <label for="cohort-search" class="sr-only">Search cohorts</label>
                        <input
                            id="cohort-search"
                            type="search"
                            name="search"
                            value="{{ $searchTerm }}"
                            placeholder="Search batch or academic year..."
                            class="w-full rounded-xl border border-line-strong bg-surface px-3.5 py-2 text-sm text-ink placeholder:text-ink-muted sm:w-72"
                        />
                        <x-ui.button type="submit" variant="secondary">Search</x-ui.button>
                        @if ($hasDeanFilter)
                            <a
                                href="{{ route('dean.cohorts.index') }}"
                                class="inline-flex min-h-[44px] items-center px-2 text-xs font-bold text-primary-ink underline hover:no-underline"
                            >
                                Clear
                            </a>
                        @endif
                    </div>
                </form>
            </x-ui.card>

            {{-- 3. 2-Column Cohort Batch Cards --}}
            @if ($cohorts->isNotEmpty())
                <div class="grid gap-5 md:grid-cols-2">
                    @foreach ($cohorts as $cohort)
                        @php
                            $diagDone = (int) ($cohort->diagnostic_completed_count ?? 0);
                            $studentTotal = (int) ($cohort->students_count ?? 0);
                            $facultyTotal = (int) ($cohort->faculty_count ?? 0);
                            $diagPct = $studentTotal > 0 ? round(($diagDone / $studentTotal) * 100, 1) : 0;

                            $windowStatus = $cohort->postTestWindowStatus();
                            $windowLabel = match ($windowStatus) {
                                'open' => 'Open now',
                                'scheduled' => 'Scheduled',
                                'closed' => 'Closed',
                                default => 'Not scheduled',
                            };

                            $daysUntilPhle = null;
                            if ($cohort->target_phle_date) {
                                $diff = (int) now()->startOfDay()->diffInDays($cohort->target_phle_date->copy()->startOfDay(), false);
                                $daysUntilPhle = $diff > 0
                                    ? $diff.' '.\Illuminate\Support\Str::plural('day', $diff).' away'
                                    : ($diff === 0 ? 'Today' : abs($diff).' '.\Illuminate\Support\Str::plural('day', abs($diff)).' ago');
                            }
                        @endphp

                        <x-ui.card class="flex flex-col justify-between space-y-5">
                            <div class="space-y-4">
                                {{-- Card Header --}}
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0 space-y-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center rounded-full bg-surface-2 px-2.5 py-0.5 text-xs font-bold text-ink-muted">
                                                AY {{ $cohort->academic_year }}
                                            </span>
                                            <x-ui.badge :variant="$cohort->archived_at ? 'neutral' : 'success'">
                                                {{ $cohort->archived_at ? 'Archived' : 'Active' }}
                                            </x-ui.badge>
                                        </div>
                                        <h2 class="break-words font-display text-lg font-extrabold text-ink">
                                            {{ $cohort->cohort_name }}
                                        </h2>
                                    </div>
                                </div>

                                {{-- Diagnostic Progress Bar --}}
                                <div class="rounded-xl border border-line bg-surface-2/40 p-3.5">
                                    <div class="flex items-baseline justify-between gap-2 text-xs">
                                        <span class="font-bold text-ink-muted">Diagnostic progress</span>
                                        <span class="font-bold tabular-nums text-ink">
                                            {{ number_format($diagDone) }}/{{ number_format($studentTotal) }}
                                            <span class="font-normal text-ink-muted">({{ $diagPct }}%)</span>
                                        </span>
                                    </div>
                                    <div class="mt-2 h-2 overflow-hidden rounded-full bg-surface-2">
                                        <div
                                            class="h-full rounded-full bg-primary-strong"
                                            style="width: {{ min(100, max(0, $diagPct)) }}%"
                                        ></div>
                                    </div>
                                    <div class="mt-2 flex flex-wrap items-center justify-between gap-2 text-xs text-ink-muted">
                                        <span>{{ number_format($studentTotal) }} {{ \Illuminate\Support\Str::plural('student', $studentTotal) }}</span>
                                        <span class="{{ $facultyTotal === 0 && ! $cohort->archived_at ? 'font-semibold text-warning-ink' : '' }}">
                                            {{ $facultyTotal === 0 ? 'No faculty assigned' : number_format($facultyTotal).' faculty' }}
                                        </span>
                                    </div>
                                </div>

                                {{-- Schedule Tiles --}}
                                <dl class="grid grid-cols-2 gap-2.5 text-xs">
                                    <div class="rounded-xl bg-surface-2/60 px-3 py-2.5">
                                        <dt class="font-semibold text-ink-muted">Target PhLE</dt>
                                        <dd class="mt-0.5 font-bold text-ink">
                                            {{ $cohort->target_phle_date?->format('M j, Y') ?? 'Not set' }}
                                        </dd>
                                        @if ($daysUntilPhle)
                                            <p class="mt-0.5 text-[11px] text-ink-muted">{{ $daysUntilPhle }}</p>
                                        @endif
                                    </div>

                                    <div class="rounded-xl bg-surface-2/60 px-3 py-2.5">
                                        <dt class="font-semibold text-ink-muted">Post-Test Window</dt>
                                        <dd class="mt-0.5 font-bold text-ink">{{ $windowLabel }}</dd>
                                        <p class="mt-0.5 text-[11px] text-ink-muted">Open cohort to schedule</p>
                                    </div>
                                </dl>
                            </div>

                            {{-- Clear Action Footer --}}
                            <div class="flex flex-wrap items-center gap-2 border-t border-line pt-4">
                                <x-ui.button
                                    :href="route($routePrefix.'.show', $cohort)"
                                    :aria-label="'View cohort '.$cohort->cohort_name"
                                >
                                    Open cohort
                                </x-ui.button>

                                @if (! $cohort->archived_at)
                                    <x-ui.button
                                        variant="secondary"
                                        :href="route('dean.cohorts.assignments', ['cohort_id' => $cohort->cohort_id])"
                                    >
                                        Assign students
                                    </x-ui.button>
                                @endif

                                <a
                                    href="{{ route('dean.students.index', ['cohort_id' => $cohort->cohort_id]) }}"
                                    class="ml-auto inline-flex min-h-[44px] items-center px-2 text-xs font-bold text-primary-ink underline hover:no-underline"
                                >
                                    Assessments →
                                </a>
                            </div>
                        </x-ui.card>
                    @endforeach
                </div>

                @if ($cohorts->hasPages())
                    <div>{{ $cohorts->links() }}</div>
                @endif
            @else
                <x-ui.card class="py-12 text-center">
                    <h2 class="font-display text-lg font-extrabold text-ink">No cohorts available</h2>
                    <p class="mx-auto mt-1.5 max-w-md text-sm text-ink-muted">
                        {{ $hasDeanFilter ? 'No cohorts match your current search or filter.' : 'Create your first cohort, then assign eligible students.' }}
                    </p>
                    <div class="mt-5 flex flex-wrap justify-center gap-2.5">
                        @if ($hasDeanFilter)
                            <x-ui.button variant="secondary" :href="route('dean.cohorts.index')">Clear filters</x-ui.button>
                        @endif
                        <x-ui.button :href="route('dean.cohorts.create')">Create cohort</x-ui.button>
                    </div>
                </x-ui.card>
            @endif
        @endif
    </div>
</x-app-layout>
