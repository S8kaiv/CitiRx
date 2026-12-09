<x-app-layout>
    @php
        $selectedCohort = $selectedCohortId ? $cohorts->firstWhere('cohort_id', $selectedCohortId) : null;
        $scopeLabel = $selectedCohort ? $selectedCohort->cohort_name : 'All cohorts';

        $targetOptions = ($assignTargets ?? collect())->map(fn ($student) => [
            'id' => (string) $student->user_id,
            'firstName' => $student->first_name,
            'name' => trim($student->first_name.' '.$student->last_name),
            'studentId' => $student->student_id ?? 'No ID',
            'cohortId' => (string) ($student->cohort_id ?? ''),
            'cohortName' => $student->cohort?->cohort_name ?? 'No cohort',
            'actionUrl' => route('dean.students.interventions.store', $student),
            'search' => strtolower($student->first_name.' '.$student->last_name.' '.($student->student_id ?? '').' '.($student->cohort?->cohort_name ?? '')),
        ])->values();

        $typeHints = [
            'reminder' => 'A gentle nudge to finish the diagnostic or resume review.',
            'study_plan' => 'Recommend focused practice and Micro Pearls for a subject.',
            'advisory' => 'Share general study advice or exam strategy.',
            'meeting' => 'Invite the student to a quick 1-on-1 check-in.',
            'other' => 'Record any other kind of academic follow-up.',
        ];

        $queueCards = [
            ['href' => route('dean.research-forms.index'), 'label' => 'Research reviews', 'count' => $pendingReviews, 'warn' => $pendingReviews > 0, 'sub' => $pendingReviews > 0 ? 'Awaiting approval' : 'All forms reviewed'],
            ['href' => route('dean.names.index'), 'label' => 'Name requests', 'count' => $pendingNames, 'warn' => $pendingNames > 0, 'sub' => $pendingNames > 0 ? 'Pending verification' : 'No pending requests'],
            ['href' => route('dean.interventions.index', ['status' => 'open']), 'label' => 'Open interventions', 'count' => $openInterventions, 'warn' => false, 'sub' => number_format($completedInterventions).' completed'],
            ['href' => route('dean.students.index'), 'label' => 'Active students', 'count' => $totalStudents, 'warn' => false, 'sub' => 'Across '.number_format($cohorts->count()).' '.\Illuminate\Support\Str::plural('cohort', $cohorts->count())],
        ];
    @endphp

    <x-slot name="header">
        <x-ui.page-header title="Dean Workspace">
            <x-slot:actions>
                <form method="GET" action="{{ route('dean.dashboard') }}">
                    <label for="dean-dash-cohort" class="sr-only">Scope by cohort</label>
                    <select id="dean-dash-cohort" name="cohort_id" onchange="this.form.submit()" class="ui-field-control min-w-[12rem]">
                        <option value="">All cohorts</option>
                        @foreach ($cohorts as $cohort)
                            <option value="{{ $cohort->cohort_id }}" @selected($selectedCohortId === $cohort->cohort_id)>{{ $cohort->cohort_name }}</option>
                        @endforeach
                    </select>
                </form>

                <x-ui.button variant="secondary" :href="route('dean.reports.student-analysis', $selectedCohortId ? ['cohort_id' => $selectedCohortId] : [])">
                    Export Analysis (.xlsx)
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot>

    <div
        x-data="{
            selectedStudentId: @js((string) request('student', '')),
            selectedStudentName: '',
            selectedStudentFirstName: '',
            selectedStudentMeta: '',
            selectedCohortId: '',
            formAction: '',
            selectedFacultyId: @js((string) old('faculty_id', '')),
            studentQuery: '',
            studentPickerOpen: false,
            selectedDomain: @js((string) old('domain_id', request('domain', ''))),
            selectedType: @js((string) old('intervention_type', 'reminder')),
            showTopicPicker: @js(old('competency_id') !== null && old('competency_id') !== ''),
            messageText: @js((string) old('custom_message', '')),
            typeHints: @js($typeHints),
            allTargets: @js($targetOptions),
            facultyByCohort: @js($facultyByCohort ?? []),

            init() {
                if (this.selectedStudentId) {
                    const match = this.allTargets.find((t) => t.id === this.selectedStudentId);
                    if (match) this.pickStudent(match, this.selectedDomain || null, false);
                }
            },
            get matchingTargets() {
                const q = this.studentQuery.trim().toLowerCase();
                return q ? this.allTargets.filter((t) => t.search.includes(q)) : this.allTargets;
            },
            get visibleTargets() { return this.matchingTargets.slice(0, 8); },
            get availableFaculty() { return this.selectedCohortId ? (this.facultyByCohort[this.selectedCohortId] || []) : []; },
            get canSubmit() { return this.selectedStudentId !== '' && this.formAction !== '' && this.selectedFacultyId !== '' && this.selectedDomain !== ''; },
            pickStudent(target, domainId = null, shouldScroll = true) {
                this.selectedStudentId = target.id;
                this.selectedStudentName = target.name;
                this.selectedStudentFirstName = target.firstName || target.name;
                this.selectedStudentMeta = target.studentId + ' · ' + target.cohortName;
                this.selectedCohortId = target.cohortId || '';
                this.formAction = target.actionUrl;
                this.studentQuery = '';
                this.studentPickerOpen = false;
                this.selectedFacultyId = this.availableFaculty.length === 1 ? this.availableFaculty[0].id : '';
                if (domainId) {
                    this.selectedDomain = String(domainId);
                    const c = document.getElementById('dean_competency_id');
                    if (c) c.value = '';
                }
                if (shouldScroll) this.$nextTick(() => document.getElementById('dean-assign-intervention')?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
            },
            clearSelectedStudent() {
                this.selectedStudentId = this.selectedStudentName = this.selectedStudentFirstName = this.selectedStudentMeta = this.selectedCohortId = this.selectedFacultyId = this.formAction = '';
                this.studentPickerOpen = true;
                this.$nextTick(() => document.getElementById('dean-student-picker-search')?.focus({ preventScroll: true }));
            },
            pickDomain(domainId) {
                this.selectedDomain = String(domainId);
                const c = document.getElementById('dean_competency_id');
                if (c) c.value = '';
                this.$nextTick(() => document.getElementById('dean-assign-intervention')?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
            },
            applyTemplate(text, type) {
                this.messageText = text;
                if (type) this.selectedType = type;
                this.$nextTick(() => document.getElementById('dean_custom_message')?.focus({ preventScroll: true }));
            },
        }"
        class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8"
    >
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

        <section aria-label="Needs Dean attention" class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4">
            @foreach ($queueCards as $card)
                <a
                    href="{{ $card['href'] }}"
                    class="group flex flex-col justify-between rounded-2xl border p-4 transition-colors duration-150 ease-out active:scale-[0.98] motion-reduce:transition-none sm:p-5 {{ $card['warn']
                        ? 'border-warning-strong/40 bg-warning-tint/40 hover:border-warning-strong'
                        : 'border-line bg-surface hover:border-primary-ink/40 hover:bg-surface-2' }}"
                >
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-bold {{ $card['warn'] ? 'text-warning-ink' : 'text-ink-muted' }}">{{ $card['label'] }}</span>
                        <span class="text-xs font-bold text-primary-ink transition-transform duration-150 ease-out group-hover:translate-x-0.5 motion-reduce:transition-none" aria-hidden="true">→</span>
                    </div>
                    <p class="mt-2 font-display text-2xl font-extrabold tabular-nums text-ink sm:text-3xl">{{ number_format($card['count']) }}</p>
                    <p class="mt-1 text-xs {{ $card['warn'] ? 'font-semibold text-warning-ink' : 'text-ink-muted' }}">{{ $card['sub'] }}</p>
                </a>
            @endforeach
        </section>

        <section class="grid items-start gap-6 lg:grid-cols-12 lg:items-stretch" aria-label="Academic overview and support delegation">
            <div class="space-y-6 lg:col-span-7">
                <x-ui.card>
                    <h2 class="font-display text-lg font-extrabold text-ink">PhLE Subject Mastery</h2>
                    <p class="mt-1 text-xs text-ink-muted">Weighted average for <strong class="text-ink">{{ $scopeLabel }}</strong>. Click <strong>Focus</strong> to target a subject.</p>

                    <div class="mt-4 divide-y divide-line">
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
                            <div x-data="{ open: false }" class="py-3 first:pt-1 last:pb-0">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-baseline justify-between gap-2">
                                            <p class="truncate text-sm font-bold text-ink" title="Domain {{ $domain['domain_number'] }} — {{ $domain['domain_name'] }}">
                                                Domain {{ $domain['domain_number'] }} <span class="font-normal text-ink-muted">— {{ $domain['domain_name'] }}</span>
                                            </p>
                                            <span class="shrink-0 font-display text-sm font-extrabold tabular-nums text-ink">{{ $pct !== null ? number_format($pct, 1).'%' : '—' }}</span>
                                        </div>
                                        <div class="mt-1.5 flex items-center gap-3">
                                            <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-surface-2">
                                                <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $pct !== null ? min(100, max(0, $pct)) : 0 }}%"></div>
                                            </div>
                                            <span class="shrink-0 text-[11px] tabular-nums text-ink-muted">{{ number_format($domain['student_count']) }} {{ \Illuminate\Support\Str::plural('student', $domain['student_count']) }}</span>
                                        </div>
                                    </div>
                                    <button type="button" x-on:click="pickDomain(@js($domain['domain_id']))" class="inline-flex min-h-[44px] shrink-0 items-center rounded-xl border border-line bg-surface px-3 text-xs font-bold text-ink-muted hover:border-primary-ink/50 hover:bg-primary-tint hover:text-primary-ink">Focus</button>
                                </div>

                                @if (! empty($domain['competencies']))
                                    <div class="mt-2">
                                        <button
                                            type="button"
                                            @click="open = !open"
                                            :aria-expanded="open"
                                            class="inline-flex items-center gap-1 text-[11px] font-bold text-primary-ink hover:underline"
                                        >
                                            <span>Sub-topics ({{ count($domain['competencies']) }})</span>
                                            <span aria-hidden="true" class="inline-block transition-transform duration-150" :class="open ? 'rotate-180' : ''">▾</span>
                                        </button>

                                        <div x-show="open" x-cloak class="mt-2 space-y-1.5 rounded-xl border border-line bg-surface-2/60 p-3">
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

                <x-ui.card>
                    <h2 class="font-display text-lg font-extrabold text-ink">Readiness Distribution</h2>
                    <p class="mt-1 text-xs text-ink-muted">Estimated readiness bands for <strong class="text-ink">{{ $scopeLabel }}</strong>.</p>

                    @php
                        $bands = [
                            'board_ready' => ['Board Ready', '≥ 75%', 'bg-success-strong'],
                            'approaching' => ['Approaching', '50–74%', 'bg-info-strong'],
                            'developing' => ['Developing', '25–49%', 'bg-warning-strong'],
                            'at_risk' => ['At Risk', '< 25%', 'bg-danger-strong'],
                        ];
                        $readinessTotal = collect($bands)->keys()->sum(fn ($key) => $readinessBands[$key] ?? 0);
                    @endphp

                    @if ($readinessTotal === 0)
                        <p class="mt-4 rounded-xl bg-surface-2 p-4 text-sm text-ink-muted">No readiness estimates yet for {{ $scopeLabel }}.</p>
                    @else
                        <div class="mt-4 space-y-3.5">
                            @foreach ($bands as $key => [$label, $range, $colour])
                                @php
                                    $count = (int) ($readinessBands[$key] ?? 0);
                                    $percentage = round(($count / $readinessTotal) * 100, 1);
                                @endphp
                                <div>
                                    <div class="mb-1 flex items-center justify-between gap-4 text-sm">
                                        <span class="font-semibold text-ink">{{ $label }} <span class="ml-1 text-xs font-normal text-ink-muted">{{ $range }}</span></span>
                                        <span class="tabular-nums text-ink-muted"><strong class="font-bold text-ink">{{ number_format($count) }}</strong> · {{ $percentage }}%</span>
                                    </div>
                                    <div class="h-2 overflow-hidden rounded-full bg-surface-2" role="progressbar" aria-label="{{ $label }}" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percentage }}">
                                        <div class="h-full rounded-full {{ $colour }}" style="width: {{ $percentage }}%"></div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if (($readinessBands['no_data'] ?? 0) > 0)
                        <p class="mt-4 rounded-xl bg-surface-2 px-3.5 py-2.5 text-xs text-ink-muted">
                            {{ number_format($readinessBands['no_data']) }} {{ \Illuminate\Support\Str::plural('student', $readinessBands['no_data']) }} still waiting for a readiness estimate.
                        </p>
                    @endif
                </x-ui.card>
            </div>

            <div class="lg:col-span-5">
                <x-ui.card id="dean-assign-intervention" class="flex h-full flex-col scroll-mt-24">
                    <h2 class="font-display text-lg font-extrabold text-ink">Assign Support</h2>
                    <p class="mt-1 text-xs text-ink-muted sm:text-sm">Pick a student, assign a cohort faculty adviser, and send PhLE guidance.</p>

                    <form method="POST" x-bind:action="formAction" class="mt-5 flex flex-1 flex-col gap-4">
                        @csrf
                        <input type="hidden" name="intervention_type" x-bind:value="selectedType">

                        <div class="space-y-1.5" x-on:click.outside="studentPickerOpen = false" x-on:keydown.escape.window="studentPickerOpen = false">
                            <label for="dean-student-picker-search" class="block text-sm font-bold text-ink">Student <span class="text-danger-ink">*</span></label>
                            <div x-cloak x-show="selectedStudentId !== ''" class="flex items-center justify-between gap-3 rounded-xl border border-primary-strong/40 bg-primary-tint px-3.5 py-2.5">
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-bold text-primary-ink" x-text="selectedStudentName"></p>
                                    <p class="truncate text-xs text-primary-ink/80" x-text="selectedStudentMeta"></p>
                                </div>
                                <button type="button" x-on:click="clearSelectedStudent()" class="inline-flex min-h-[44px] shrink-0 items-center px-2 text-xs font-bold text-primary-ink underline">Change</button>
                            </div>
                            <div x-show="selectedStudentId === ''" class="relative">
                                <input id="dean-student-picker-search" type="search" x-model="studentQuery" x-on:focus="studentPickerOpen = true" x-on:input="studentPickerOpen = true" placeholder="Search student name, ID, or cohort..." autocomplete="off" class="w-full rounded-xl border border-line-strong bg-surface px-3.5 py-2.5 text-sm text-ink placeholder:text-ink-muted" />
                                <div x-cloak x-show="studentPickerOpen" x-transition.opacity.duration.150ms class="absolute left-0 right-0 z-20 mt-1.5 overflow-hidden rounded-xl border border-line-strong bg-surface shadow-lg">
                                    <div class="border-b border-line bg-surface-2 px-3.5 py-2 text-[11px] font-semibold text-ink-muted" x-text="studentQuery.trim() ? matchingTargets.length + ' matching students' : 'Showing ' + visibleTargets.length + ' of ' + allTargets.length + ' students'"></div>
                                    <div class="max-h-56 divide-y divide-line overflow-y-auto">
                                        <template x-for="target in visibleTargets" :key="target.id">
                                            <button type="button" x-on:click="pickStudent(target, null, false)" class="flex min-h-[44px] w-full items-center justify-between gap-2 px-3.5 py-2 text-left text-sm hover:bg-primary-tint/50">
                                                <span class="min-w-0 truncate">
                                                    <span class="font-semibold text-ink" x-text="target.name"></span>
                                                    <span class="block truncate text-[11px] text-ink-muted" x-text="target.cohortName"></span>
                                                </span>
                                                <span class="shrink-0 text-xs tabular-nums text-ink-muted" x-text="target.studentId"></span>
                                            </button>
                                        </template>
                                        <div x-show="visibleTargets.length === 0" class="px-3.5 py-4 text-center text-xs text-ink-muted">No matching students.</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-1.5">
                            <label for="dean_faculty_id" class="block text-sm font-bold text-ink">Assigned Faculty <span class="text-danger-ink">*</span></label>
                            <template x-if="selectedStudentId !== '' && availableFaculty.length === 0">
                                <p class="rounded-xl border border-warning-strong/35 bg-warning-tint/40 px-3.5 py-2 text-xs font-semibold text-warning-ink">No faculty adviser assigned to this student’s cohort yet.</p>
                            </template>
                            <select id="dean_faculty_id" name="faculty_id" x-model="selectedFacultyId" x-bind:disabled="selectedStudentId === '' || availableFaculty.length === 0" required class="ui-field-control w-full">
                                <option value="">Choose faculty adviser...</option>
                                <template x-for="member in availableFaculty" :key="member.id">
                                    <option :value="member.id" x-text="member.name"></option>
                                </template>
                            </select>
                        </div>

                        <div class="space-y-1.5">
                            <span class="block text-sm font-bold text-ink">Kind of Support <span class="text-danger-ink">*</span></span>
                            <div class="flex flex-wrap gap-1.5" role="radiogroup" aria-label="Kind of support">
                                @foreach ($interventionTypes as $value => $label)
                                    <button type="button" role="radio" :aria-checked="(selectedType === @js($value)).toString()" x-on:click="selectedType = @js($value)" :class="selectedType === @js($value) ? 'border-primary-strong bg-primary-tint text-primary-ink' : 'border-line bg-surface text-ink-muted hover:text-ink'" class="inline-flex min-h-[44px] items-center rounded-xl border px-3 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none">{{ $label }}</button>
                                @endforeach
                            </div>
                            <p class="text-xs text-ink-muted" x-text="typeHints[selectedType] || ''"></p>
                        </div>

                        <div class="space-y-1.5">
                            <label for="dean_domain_id" class="block text-sm font-bold text-ink">PhLE Subject <span class="text-danger-ink">*</span></label>
                            <select id="dean_domain_id" name="domain_id" x-model="selectedDomain" x-on:change="const c = document.getElementById('dean_competency_id'); if (c) c.value = '';" required class="ui-field-control w-full">
                                <option value="">Choose a PhLE subject...</option>
                                @foreach ($formOptions as $domain)
                                    <option value="{{ $domain->domain_id }}">Domain {{ $domain->domain_number }} — {{ $domain->domain_name }}</option>
                                @endforeach
                            </select>
                            <div x-show="selectedDomain !== ''" x-cloak>
                                <button type="button" x-on:click="showTopicPicker = !showTopicPicker" class="inline-flex min-h-[44px] items-center text-xs font-bold text-primary-ink underline" x-text="showTopicPicker ? 'Hide specific topic' : '+ Narrow down to a specific topic (optional)'"></button>
                                <div x-show="showTopicPicker" x-cloak class="mt-1.5">
                                    <select id="dean_competency_id" name="competency_id" aria-label="Specific topic" class="ui-field-control w-full">
                                        <option value="">Entire subject</option>
                                        @foreach ($formOptions as $domain)
                                            <optgroup label="Domain {{ $domain->domain_number }} — {{ $domain->domain_name }}" x-bind:disabled="selectedDomain !== @js((string) $domain->domain_id)">
                                                @foreach ($domain->competencies as $competency)
                                                    <option value="{{ $competency->competency_id }}">{{ $competency->competency_code }} — {{ $competency->title }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-1 flex-col space-y-2">
                            <div class="flex items-baseline justify-between gap-2">
                                <label for="dean_custom_message" class="text-sm font-bold text-ink">Note <span class="font-normal text-ink-muted">(optional)</span></label>
                                <span class="text-xs tabular-nums text-ink-muted"><span x-text="messageText.length"></span>/1000</span>
                            </div>
                            <div class="flex flex-wrap gap-1.5">
                                <button type="button" x-on:click="applyTemplate('Please complete your diagnostic exam this week so your adviser can map your PhLE readiness.', 'reminder')" class="inline-flex min-h-[44px] items-center rounded-xl border border-line bg-surface-2 px-2.5 text-xs font-semibold text-ink hover:bg-primary-tint hover:text-primary-ink">+ Finish diagnostic</button>
                                <button type="button" x-on:click="applyTemplate('Please coordinate with your assigned faculty adviser to review your lowest-scoring topics in this subject.', 'study_plan')" class="inline-flex min-h-[44px] items-center rounded-xl border border-line bg-surface-2 px-2.5 text-xs font-semibold text-ink hover:bg-primary-tint hover:text-primary-ink">+ Review subject</button>
                                <button type="button" x-on:click="applyTemplate('Please schedule a brief check-in with your faculty adviser this week to go over your progress.', 'meeting')" class="inline-flex min-h-[44px] items-center rounded-xl border border-line bg-surface-2 px-2.5 text-xs font-semibold text-ink hover:bg-primary-tint hover:text-primary-ink">+ Schedule check-in</button>
                            </div>
                            <textarea id="dean_custom_message" name="custom_message" rows="3" maxlength="1000" x-model="messageText" placeholder="Write a short note or tap a starter above..." class="ui-field-control min-h-[96px] w-full flex-1 resize-none">{{ old('custom_message') }}</textarea>
                        </div>

                        <button type="submit" x-bind:disabled="!canSubmit" class="ui-button ui-button-primary flex w-full items-center justify-center">
                            <span x-text="selectedStudentFirstName ? 'Assign Support for ' + selectedStudentFirstName : 'Assign Support'">Assign Support</span>
                        </button>
                    </form>
                </x-ui.card>
            </div>
        </section>
    </div>
</x-app-layout>
