<x-app-layout>
    <x-slot name="header">
        <x-faculty.page-header title="Faculty Dashboard">
            @if ($cohort)
                <x-slot:actions>
                    <x-ui.button
                        variant="secondary"
                        :href="route('content.pearls.index')"
                    >
                        Manage Micro Pearls
                    </x-ui.button>
                    <x-ui.button
                        variant="secondary"
                        :href="route('faculty.interventions.index')"
                    >
                        History ({{ $interventionCounts['open'] }} open)
                    </x-ui.button>
                    <x-ui.button variant="secondary" :href="route('faculty.reports.student-analysis')">
                        Export Analysis (.xlsx)
                    </x-ui.button>
                </x-slot:actions>
            @endif
        </x-faculty.page-header>
    </x-slot>

    @php
        $rosterSearch = $rosterFilters['search'] ?? '';
        $rosterFilter = $rosterFilters['roster_filter'] ?? 'all';
        $hasRosterFilter = $rosterSearch !== '' || $rosterFilter !== 'all';
        $supportTotalCount = $supportTotal ?? $supportStudents->count();

        $pendingDiagnosticCount = $cohort
            ? max(0, $summary['total_students'] - $summary['diagnostic_completed'])
            : 0;
        $atRiskCount = $cohort ? $readinessBands['at_risk'] : 0;

        $targetOptions = $targets->map(fn ($student) => [
            'id' => (string) $student->user_id,
            'firstName' => $student->first_name,
            'name' => trim($student->first_name.' '.$student->last_name),
            'studentId' => $student->student_id ?? 'No ID',
            'search' => strtolower($student->first_name.' '.$student->last_name.' '.($student->student_id ?? '')),
        ])->values();

        $supportRows = $supportStudents->map(function (array $student) {
            $firstName = trim(explode(' ', $student['name'])[0] ?? $student['name']);

            return [
                'id' => (string) $student['user_id'],
                'name' => $student['name'],
                'firstName' => $firstName,
                'studentId' => $student['student_id'] ?? 'Not assigned',
                'isCompleted' => (bool) $student['is_diagnostic_completed'],
                'readinessLabel' => $student['predicted_readiness_pct'] !== null
                    ? number_format($student['predicted_readiness_pct'], 1).'%'
                    : 'Not yet taken',
                'showUrl' => route('faculty.students.show', $student['user_id']),
                'search' => strtolower($student['name'].' '.($student['student_id'] ?? '')),
            ];
        })->values();

        $typeHints = [
            'reminder' => 'A gentle nudge to finish the diagnostic or resume review.',
            'study_plan' => 'Recommend focused practice and Micro Pearls for a subject.',
            'advisory' => 'Share general study advice or exam strategy.',
            'meeting' => 'Invite the student to a quick 1-on-1 check-in.',
            'other' => 'Record any other kind of academic follow-up.',
        ];
    @endphp

    <div
        x-data="{
            selectedStudentId: @js((string) old('target_user_id', request('student'), '')),
            selectedStudentName: '',
            selectedStudentFirstName: '',
            selectedStudentCode: '',
            studentQuery: '',
            studentPickerOpen: false,
            selectedDomain: @js((string) old('domain_id', '')),
            selectedType: @js((string) old('intervention_type', 'reminder')),
            showTopicPicker: @js(old('competency_id') !== null && old('competency_id') !== ''),
            messageText: @js((string) old('custom_message', '')),
            supportFilter: 'all',
            supportSearch: '',
            supportPage: 1,
            supportPerPage: 6,
            typeHints: @js($typeHints),
            allTargets: @js($targetOptions),
            supportRows: @js($supportRows),

            init() {
                if (this.selectedStudentId) {
                    const match = this.allTargets.find((t) => t.id === this.selectedStudentId);
                    if (match) {
                        this.selectedStudentName = match.name;
                        this.selectedStudentFirstName = match.firstName;
                        this.selectedStudentCode = match.studentId;
                    }
                }
            },

            get matchingTargets() {
                const q = this.studentQuery.trim().toLowerCase();
                if (!q) return this.allTargets;
                return this.allTargets.filter((t) => t.search.includes(q));
            },

            get visibleTargets() {
                return this.matchingTargets.slice(0, 8);
            },

            get filteredSupportRows() {
                const q = this.supportSearch.trim().toLowerCase();
                return this.supportRows.filter((row) => {
                    if (this.supportFilter === 'pending' && row.isCompleted) return false;
                    if (this.supportFilter === 'at_risk' && !row.isCompleted) return false;
                    if (q && !row.search.includes(q)) return false;
                    return true;
                });
            },

            get supportTotalPages() {
                return Math.max(1, Math.ceil(this.filteredSupportRows.length / this.supportPerPage));
            },

            get pagedSupportRows() {
                const safePage = Math.min(this.supportPage, this.supportTotalPages);
                const start = (safePage - 1) * this.supportPerPage;
                return this.filteredSupportRows.slice(start, start + this.supportPerPage);
            },

            get canSubmit() {
                return this.selectedStudentId !== '' && this.selectedDomain !== '';
            },

            setSupportFilter(next) {
                this.supportFilter = next;
                this.supportPage = 1;
            },

            pickStudent(userId, name, firstName, studentCode, shouldScroll = true) {
                this.selectedStudentId = String(userId);
                this.selectedStudentName = name;
                this.selectedStudentFirstName = firstName || name;
                this.selectedStudentCode = studentCode || 'No ID';
                this.studentQuery = '';
                this.studentPickerOpen = false;

                if (shouldScroll) {
                    this.$nextTick(() => {
                        const card = document.getElementById('assign-intervention');
                        if (card) {
                            const rect = card.getBoundingClientRect();
                            const inView = rect.top >= 64 && rect.bottom <= window.innerHeight;
                            if (!inView) {
                                card.scrollIntoView({ behavior: 'smooth', block: 'start' });
                            }
                        }
                    });
                }
            },

            clearSelectedStudent() {
                this.selectedStudentId = '';
                this.selectedStudentName = '';
                this.selectedStudentFirstName = '';
                this.selectedStudentCode = '';
                this.studentPickerOpen = true;
                this.$nextTick(() => {
                    const input = document.getElementById('student-picker-search');
                    if (input) input.focus({ preventScroll: true });
                });
            },

            pickDomain(domainId) {
                this.selectedDomain = String(domainId);
                const comp = document.getElementById('competency_id');
                if (comp) comp.value = '';
                this.$nextTick(() => {
                    const card = document.getElementById('assign-intervention');
                    if (card) card.scrollIntoView({ behavior: 'smooth', block: 'start' });
                });
            },

            applyTemplate(text, type) {
                this.messageText = text;
                if (type) this.selectedType = type;
                this.$nextTick(() => {
                    const box = document.getElementById('custom_message');
                    if (box) box.focus({ preventScroll: true });
                });
            },
        }"
    >
        <div class="rx-faculty-workspace mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <x-ui.alert variant="success">
                    {{ session('status') }}
                </x-ui.alert>
            @endif

            @if (session('error'))
                <x-ui.alert variant="danger">
                    {{ session('error') }}
                </x-ui.alert>
            @endif

            @if ($cohort === null)
                <x-ui.card class="py-12 text-center" raised>
                    <h2 class="font-display text-xl font-extrabold text-ink">
                        No cohort assigned
                    </h2>

                    <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-ink-muted">
                        Your faculty account is not assigned to a cohort yet.
                        Contact an administrator before reviewing student progress.
                    </p>
                </x-ui.card>
            @else
                {{-- 1. Compact Cohort Pulse Bar --}}
                <section
                    class="rounded-2xl border border-line bg-surface p-4 sm:px-6 sm:py-4"
                    aria-label="Cohort overview"
                >
                    <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="font-display text-lg font-extrabold tracking-tight text-ink sm:text-xl">
                                    {{ $cohort->cohort_name }}
                                </h2>
                                <span class="inline-flex items-center rounded-full bg-surface-2 px-2.5 py-0.5 text-xs font-bold text-ink-muted">
                                    AY {{ $cohort->academic_year }}
                                </span>
                                @if ($supportTotalCount > 0)
                                    <span class="inline-flex items-center rounded-full bg-warning-tint px-2.5 py-0.5 text-xs font-bold text-warning-ink">
                                        {{ number_format($supportTotalCount) }} need follow-up
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-full bg-success-tint px-2.5 py-0.5 text-xs font-bold text-success-ink">
                                        All on track
                                    </span>
                                @endif
                            </div>

                            <p class="mt-1 text-xs text-ink-muted sm:text-sm">
                                @if ($supportTotalCount > 0)
                                    {{ number_format($pendingDiagnosticCount) }} pending diagnostic · {{ number_format($atRiskCount) }} at risk (&lt;25% readiness). Select a student below to send guidance.
                                @else
                                    Every active student has finished the diagnostic and is above the at-risk threshold.
                                @endif
                            </p>
                        </div>

                        <dl class="grid grid-cols-2 gap-2.5 sm:grid-cols-4 lg:shrink-0">
                            <div class="rounded-xl bg-surface-2 px-3 py-2">
                                <dt class="text-[11px] font-semibold text-ink-muted">Students</dt>
                                <dd class="mt-0.5 font-display text-lg font-extrabold tabular-nums text-ink">
                                    {{ number_format($summary['total_students']) }}
                                </dd>
                            </div>

                            <div class="rounded-xl bg-surface-2 px-3 py-2">
                                <dt class="text-[11px] font-semibold text-ink-muted">Diagnostic</dt>
                                <dd class="mt-0.5 font-display text-lg font-extrabold tabular-nums text-ink">
                                    {{ number_format($summary['diagnostic_completion_pct'], 0) }}%
                                </dd>
                            </div>

                            <div class="rounded-xl bg-surface-2 px-3 py-2">
                                <dt class="text-[11px] font-semibold text-ink-muted">Avg Readiness</dt>
                                <dd class="mt-0.5 font-display text-lg font-extrabold tabular-nums text-ink">
                                    {{ $summary['avg_readiness'] !== null ? number_format($summary['avg_readiness'], 1).'%' : '—' }}
                                </dd>
                            </div>

                            <a
                                href="{{ route('faculty.interventions.index', ['status' => 'open']) }}"
                                class="block rounded-xl bg-primary-tint px-3 py-2 transition-colors duration-150 ease-out hover:brightness-95 active:scale-[0.98] motion-reduce:transition-none"
                            >
                                <dt class="text-[11px] font-semibold text-primary-ink">Open Support</dt>
                                <dd class="mt-0.5 font-display text-lg font-extrabold tabular-nums text-primary-ink">
                                    {{ number_format($interventionCounts['open']) }}
                                </dd>
                            </a>
                        </dl>
                    </div>
                </section>

                {{-- 2. PRIMARY ACTION ZONE: Attention + Readiness (Left) | Sticky Send Support (Right) --}}
                <section class="grid items-start gap-6 lg:grid-cols-12 lg:items-stretch" aria-label="Student support workspace">
                    <div class="space-y-6 lg:col-span-7">
                        @if ($supportStudents->isNotEmpty())
                            <x-ui.card :padded="false" class="overflow-hidden">
                                <div class="border-b border-line p-4 sm:p-5">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h2 class="font-display text-lg font-extrabold text-ink">
                                                Needs Your Attention
                                            </h2>
                                            <x-ui.badge variant="warning">
                                                @if ($supportTotalCount > $supportStudents->count())
                                                    Top {{ $supportStudents->count() }} of {{ number_format($supportTotalCount) }}
                                                @else
                                                    {{ $supportStudents->count() }} {{ \Illuminate\Support\Str::plural('student', $supportStudents->count()) }}
                                                @endif
                                            </x-ui.badge>
                                        </div>
                                    </div>

                                    <p class="mt-1 text-xs leading-relaxed text-ink-muted sm:text-sm">
                                        Click any student to load them into the <strong>Send Support</strong> card.
                                    </p>

                                    <div class="mt-3.5 flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Filter priority students">
                                            <button
                                                type="button"
                                                x-on:click="setSupportFilter('all')"
                                                :class="supportFilter === 'all'
                                                    ? 'border-primary-strong bg-primary-tint text-primary-ink'
                                                    : 'border-line bg-surface text-ink-muted hover:text-ink'"
                                                class="inline-flex min-h-[44px] items-center rounded-xl border px-3 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                                            >
                                                All ({{ $supportStudents->count() }})
                                            </button>
                                            <button
                                                type="button"
                                                x-on:click="setSupportFilter('pending')"
                                                :class="supportFilter === 'pending'
                                                    ? 'border-warning-strong bg-warning-tint text-warning-ink'
                                                    : 'border-line bg-surface text-ink-muted hover:text-ink'"
                                                class="inline-flex min-h-[44px] items-center rounded-xl border px-3 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                                            >
                                                Diagnostic pending
                                            </button>
                                            <button
                                                type="button"
                                                x-on:click="setSupportFilter('at_risk')"
                                                :class="supportFilter === 'at_risk'
                                                    ? 'border-danger-strong bg-danger-tint text-danger-ink'
                                                    : 'border-line bg-surface text-ink-muted hover:text-ink'"
                                                class="inline-flex min-h-[44px] items-center rounded-xl border px-3 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                                            >
                                                At risk (&lt;25%)
                                            </button>
                                        </div>

                                        <div class="w-full sm:w-52">
                                            <label for="support-quick-search" class="sr-only">Filter priority list</label>
                                            <input
                                                id="support-quick-search"
                                                type="search"
                                                x-model="supportSearch"
                                                x-on:input="supportPage = 1"
                                                placeholder="Find name or ID..."
                                                class="w-full rounded-xl border border-line-strong bg-surface px-3 py-2 text-sm text-ink placeholder:text-ink-muted"
                                            />
                                        </div>
                                    </div>
                                </div>

                                <ul class="divide-y divide-line">
                                    <template x-for="row in pagedSupportRows" :key="row.id">
                                        <li
                                            :class="selectedStudentId === row.id ? 'bg-primary-tint/40' : ''"
                                            class="flex flex-col gap-3 p-4 transition-colors duration-150 ease-out sm:flex-row sm:items-center sm:justify-between sm:px-5"
                                        >
                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <a :href="row.showUrl" class="font-semibold text-ink underline-offset-2 hover:text-primary-ink hover:underline" x-text="row.name"></a>
                                                    <span
                                                        x-show="row.isCompleted"
                                                        class="inline-flex items-center rounded-full bg-danger-tint px-2.5 py-0.5 text-xs font-bold text-danger-ink"
                                                    >
                                                        At Risk
                                                    </span>
                                                    <span
                                                        x-show="!row.isCompleted"
                                                        class="inline-flex items-center rounded-full bg-warning-tint px-2.5 py-0.5 text-xs font-bold text-warning-ink"
                                                    >
                                                        Pending Diagnostic
                                                    </span>
                                                </div>
                                                <p class="mt-1 text-xs text-ink-muted">
                                                    ID: <span x-text="row.studentId"></span>
                                                    · Readiness:
                                                    <span class="font-semibold tabular-nums text-ink" x-text="row.readinessLabel"></span>
                                                </p>
                                            </div>

                                            <button
                                                type="button"
                                                x-on:click="pickStudent(row.id, row.name, row.firstName, row.studentId)"
                                                :class="selectedStudentId === row.id
                                                    ? 'border-primary-strong bg-primary-strong text-white'
                                                    : 'border-line-strong bg-surface text-primary-ink hover:border-primary-ink/50 hover:bg-primary-tint'"
                                                class="inline-flex min-h-[44px] shrink-0 items-center justify-center rounded-xl border px-3.5 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                                            >
                                                <span x-show="selectedStudentId !== row.id">Select</span>
                                                <span x-show="selectedStudentId === row.id" x-cloak>Selected ✓</span>
                                            </button>
                                        </li>
                                    </template>

                                    <li
                                        x-show="filteredSupportRows.length === 0"
                                        x-cloak
                                        class="px-5 py-8 text-center text-sm text-ink-muted"
                                    >
                                        No priority students match that filter.
                                    </li>
                                </ul>

                                <div
                                    x-show="supportTotalPages > 1 || @js($supportTotalCount > $supportStudents->count())"
                                    class="flex flex-wrap items-center justify-between gap-3 border-t border-line bg-surface-2/60 px-4 py-3 text-xs text-ink-muted sm:px-5"
                                >
                                    <div>
                                        <template x-if="supportTotalPages > 1">
                                            <span class="tabular-nums">
                                                Page <strong class="text-ink" x-text="Math.min(supportPage, supportTotalPages)"></strong>
                                                of <strong class="text-ink" x-text="supportTotalPages"></strong>
                                                (<span x-text="filteredSupportRows.length"></span> shown)
                                            </span>
                                        </template>
                                        @if ($supportTotalCount > $supportStudents->count())
                                            <a href="#student-roster" class="ml-2 font-bold text-primary-ink underline hover:no-underline">
                                                View all {{ number_format($supportTotalCount) }} in roster ↓
                                            </a>
                                        @endif
                                    </div>

                                    <div x-show="supportTotalPages > 1" class="flex items-center gap-2">
                                        <button
                                            type="button"
                                            x-on:click="supportPage = Math.max(1, supportPage - 1)"
                                            :disabled="supportPage <= 1"
                                            class="inline-flex min-h-[44px] items-center rounded-xl border border-line-strong bg-surface px-3 text-xs font-bold text-ink transition-colors duration-150 ease-out disabled:opacity-40"
                                        >
                                            Prev
                                        </button>
                                        <button
                                            type="button"
                                            x-on:click="supportPage = Math.min(supportTotalPages, supportPage + 1)"
                                            :disabled="supportPage >= supportTotalPages"
                                            class="inline-flex min-h-[44px] items-center rounded-xl border border-line-strong bg-surface px-3 text-xs font-bold text-ink transition-colors duration-150 ease-out disabled:opacity-40"
                                        >
                                            Next
                                        </button>
                                    </div>
                                </div>
                            </x-ui.card>
                        @else
                            <x-ui.card class="p-6 text-center sm:p-8">
                                <span class="inline-flex rounded-full bg-success-tint px-3 py-1 text-xs font-bold text-success-ink">
                                    All caught up
                                </span>
                                <h2 class="mt-3 font-display text-lg font-extrabold text-ink">
                                    No urgent student follow-ups right now
                                </h2>
                                <p class="mx-auto mt-1.5 max-w-md text-sm leading-relaxed text-ink-muted">
                                    Everyone in {{ $cohort->cohort_name }} has finished the diagnostic and is above 25% readiness. You can still send encouragement or a study plan to any student using the card beside this.
                                </p>
                            </x-ui.card>
                        @endif

                        {{-- Readiness Distribution stacked cleanly below Needs Your Attention --}}
                        <x-ui.card>
                            <div>
                                <h2 class="font-display text-lg font-extrabold text-ink">
                                    Readiness Distribution
                                </h2>
                                <p class="mt-1 text-xs text-ink-muted">
                                    Where your cohort stands based on completed diagnostics and practice.
                                </p>
                            </div>

                            @php
                                $bands = [
                                    'board_ready' => ['Board Ready', '≥ 75%', 'bg-success-strong'],
                                    'approaching' => ['Approaching', '50–74%', 'bg-info-strong'],
                                    'developing' => ['Developing', '25–49%', 'bg-warning-strong'],
                                    'at_risk' => ['At Risk', '< 25%', 'bg-danger-strong'],
                                ];

                                $readinessTotal = collect($bands)
                                    ->keys()
                                    ->sum(fn ($key) => $readinessBands[$key]);
                            @endphp

                            @if ($readinessTotal === 0)
                                <p class="mt-5 rounded-xl bg-surface-2 p-4 text-sm text-ink-muted">
                                    No readiness estimates yet. Scores appear once students finish their diagnostic exam.
                                </p>
                            @else
                                <div class="mt-5 space-y-4">
                                    @foreach ($bands as $key => [$label, $range, $colour])
                                        @php
                                            $count = $readinessBands[$key];
                                            $percentage = round(($count / $readinessTotal) * 100, 1);
                                        @endphp

                                        <div>
                                            <div class="mb-1.5 flex items-center justify-between gap-4 text-sm">
                                                <span class="font-semibold text-ink">
                                                    {{ $label }}
                                                    <span class="ml-1 text-xs font-normal text-ink-muted">{{ $range }}</span>
                                                </span>

                                                <span class="tabular-nums text-ink-muted">
                                                    <strong class="font-bold text-ink">{{ $count }}</strong> · {{ $percentage }}%
                                                </span>
                                            </div>

                                            <div
                                                class="h-2.5 overflow-hidden rounded-full bg-surface-2"
                                                role="progressbar"
                                                aria-label="{{ $label }}"
                                                aria-valuemin="0"
                                                aria-valuemax="100"
                                                aria-valuenow="{{ $percentage }}"
                                            >
                                                <div
                                                    class="h-full rounded-full {{ $colour }}"
                                                    style="width: {{ $percentage }}%"
                                                ></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            @if ($readinessBands['no_data'] > 0)
                                <p class="mt-5 rounded-xl bg-surface-2 px-3.5 py-2.5 text-xs leading-relaxed text-ink-muted">
                                    {{ $readinessBands['no_data'] }}
                                    {{ \Illuminate\Support\Str::plural('student', $readinessBands['no_data']) }}
                                    still waiting for a readiness estimate (diagnostic not yet completed).
                                </p>
                            @endif
                        </x-ui.card>
                    </div>

                    {{-- Right (Sticky): Unified, Non-Tech-Friendly Send Support Card --}}
                    <div class="lg:col-span-5">
                        <x-ui.card id="assign-intervention" class="flex h-full flex-col scroll-mt-24">
                            <div>
                                <h2 class="font-display text-lg font-extrabold text-ink">
                                    Send Support
                                </h2>
                                <p class="mt-1 text-xs leading-relaxed text-ink-muted sm:text-sm">
                                    Pick a student, choose what kind of help to send, and add a short note.
                                </p>
                            </div>

                            @if ($targets->isEmpty())
                                <x-ui.alert variant="warning" class="mt-4">
                                    No active students are available in this cohort yet.
                                </x-ui.alert>
                            @endif

                            <form
                                method="POST"
                                action="{{ route('faculty.interventions.store') }}"
                                class="mt-5 flex flex-1 flex-col gap-5"
                            >
                                @csrf
                                <input type="hidden" name="target_user_id" x-bind:value="selectedStudentId">
                                <input type="hidden" name="intervention_type" x-bind:value="selectedType">

                                {{-- 1. Student Recipient --}}
                                <div class="space-y-1.5" x-on:click.outside="studentPickerOpen = false" x-on:keydown.escape.window="studentPickerOpen = false">
                                    <label for="student-picker-search" class="block text-sm font-bold text-ink">
                                        Student <span class="text-danger-ink">*</span>
                                    </label>

                                    <div
                                        x-cloak
                                        x-show="selectedStudentId !== ''"
                                        class="flex items-center justify-between gap-3 rounded-xl border border-primary-strong/40 bg-primary-tint px-3.5 py-2.5"
                                    >
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-bold text-primary-ink" x-text="selectedStudentName"></p>
                                            <p class="text-xs text-primary-ink/80" x-text="selectedStudentCode"></p>
                                        </div>
                                        <button
                                            type="button"
                                            x-on:click="clearSelectedStudent()"
                                            class="inline-flex min-h-[44px] shrink-0 items-center rounded-lg px-2.5 text-xs font-bold text-primary-ink underline hover:no-underline"
                                        >
                                            Change
                                        </button>
                                    </div>

                                    <div x-show="selectedStudentId === ''" class="relative">
                                        <input
                                            id="student-picker-search"
                                            type="search"
                                            x-model="studentQuery"
                                            x-on:focus="studentPickerOpen = true"
                                            x-on:input="studentPickerOpen = true"
                                            placeholder="Search any student by name or ID..."
                                            autocomplete="off"
                                            class="w-full rounded-xl border border-line-strong bg-surface px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-muted"
                                        />

                                        @if ($targets->isNotEmpty())
                                            <div
                                                x-cloak
                                                x-show="studentPickerOpen"
                                                x-transition.opacity.duration.150ms
                                                class="absolute left-0 right-0 z-20 mt-1.5 overflow-hidden rounded-xl border border-line-strong bg-surface shadow-lg"
                                            >
                                                <div class="border-b border-line bg-surface-2 px-3.5 py-2 text-[11px] font-semibold text-ink-muted">
                                                    <span x-show="studentQuery.trim() === ''">
                                                        Showing <span x-text="visibleTargets.length"></span> of <span x-text="allTargets.length"></span> students — type to narrow
                                                    </span>
                                                    <span x-show="studentQuery.trim() !== ''">
                                                        <span x-text="matchingTargets.length"></span> matching {{ \Illuminate\Support\Str::plural('student', $targets->count()) }}
                                                    </span>
                                                </div>

                                                <div class="max-h-56 divide-y divide-line overflow-y-auto">
                                                    <template x-for="target in visibleTargets" :key="target.id">
                                                        <button
                                                            type="button"
                                                            x-on:click="pickStudent(target.id, target.name, target.firstName, target.studentId, false)"
                                                            class="flex min-h-[44px] w-full items-center justify-between gap-2 px-3.5 py-2 text-left text-sm transition-colors duration-150 ease-out hover:bg-primary-tint/50"
                                                        >
                                                            <span class="truncate font-semibold text-ink" x-text="target.name"></span>
                                                            <span class="shrink-0 text-xs tabular-nums text-ink-muted" x-text="target.studentId"></span>
                                                        </button>
                                                    </template>

                                                    <div
                                                        x-show="visibleTargets.length === 0"
                                                        class="px-3.5 py-4 text-center text-xs text-ink-muted"
                                                    >
                                                        No students match “<span x-text="studentQuery"></span>”.
                                                    </div>
                                                </div>
                                            </div>
                                        @endif

                                        <p class="mt-1 text-xs text-ink-muted">
                                            Tip: Click <strong>Select</strong> on any student on the left, or search all {{ number_format($targets->count()) }} students here.
                                        </p>
                                    </div>

                                    @error('target_user_id')
                                        <p class="text-xs font-semibold text-danger-ink">{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- 2. Kind of Support --}}
                                <div class="space-y-1.5">
                                    <span class="block text-sm font-bold text-ink">
                                        Kind of Support <span class="text-danger-ink">*</span>
                                    </span>

                                    <div class="flex flex-wrap gap-1.5" role="radiogroup" aria-label="Kind of support">
                                        @foreach ($interventionTypes as $value => $label)
                                            <button
                                                type="button"
                                                role="radio"
                                                :aria-checked="(selectedType === @js($value)).toString()"
                                                x-on:click="selectedType = @js($value)"
                                                :class="selectedType === @js($value)
                                                    ? 'border-primary-strong bg-primary-tint text-primary-ink'
                                                    : 'border-line bg-surface text-ink-muted hover:text-ink'"
                                                class="inline-flex min-h-[44px] items-center rounded-xl border px-3 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                                            >
                                                {{ $label }}
                                            </button>
                                        @endforeach
                                    </div>

                                    <p class="text-xs leading-relaxed text-ink-muted" x-text="typeHints[selectedType] || ''"></p>

                                    @error('intervention_type')
                                        <p class="text-xs font-semibold text-danger-ink">{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- 3. PhLE Subject + Optional Topic --}}
                                <div class="space-y-1.5">
                                    <label for="domain_id" class="block text-sm font-bold text-ink">
                                        PhLE Subject <span class="text-danger-ink">*</span>
                                    </label>

                                    <select
                                        id="domain_id"
                                        name="domain_id"
                                        x-model="selectedDomain"
                                        x-on:change="
                                            const c = document.getElementById('competency_id');
                                            if (c) c.value = '';
                                        "
                                        required
                                        class="ui-field-control w-full"
                                        @error('domain_id') aria-invalid="true" @enderror
                                    >
                                        <option value="">Choose a PhLE subject...</option>

                                        @foreach ($formOptions as $domain)
                                            <option
                                                value="{{ $domain->domain_id }}"
                                                @selected((string) old('domain_id') === (string) $domain->domain_id)
                                            >
                                                Domain {{ $domain->domain_number }} — {{ $domain->domain_name }}
                                            </option>
                                        @endforeach
                                    </select>

                                    @error('domain_id')
                                        <p class="text-xs font-semibold text-danger-ink">{{ $message }}</p>
                                    @enderror

                                    <div x-show="selectedDomain !== ''" x-cloak class="pt-1">
                                        <button
                                            type="button"
                                            x-on:click="showTopicPicker = !showTopicPicker"
                                            class="inline-flex min-h-[44px] items-center text-xs font-bold text-primary-ink underline hover:no-underline"
                                        >
                                            <span x-show="!showTopicPicker">+ Narrow down to a specific topic (optional)</span>
                                            <span x-show="showTopicPicker" x-cloak>Hide specific topic</span>
                                        </button>

                                        <div x-show="showTopicPicker" x-cloak class="mt-2 space-y-1.5">
                                            <label for="competency_id" class="block text-sm font-bold text-ink">
                                                Specific Topic <span class="font-normal text-ink-muted">(optional)</span>
                                            </label>

                                            <select
                                                id="competency_id"
                                                name="competency_id"
                                                class="ui-field-control w-full"
                                                @error('competency_id') aria-invalid="true" @enderror
                                            >
                                                <option value="">Entire subject</option>

                                                @foreach ($formOptions as $domain)
                                                    <optgroup
                                                        label="Domain {{ $domain->domain_number }} — {{ $domain->domain_name }}"
                                                        x-bind:disabled="selectedDomain !== @js((string) $domain->domain_id)"
                                                    >
                                                        @foreach ($domain->competencies as $competency)
                                                            <option
                                                                value="{{ $competency->competency_id }}"
                                                                @selected(old('competency_id') === $competency->competency_id)
                                                            >
                                                                {{ $competency->competency_code }} — {{ $competency->title }}
                                                            </option>
                                                        @endforeach
                                                    </optgroup>
                                                @endforeach
                                            </select>

                                            <p class="text-xs text-ink-muted">Leave on “Entire subject” if you want to cover the whole domain.</p>

                                            @error('competency_id')
                                                <p class="text-xs font-semibold text-danger-ink">{{ $message }}</p>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                {{-- 4. Short Note + 1-Tap Quick Starters --}}
                                <div class="flex flex-1 flex-col space-y-2">
                                    <div class="flex items-baseline justify-between gap-2">
                                        <label for="custom_message" class="text-sm font-bold text-ink">
                                            Note for Student <span class="font-normal text-ink-muted">(optional)</span>
                                        </label>
                                        <span class="text-xs tabular-nums text-ink-muted">
                                            <span x-text="messageText.length"></span>/1000
                                        </span>
                                    </div>

                                    <div class="flex flex-wrap gap-1.5">
                                        <button
                                            type="button"
                                            x-on:click="applyTemplate('Please complete your diagnostic exam this week so we can map your PhLE readiness and build your review plan.', 'reminder')"
                                            class="inline-flex min-h-[44px] items-center rounded-xl border border-line bg-surface-2 px-2.5 text-xs font-semibold text-ink transition-colors duration-150 ease-out hover:border-primary-ink/40 hover:bg-primary-tint hover:text-primary-ink active:scale-[0.97] motion-reduce:transition-none"
                                        >
                                            + Finish diagnostic
                                        </button>
                                        <button
                                            type="button"
                                            x-on:click="applyTemplate('Focus your next few practice sessions on this subject and review the Micro Pearls for any missed items.', 'study_plan')"
                                            class="inline-flex min-h-[44px] items-center rounded-xl border border-line bg-surface-2 px-2.5 text-xs font-semibold text-ink transition-colors duration-150 ease-out hover:border-primary-ink/40 hover:bg-primary-tint hover:text-primary-ink active:scale-[0.97] motion-reduce:transition-none"
                                        >
                                            + Review subject
                                        </button>
                                        <button
                                            type="button"
                                            x-on:click="applyTemplate('Let’s meet briefly during consultation hours to go over your progress in this subject together.', 'meeting')"
                                            class="inline-flex min-h-[44px] items-center rounded-xl border border-line bg-surface-2 px-2.5 text-xs font-semibold text-ink transition-colors duration-150 ease-out hover:border-primary-ink/40 hover:bg-primary-tint hover:text-primary-ink active:scale-[0.97] motion-reduce:transition-none"
                                        >
                                            + Schedule check-in
                                        </button>
                                    </div>

                                    <textarea
                                        id="custom_message"
                                        name="custom_message"
                                        rows="4"
                                        maxlength="1000"
                                        x-model="messageText"
                                        placeholder="Write a short, encouraging message or tap a starter above..."
                                        class="ui-field-control min-h-[112] w-full flex-1 resize-none"
                                        @error('custom_message') aria-invalid="true" @enderror
                                    >{{ old('custom_message') }}</textarea>

                                    @error('custom_message')
                                        <p class="text-xs font-semibold text-danger-ink">{{ $message }}</p>
                                    @enderror
                                </div>

                                {{-- 5. Clear Primary Action --}}
                                <div class="space-y-2 pt-1">
                                    <button
                                        type="submit"
                                        x-bind:disabled="!canSubmit || @js($targets->isEmpty())"
                                        class="ui-button ui-button-primary flex w-full items-center justify-center"
                                    >
                                        <span x-show="selectedStudentFirstName === ''">Send Support</span>
                                        <span x-show="selectedStudentFirstName !== ''" x-cloak>
                                            Send to <span x-text="selectedStudentFirstName"></span>
                                        </span>
                                    </button>

                                    <p x-show="!canSubmit" class="text-center text-xs text-ink-muted">
                                        <span x-show="selectedStudentId === ''">Choose a student above to get started.</span>
                                        <span x-show="selectedStudentId !== '' && selectedDomain === ''" x-cloak>Pick a PhLE subject to enable sending.</span>
                                    </p>
                                </div>
                            </form>
                        </x-ui.card>
                    </div>
                </section>

                {{-- 3. PhLE Subject Mastery (compact 2-column grid for all 6 domains) --}}
                <x-ui.card>
                    <div>
                        <h2 class="font-display text-lg font-extrabold text-ink">
                            PhLE Subject Mastery
                        </h2>
                        <p class="mt-1 text-xs text-ink-muted">
                            Click <strong>Focus</strong> on any weak subject to pre-select it in Send Support.
                        </p>
                    </div>

                    <div class="mt-4 grid items-start gap-3 md:grid-cols-2">
                        @foreach ($domainMastery as $domain)
                            @php
                                $pct = $domain['avg_mastery_pct'];
                                $barColor = match (true) {
                                    $pct === null => 'bg-line-strong',
                                    $pct >= 75 => 'bg-success-strong',
                                    $pct >= 50 => 'bg-info-strong',
                                    $pct >= 25 => 'bg-warning-strong',
                                    default => 'bg-danger-strong',
                                };
                            @endphp
                            <div x-data="{ open: false }" class="rounded-xl border border-line bg-surface-2/40 p-3.5">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-baseline justify-between gap-2">
                                            <p class="truncate text-sm font-bold text-ink" title="Domain {{ $domain['domain_number'] }} — {{ $domain['domain_name'] }}">
                                                Domain {{ $domain['domain_number'] }}
                                                <span class="font-normal text-ink-muted">— {{ $domain['domain_name'] }}</span>
                                            </p>
                                            <span class="shrink-0 font-display text-sm font-extrabold tabular-nums text-ink">
                                                {{ $pct !== null ? number_format($pct, 1).'%' : '—' }}
                                            </span>
                                        </div>

                                        <div class="mt-2 flex items-center gap-3">
                                            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-surface-2">
                                                <div
                                                    class="h-full rounded-full {{ $barColor }}"
                                                    style="width: {{ $pct !== null ? min(100, max(0, $pct)) : 0 }}%"
                                                ></div>
                                            </div>
                                            <span class="shrink-0 text-[11px] tabular-nums text-ink-muted">
                                                {{ $domain['student_count'] }} {{ \Illuminate\Support\Str::plural('student', $domain['student_count']) }}
                                            </span>
                                        </div>
                                    </div>

                                    <button
                                        type="button"
                                        x-on:click="pickDomain(@js($domain['domain_id']))"
                                        class="inline-flex min-h-[44px] shrink-0 items-center rounded-xl border border-line bg-surface px-3 text-xs font-bold text-ink-muted transition-colors duration-150 ease-out hover:border-primary-ink/50 hover:bg-primary-tint hover:text-primary-ink active:scale-[0.97] motion-reduce:transition-none"
                                        aria-label="Focus support on Domain {{ $domain['domain_number'] }}"
                                    >
                                        Focus
                                    </button>
                                </div>

                                @if (! empty($domain['competencies']))
                                    <div class="mt-2.5 border-t border-line/60 pt-2">
                                        <button
                                            type="button"
                                            @click="open = !open"
                                            :aria-expanded="open"
                                            class="inline-flex items-center gap-1 text-[11px] font-bold text-primary-ink hover:underline"
                                        >
                                            <span>Sub-topics ({{ count($domain['competencies']) }})</span>
                                            <span aria-hidden="true" class="inline-block transition-transform duration-150" :class="open ? 'rotate-180' : ''">▾</span>
                                        </button>

                                        <div x-show="open" x-cloak class="mt-2 space-y-1.5 rounded-xl border border-line bg-surface p-2.5">
                                            @foreach ($domain['competencies'] as $comp)
                                                @php
                                                    $cpct = $comp['avg_mastery_pct'];
                                                @endphp
                                                <div class="flex items-center justify-between gap-2 text-xs">
                                                    <span class="min-w-0 truncate text-ink" title="{{ $comp['title'] }}">
                                                        <span class="font-mono text-[10px] font-bold text-primary-ink">{{ $comp['code'] }}</span>
                                                        {{ $comp['title'] }}
                                                    </span>
                                                    <span class="shrink-0 font-mono text-[11px] font-bold tabular-nums {{ $cpct !== null && $cpct < 50 ? 'text-danger-ink' : 'text-ink' }}">
                                                        {{ $cpct !== null ? number_format($cpct, 1).'%' : '—' }}
                                                    </span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>

                {{-- 4. Full Searchable Student Roster (100+ Students) --}}
                <x-ui.card :padded="false" id="student-roster" class="overflow-hidden">
                    <div class="border-b border-line p-4 sm:p-6">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 class="font-display text-lg font-extrabold text-ink">
                                    Student Roster
                                </h2>
                                <p class="mt-1 text-sm text-ink-muted">
                                    @if ($students->total() > 0)
                                        Showing {{ $students->firstItem() }}–{{ $students->lastItem() }} of {{ number_format($students->total()) }}
                                        {{ \Illuminate\Support\Str::plural('student', $students->total()) }} in {{ $cohort->cohort_name }}.
                                    @else
                                        Active students currently assigned to {{ $cohort->cohort_name }}.
                                    @endif
                                </p>
                            </div>

                            @if ($hasRosterFilter)
                                <a
                                    href="{{ route('faculty.dashboard') }}#student-roster"
                                    class="inline-flex min-h-[44px] items-center text-xs font-bold text-primary-ink underline hover:no-underline"
                                >
                                    Clear filters
                                </a>
                            @endif
                        </div>

                        <form
                            method="GET"
                            action="{{ route('faculty.dashboard') }}#student-roster"
                            class="mt-4 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between"
                        >
                            <div class="flex flex-wrap items-center gap-2">
                                @php
                                    $rosterTabs = [
                                        'all' => 'All students',
                                        'diagnostic_done' => 'Diagnostic done',
                                        'diagnostic_pending' => 'Pending diagnostic',
                                        'at_risk' => 'At risk (<25%)',
                                    ];
                                @endphp
                                @foreach ($rosterTabs as $tabKey => $tabLabel)
                                    <a
                                        href="{{ route('faculty.dashboard', array_filter([
                                            'search' => $rosterSearch !== '' ? $rosterSearch : null,
                                            'roster_filter' => $tabKey !== 'all' ? $tabKey : null,
                                        ])) }}#student-roster"
                                        class="inline-flex min-h-[44px] items-center rounded-xl border px-3.5 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none {{ $rosterFilter === $tabKey
                                            ? 'border-primary-strong bg-primary-tint text-primary-ink'
                                            : 'border-line bg-surface text-ink-muted hover:text-ink' }}"
                                    >
                                        {{ $tabLabel }}
                                    </a>
                                @endforeach
                            </div>

                            <div class="flex items-center gap-2">
                                @if ($rosterFilter !== 'all')
                                    <input type="hidden" name="roster_filter" value="{{ $rosterFilter }}">
                                @endif
                                <label for="roster-search" class="sr-only">Search students by name or student ID</label>
                                <input
                                    id="roster-search"
                                    type="search"
                                    name="search"
                                    value="{{ $rosterSearch }}"
                                    placeholder="Search name or Student ID..."
                                    class="w-full rounded-xl border border-line-strong bg-surface px-3.5 py-2 text-sm text-ink placeholder:text-ink-muted sm:w-64"
                                />
                                <x-ui.button type="submit" variant="secondary">
                                    Search
                                </x-ui.button>
                            </div>
                        </form>
                    </div>

                    {{-- Mobile Cards (< md) --}}
                    <ul class="divide-y divide-line md:hidden">
                        @forelse ($students as $student)
                            @php
                                $fullName = trim($student->first_name.' '.$student->last_name);
                            @endphp
                            <li class="space-y-3 p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <a
                                            href="{{ route('faculty.students.show', $student) }}"
                                            class="font-semibold text-ink underline-offset-2 hover:text-primary-ink hover:underline"
                                        >
                                            {{ $fullName }}
                                        </a>
                                        <p class="mt-0.5 text-xs text-ink-muted">
                                            ID: {{ $student->student_id ?? 'Not assigned' }}
                                        </p>
                                    </div>
                                    <span class="shrink-0 font-display text-base font-extrabold tabular-nums text-ink">
                                        {{ $student->predicted_readiness_pct !== null
                                            ? number_format((float) $student->predicted_readiness_pct, 2).'%'
                                            : '—' }}
                                    </span>
                                </div>

                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <x-ui.badge :variant="$student->is_diagnostic_completed ? 'success' : 'warning'">
                                        {{ $student->is_diagnostic_completed ? 'Complete' : 'Pending' }}
                                    </x-ui.badge>

                                    <div class="flex flex-wrap items-center gap-2">
                                        <a
                                            href="{{ route('faculty.students.show', $student) }}"
                                            class="inline-flex min-h-[44px] items-center rounded-xl border border-line bg-surface px-3 text-xs font-bold text-ink transition-colors duration-150 ease-out hover:border-primary-ink/50 hover:text-primary-ink active:scale-[0.97] motion-reduce:transition-none"
                                        >
                                            View mastery
                                        </a>
                                        <button
                                            type="button"
                                            x-on:click="pickStudent(
                                                @js($student->user_id),
                                                @js($fullName),
                                                @js($student->first_name),
                                                @js($student->student_id ?? 'No ID')
                                            )"
                                            class="inline-flex min-h-[44px] items-center rounded-xl border border-line-strong bg-surface px-3.5 text-xs font-bold text-primary-ink transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                                        >
                                            Select
                                        </button>
                                    </div>
                                </div>
                            </li>
                        @empty
                            <li class="px-4 py-10 text-center text-sm text-ink-muted">
                                @if ($hasRosterFilter)
                                    No students match your current search or filter.
                                @else
                                    No active students are assigned to this cohort.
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
                                    <th scope="col" class="px-6 py-3 text-right font-bold">Action</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-line">
                                @forelse ($students as $student)
                                    @php
                                        $fullName = trim($student->first_name.' '.$student->last_name);
                                    @endphp
                                    <tr>
                                        <td class="px-6 py-3.5 font-semibold text-ink">
                                            <a href="{{ route('faculty.students.show', $student) }}" class="underline-offset-2 hover:text-primary-ink hover:underline">
                                                {{ $fullName }}
                                            </a>
                                        </td>

                                        <td class="px-4 py-3.5 text-ink-muted">
                                            {{ $student->student_id ?? '—' }}
                                        </td>

                                        <td class="px-4 py-3.5">
                                            <x-ui.badge :variant="$student->is_diagnostic_completed ? 'success' : 'warning'">
                                                {{ $student->is_diagnostic_completed ? 'Complete' : 'Pending' }}
                                            </x-ui.badge>
                                        </td>

                                        <td class="px-4 py-3.5 text-right font-semibold tabular-nums text-ink">
                                            {{ $student->predicted_readiness_pct !== null
                                                ? number_format((float) $student->predicted_readiness_pct, 2).'%'
                                                : '—' }}
                                        </td>

                                        <td class="px-6 py-3.5 text-right">
                                            <div class="inline-flex items-center justify-end gap-2">
                                                <a href="{{ route('faculty.students.show', $student) }}" class="inline-flex min-h-[44px] items-center rounded-xl border border-line bg-surface px-3 text-xs font-bold text-ink transition-colors duration-150 ease-out hover:border-primary-ink/50 hover:text-primary-ink active:scale-[0.97] motion-reduce:transition-none">
                                                    View mastery
                                                </a>
                                                <button
                                                    type="button"
                                                    x-on:click="pickStudent(
                                                        @js($student->user_id),
                                                        @js($fullName),
                                                        @js($student->first_name),
                                                        @js($student->student_id ?? 'No ID')
                                                    )"
                                                    class="inline-flex min-h-[44px] items-center rounded-xl border border-line bg-surface px-3.5 text-xs font-bold text-primary-ink transition-colors duration-150 ease-out hover:border-primary-ink/50 hover:bg-primary-tint active:scale-[0.97] motion-reduce:transition-none"
                                                >
                                                    Select
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-10 text-center text-ink-muted">
                                            @if ($hasRosterFilter)
                                                No students match your current search or filter.
                                            @else
                                                No active students are assigned to this cohort.
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($students->hasPages())
                        <div class="border-t border-line px-4 py-4 sm:px-6">
                            {{ $students->links() }}
                        </div>
                    @endif
                </x-ui.card>

                {{-- Compact Intervention History Footer Strip --}}
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-line bg-surface px-5 py-4 text-sm">
                    <p class="text-ink-muted">
                        Support history:
                        <strong class="font-bold tabular-nums text-ink">{{ $interventionCounts['total'] }}</strong> total ·
                        <strong class="font-bold tabular-nums text-warning-ink">{{ $interventionCounts['open'] }}</strong> open ·
                        <strong class="font-bold tabular-nums text-success-ink">{{ $interventionCounts['completed'] }}</strong> completed
                    </p>
                    <x-ui.button
                        variant="secondary"
                        :href="route('faculty.interventions.index')"
                    >
                        View Full History
                    </x-ui.button>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
