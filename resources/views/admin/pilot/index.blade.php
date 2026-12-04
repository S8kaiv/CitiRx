@php
    use App\Models\PilotControl;
    use App\Models\Question;

    $phaseMeta = [
        PilotControl::PHASE_SETUP => [
            'step' => 1,
            'short' => 'Setup',
            'label' => 'Setup',
            'summary' => 'Official assessments are closed. Validate Form A & Form B and schedule cohort Form B windows before starting.',
            'badge' => 'neutral',
            'next' => PilotControl::PHASE_DIAGNOSTIC_OPEN,
        ],
        PilotControl::PHASE_DIAGNOSTIC_OPEN => [
            'step' => 2,
            'short' => 'Diagnostic',
            'label' => 'Diagnostic Open',
            'summary' => 'Eligible students can take Form A (Pre-test). Form publishing and cohort post-test windows are now locked.',
            'badge' => 'info',
            'next' => PilotControl::PHASE_BETWEEN_ASSESSMENTS,
        ],
        PilotControl::PHASE_BETWEEN_ASSESSMENTS => [
            'step' => 3,
            'short' => 'Review period',
            'label' => 'Between Assessments',
            'summary' => 'New Form A starts are closed while students complete review sessions. In-progress attempts may still finish.',
            'badge' => 'warning',
            'next' => PilotControl::PHASE_POST_TEST_OPEN,
        ],
        PilotControl::PHASE_POST_TEST_OPEN => [
            'step' => 4,
            'short' => 'Post-test',
            'label' => 'Post Test Open',
            'summary' => 'Students in cohorts with an open Form B window can take the official Mock Board examination.',
            'badge' => 'success',
            'next' => PilotControl::PHASE_CLOSED,
        ],
        PilotControl::PHASE_CLOSED => [
            'step' => 5,
            'short' => 'Closed',
            'label' => 'Closed',
            'summary' => 'Official data collection is complete. New official attempts are closed; in-progress attempts may still finish.',
            'badge' => 'neutral',
            'next' => null,
        ],
    ];

    $currentMeta = $phaseMeta[$control->phase] ?? $phaseMeta[PilotControl::PHASE_SETUP];
    $nextPhase = $currentMeta['next'];
    $selectedPhase = old('phase', $nextPhase ?? $control->phase);
    $canEmergencyClose = $control->officialCollectionHasStarted()
        && $control->phase !== PilotControl::PHASE_CLOSED;
    $unsafeOverride = (bool) config('citirx.research.allow_unvalidated_forms');

    $formLabels = [
        Question::FORM_PRE_TEST_A => [
            'title' => 'Form A · Diagnostic',
            'subtitle' => 'Pre-test assessment',
        ],
        Question::FORM_POST_TEST_B => [
            'title' => 'Form B · Mock Board',
            'subtitle' => 'Post-test assessment',
        ],
    ];

    $formAReady = (bool) ($formAudits[Question::FORM_PRE_TEST_A]['content_gate_ready'] ?? false);
    $formBReady = (bool) ($formAudits[Question::FORM_POST_TEST_B]['content_gate_ready'] ?? false);

    $cohortRows = $cohorts->map(function ($cohort) use ($submissionReasons): array {
        $windowRaw = $cohort->postTestWindowStatus();
        $windowLabel = $windowRaw === 'closed' ? 'Unscheduled' : ucfirst($windowRaw);
        $reasons = $submissionReasons
            ->get($cohort->cohort_id, collect())
            ->map(fn ($row): array => [
                'label' => str($row->submission_reason)->replace('_', ' ')->title()->toString(),
                'total' => (int) $row->total,
            ])
            ->values()
            ->all();

        return [
            'id' => $cohort->cohort_id,
            'name' => $cohort->cohort_name,
            'academic_year' => (string) ($cohort->academic_year ?? ''),
            'url' => route('admin.cohorts.show', $cohort),
            'eligible' => (int) $cohort->eligible_students_count,
            'diag_done' => (int) $cohort->diagnostic_completed_count,
            'diag_inc' => (int) $cohort->diagnostic_incomplete_count,
            'post_done' => (int) $cohort->post_test_completed_count,
            'post_inc' => (int) $cohort->post_test_incomplete_count,
            'window_key' => $windowRaw,
            'window_label' => $windowLabel,
            'reasons' => $reasons,
            'needs_attention' => in_array($windowRaw, ['closed', 'ended'], true)
                || (int) $cohort->diagnostic_incomplete_count > 0
                || (int) $cohort->post_test_incomplete_count > 0,
        ];
    })->values()->all();

    $usableWindowCount = collect($cohortRows)
        ->filter(fn (array $row): bool => in_array($row['window_key'], ['open', 'scheduled'], true))
        ->count();
    $totalEligible = collect($cohortRows)->sum('eligible');
    $totalDiagDone = collect($cohortRows)->sum('diag_done');
    $totalDiagInc = collect($cohortRows)->sum('diag_inc');
    $totalPostDone = collect($cohortRows)->sum('post_done');
    $totalPostInc = collect($cohortRows)->sum('post_inc');

    $reasonTotals = $submissionReasons
        ->flatten(1)
        ->groupBy('submission_reason')
        ->map(fn ($rows): int => (int) $rows->sum('total'))
        ->sortDesc();
    $totalRecordedSubmissions = (int) $reasonTotals->sum();

    $preflightChecks = [
        [
            'label' => 'Form A content gate',
            'ready' => $formAReady,
            'detail' => $formAReady ? 'Ready' : 'Blocked',
            'href' => route('admin.research-forms.index'),
        ],
        [
            'label' => 'Form B content gate',
            'ready' => $formBReady,
            'detail' => $formBReady ? 'Ready' : 'Blocked',
            'href' => route('admin.research-forms.index'),
        ],
        [
            'label' => 'Cohort Form B schedule',
            'ready' => $usableWindowCount > 0,
            'detail' => $usableWindowCount > 0
                ? $usableWindowCount.' '.($usableWindowCount === 1 ? 'cohort ready' : 'cohorts ready')
                : 'No upcoming window',
            'href' => route('admin.cohorts.index'),
        ],
    ];
    $preflightBlockers = collect($preflightChecks)->where('ready', false)->count()
        + ($unsafeOverride ? 1 : 0);
@endphp

<x-app-layout surface="admin">
    <x-slot name="header">
        <x-admin.page-header title="Pilot Controls">
            <x-slot:actions>
                <a
                    href="{{ route('admin.cohorts.index') }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line-strong bg-surface px-4 text-sm font-bold text-ink transition-[transform,background-color,border-color] duration-150 ease-out hover:bg-surface-2 active:scale-[0.97] motion-reduce:transition-none focus:outline-none focus-visible:ring-4 focus-visible:ring-primary/25"
                >
                    Cohorts
                </a>

                <a
                    href="{{ route('admin.research-forms.index') }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line-strong bg-surface px-4 text-sm font-bold text-ink transition-[transform,background-color,border-color] duration-150 ease-out hover:bg-surface-2 active:scale-[0.97] motion-reduce:transition-none focus:outline-none focus-visible:ring-4 focus-visible:ring-primary/25"
                >
                    Research readiness
                </a>
            </x-slot:actions>
        </x-admin.page-header>
    </x-slot>

    <div class="admin-surface pt-6 pb-6 sm:pb-8">
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            <x-admin.flash />

            @if ($errors->any())
                <x-ui.alert variant="danger" role="alert">
                    <p class="font-bold">
                        The pilot phase was not changed.
                    </p>

                    <ul class="mt-2 list-disc space-y-1 pl-5 text-sm">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-ui.alert>
            @endif

            @if ($unsafeOverride)
                <div
                    role="alert"
                    class="rounded-2xl border-2 border-danger-strong bg-danger-tint p-4 text-sm text-danger-ink sm:p-5"
                >
                    <p class="font-bold">
                        Unsafe research override detected
                    </p>

                    <p class="mt-1">
                        <code>CITIRX_ALLOW_UNVALIDATED_RESEARCH_FORMS</code> must be set to
                        <code>false</code> before official data collection can begin.
                    </p>
                </div>
            @endif

            {{-- Tier 1: Study status timeline + phase control --}}
            <section class="grid gap-6 lg:grid-cols-12">
                <article class="flex flex-col justify-between rounded-3xl border border-line bg-surface p-5 sm:p-6 lg:col-span-7">
                    <div>
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <h2 class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                                    Current pilot phase
                                </h2>

                                <div class="mt-2 flex flex-wrap items-center gap-2.5">
                                    <p class="text-2xl font-black tracking-tight text-ink sm:text-3xl">
                                        {{ $currentMeta['label'] }}
                                    </p>

                                    <x-ui.badge :variant="$currentMeta['badge']">
                                        Step {{ $currentMeta['step'] }} of 5
                                    </x-ui.badge>
                                </div>
                            </div>

                            <span class="rounded-full border border-line bg-surface-2 px-3 py-1 text-xs font-bold tabular-nums text-ink-muted">
                                Lock version {{ $control->lock_version }}
                            </span>
                        </div>

                        <p class="mt-3 text-sm leading-relaxed text-ink-muted">
                            {{ $currentMeta['summary'] }}
                        </p>

                        {{-- 5-step study timeline --}}
                        <ol
                            aria-label="Study phase sequence"
                            class="mt-5 grid grid-cols-2 gap-2 sm:grid-cols-5"
                        >
                            @foreach (PilotControl::PHASES as $phaseKey)
                                @php
                                    $item = $phaseMeta[$phaseKey];
                                    $isCurrent = $phaseKey === $control->phase;
                                    $isDone = $item['step'] < $currentMeta['step'];
                                @endphp

                                <li
                                    class="rounded-xl border px-3 py-2.5 text-left transition-colors duration-150 {{ $isCurrent ? 'border-primary/40 bg-primary-tint text-primary-ink' : ($isDone ? 'border-success-strong/30 bg-success-tint/60 text-success-ink' : 'border-line bg-surface-2/60 text-ink-muted') }}"
                                    @if ($isCurrent) aria-current="step" @endif
                                >
                                    <div class="flex items-center justify-between gap-1 text-[11px] font-extrabold uppercase tracking-wider">
                                        <span class="tabular-nums">{{ $item['step'] }}</span>
                                        @if ($isDone)
                                            <span aria-label="Completed">Done</span>
                                        @elseif ($isCurrent)
                                            <span>Now</span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-xs font-bold leading-snug">
                                        {{ $item['short'] }}
                                    </p>
                                </li>
                            @endforeach
                        </ol>

                        {{-- Pre-flight readiness strip --}}
                        <div class="mt-5 rounded-2xl border border-line bg-surface-2/50 p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                                    Pre-flight readiness
                                </p>

                                @if ($preflightBlockers === 0)
                                    <x-ui.badge variant="success">
                                        All gates ready
                                    </x-ui.badge>
                                @else
                                    <x-ui.badge variant="danger">
                                        {{ $preflightBlockers }} {{ $preflightBlockers === 1 ? 'blocker' : 'blockers' }}
                                    </x-ui.badge>
                                @endif
                            </div>

                            <div class="mt-3 grid gap-2 sm:grid-cols-3">
                                @foreach ($preflightChecks as $check)
                                    <a
                                        href="{{ $check['href'] }}"
                                        class="group flex items-center justify-between gap-2 rounded-xl border border-line bg-surface px-3 py-2.5 text-xs transition-[transform,border-color,background-color] duration-150 ease-out hover:border-line-strong hover:bg-surface-2 active:scale-[0.98] motion-reduce:transition-none"
                                    >
                                        <span class="font-bold text-ink">
                                            {{ $check['label'] }}
                                        </span>

                                        <span class="shrink-0 font-extrabold {{ $check['ready'] ? 'text-success-ink' : 'text-danger-ink' }}">
                                            {{ $check['detail'] }}
                                        </span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <dl class="mt-5 grid gap-3 border-t border-line pt-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wider text-ink-muted">
                                Official collection
                            </dt>
                            <dd class="mt-1 font-bold text-ink">
                                @if ($control->official_collection_started_at)
                                    Started {{ $control->official_collection_started_at->format('M j, Y g:i A') }}
                                @else
                                    Not started yet
                                @endif
                            </dd>
                        </div>

                        <div>
                            <dt class="text-xs font-bold uppercase tracking-wider text-ink-muted">
                                Started by
                            </dt>
                            <dd class="mt-1 font-bold text-ink">
                                @if ($control->starter)
                                    {{ $control->starter->first_name }} {{ $control->starter->last_name }}
                                @else
                                    —
                                @endif
                            </dd>
                        </div>
                    </dl>
                </article>

                {{-- Phase transition control card --}}
                <article
                    x-data="{
                        phase: @js($selectedPhase),
                        reason: @js((string) old('reason', '')),
                        emergency: @js((bool) old('emergency_override', false)),
                        toggleEmergency(checked) {
                            this.emergency = checked;
                            if (checked) {
                                this.phase = @js(PilotControl::PHASE_CLOSED);
                            }
                        }
                    }"
                    class="overflow-hidden rounded-3xl border border-warning-strong/40 bg-surface lg:col-span-5"
                >
                    <div class="border-b border-warning-strong/25 bg-warning-tint px-5 py-4 text-warning-ink sm:px-6">
                        <h2 class="text-base font-black text-warning-ink">
                            Change study-wide pilot phase
                        </h2>

                        <p class="mt-1 text-xs leading-relaxed text-warning-ink/90">
                            @if ($control->officialCollectionHasStarted())
                                Research-form publishing and cohort Form B windows are locked during official collection.
                            @else
                                Follow the 5-step sequence. Starting Diagnostic Open permanently locks form versions and cohort schedules.
                            @endif
                        </p>
                    </div>

                    <div class="p-5 sm:p-6">
                        @if ($control->phase === PilotControl::PHASE_CLOSED)
                            <div class="rounded-2xl border border-line bg-surface-2/60 p-4 text-sm text-ink-muted">
                                <p class="font-bold text-ink">
                                    Official collection is closed.
                                </p>
                                <p class="mt-1 leading-relaxed">
                                    No further study-wide transitions are allowed once the pilot is closed. In-progress student attempts may still be resumed and submitted.
                                </p>
                            </div>
                        @else
                            <form
                                method="POST"
                                action="{{ route('admin.pilot.update') }}"
                                class="space-y-4"
                            >
                                @csrf
                                @method('PATCH')

                                <input
                                    type="hidden"
                                    name="lock_version"
                                    value="{{ $control->lock_version }}"
                                >

                                <label class="block">
                                    <span class="text-sm font-bold text-ink">
                                        Next phase
                                    </span>

                                    <select
                                        name="phase"
                                        required
                                        x-model="phase"
                                        class="ui-field-control mt-1.5"
                                    >
                                        @foreach (PilotControl::PHASES as $phaseOption)
                                            @php
                                                $optionMeta = $phaseMeta[$phaseOption];
                                                $isRecommended = $phaseOption === $nextPhase;
                                                $isCurrentOption = $phaseOption === $control->phase;
                                            @endphp

                                            <option
                                                value="{{ $phaseOption }}"
                                                @selected($selectedPhase === $phaseOption)
                                            >
                                                {{ $optionMeta['step'] }}. {{ $optionMeta['label'] }}@if ($isRecommended) (Next step)@elseif ($isCurrentOption) (Current)@endif
                                            </option>
                                        @endforeach
                                    </select>
                                </label>

                                <label class="block">
                                    <span class="text-sm font-bold text-ink">
                                        Current password
                                    </span>

                                    <input
                                        type="password"
                                        name="current_password"
                                        required
                                        autocomplete="current-password"
                                        placeholder="Re-enter your admin password"
                                        class="ui-field-control mt-1.5"
                                    >
                                </label>

                                <label class="block">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-sm font-bold text-ink">
                                            Audit reason
                                        </span>
                                        <span
                                            class="text-xs font-bold tabular-nums"
                                            :class="reason.trim().length >= 10 ? 'text-success-ink' : 'text-ink-muted'"
                                            x-text="reason.trim().length >= 10 ? (reason.trim().length + ' / 500') : (reason.trim().length + ' / 10 min')"
                                        ></span>
                                    </div>

                                    <textarea
                                        name="reason"
                                        required
                                        minlength="10"
                                        maxlength="500"
                                        rows="3"
                                        x-model="reason"
                                        placeholder="Explain why the study is moving to this phase (at least 10 characters)…"
                                        class="ui-field-control mt-1.5"
                                    >{{ old('reason') }}</textarea>
                                </label>

                                @if ($canEmergencyClose)
                                    <details
                                        class="rounded-2xl border border-danger-strong/30 bg-danger-tint/40 p-3.5 text-sm"
                                        @if (old('emergency_override')) open @endif
                                    >
                                        <summary class="cursor-pointer font-bold text-danger-ink">
                                            Emergency shutdown option
                                        </summary>

                                        <label class="mt-3 flex items-start gap-3">
                                            <input
                                                type="checkbox"
                                                name="emergency_override"
                                                value="1"
                                                :checked="emergency"
                                                @change="toggleEmergency($event.target.checked)"
                                                class="mt-1 h-4 w-4 rounded border-line-strong text-danger-strong focus:ring-danger-strong"
                                            >

                                            <span class="text-xs leading-relaxed text-danger-ink">
                                                <strong>Emergency transition to Closed.</strong> Use only if the normal sequence cannot safely represent an immediate shutdown. Recorded separately in the audit log.
                                            </span>
                                        </label>
                                    </details>
                                @endif

                                <button
                                    type="submit"
                                    class="btn-press inline-flex w-full min-h-11 items-center justify-center rounded-xl bg-primary px-5 py-3 text-sm font-black text-white transition-[transform,background-color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none focus:outline-none focus-visible:ring-4 focus-visible:ring-primary/25"
                                >
                                    <span x-text="emergency ? 'Emergency Close Pilot' : 'Update Pilot Phase'">
                                        Update Pilot Phase
                                    </span>
                                </button>
                            </form>
                        @endif
                    </div>
                </article>
            </section>

            {{-- Tier 2: Assessment form readiness + Submission reasons --}}
            <section class="grid gap-6 lg:grid-cols-12">
                <div class="grid gap-4 sm:grid-cols-2 lg:col-span-7">
                    @foreach ($formAudits as $form => $audit)
                        @php
                            $meta = $formLabels[$form] ?? ['title' => str($form)->replace('_', ' ')->title()->toString(), 'subtitle' => 'Research form'];
                            $required = max(1, (int) $audit['required_questions']);
                            $validatedPct = min(100, (int) round(((int) $audit['fully_validated'] / $required) * 100));
                        @endphp

                        <article class="flex flex-col justify-between rounded-3xl border border-line bg-surface p-5">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <p class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                                            {{ $meta['subtitle'] }}
                                        </p>
                                        <h2 class="mt-1 text-base font-black text-ink">
                                            {{ $meta['title'] }}
                                        </h2>
                                    </div>

                                    <x-ui.badge :variant="$audit['content_gate_ready'] ? 'success' : 'danger'">
                                        {{ $audit['content_gate_ready'] ? 'Ready' : 'Blocked' }}
                                    </x-ui.badge>
                                </div>

                                <p class="mt-2 inline-flex rounded-lg border border-line bg-surface-2 px-2.5 py-1 font-mono text-xs font-bold text-ink-muted">
                                    {{ $audit['expected_version'] }}
                                </p>

                                {{-- Validation progress bar --}}
                                <div class="mt-4">
                                    <div class="flex items-center justify-between text-xs font-bold">
                                        <span class="text-ink-muted">Validated items</span>
                                        <span class="tabular-nums text-ink">
                                            {{ $audit['fully_validated'] }}/{{ $audit['required_questions'] }} ({{ $validatedPct }}%)
                                        </span>
                                    </div>
                                    <div class="mt-1.5 h-2 overflow-hidden rounded-full bg-surface-2">
                                        <div
                                            class="h-full rounded-full {{ $audit['content_gate_ready'] ? 'bg-success-strong' : 'bg-primary' }}"
                                            style="width: {{ $validatedPct }}%"
                                        ></div>
                                    </div>
                                </div>

                                <dl class="mt-4 grid grid-cols-3 gap-2 rounded-2xl border border-line bg-surface-2/50 p-3 text-xs">
                                    <div>
                                        <dt class="text-ink-muted">Active</dt>
                                        <dd class="mt-0.5 text-sm font-extrabold tabular-nums text-ink">
                                            {{ $audit['active_questions'] }}/{{ $audit['required_questions'] }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-ink-muted">Validated</dt>
                                        <dd class="mt-0.5 text-sm font-extrabold tabular-nums text-ink">
                                            {{ $audit['fully_validated'] }}
                                        </dd>
                                    </div>

                                    <div>
                                        <dt class="text-ink-muted">Mocks</dt>
                                        <dd class="mt-0.5 text-sm font-extrabold tabular-nums {{ (int) $audit['placeholders'] > 0 ? 'text-danger-ink' : 'text-ink' }}">
                                            {{ $audit['placeholders'] }}
                                        </dd>
                                    </div>
                                </dl>
                            </div>

                            @if ($audit['errors'] !== [])
                                <details class="mt-4 rounded-xl border border-danger-strong/25 bg-danger-tint p-3 text-xs text-danger-ink">
                                    <summary class="cursor-pointer font-extrabold">
                                        Readiness issues ({{ count($audit['errors']) }})
                                    </summary>

                                    <ul class="mt-2 list-disc space-y-1 pl-4">
                                        @foreach ($audit['errors'] as $error)
                                            <li>{{ $error }}</li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif
                        </article>
                    @endforeach
                </div>

                {{-- Submission reasons --}}
                <article class="flex flex-col justify-between rounded-3xl border border-line bg-surface p-5 lg:col-span-5">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h2 class="text-base font-black text-ink">
                                    Submission reasons
                                </h2>
                                <p class="mt-1 text-xs leading-relaxed text-ink-muted">
                                    How completed official attempts ended. Missing response rows remain flagged as data-integrity issues.
                                </p>
                            </div>

                            <span class="shrink-0 rounded-full border border-line bg-surface-2 px-2.5 py-1 text-xs font-extrabold tabular-nums text-ink">
                                {{ number_format($totalRecordedSubmissions) }} total
                            </span>
                        </div>

                        @if ($reasonTotals->isNotEmpty())
                            <div class="mt-4 space-y-2.5">
                                @foreach ($reasonTotals as $reason => $total)
                                    @php
                                        $share = $totalRecordedSubmissions > 0
                                            ? (int) round(($total / $totalRecordedSubmissions) * 100)
                                            : 0;
                                    @endphp

                                    <div class="rounded-2xl border border-line bg-surface-2/50 px-3.5 py-2.5">
                                        <div class="flex items-center justify-between gap-2 text-xs">
                                            <span class="font-bold text-ink">
                                                {{ str($reason)->replace('_', ' ')->title() }}
                                            </span>
                                            <span class="font-extrabold tabular-nums text-ink">
                                                {{ number_format($total) }}
                                                <span class="font-semibold text-ink-muted">({{ $share }}%)</span>
                                            </span>
                                        </div>

                                        <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-surface">
                                            <div
                                                class="h-full rounded-full bg-primary"
                                                style="width: {{ $share }}%"
                                            ></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <div class="mt-4 rounded-2xl border border-dashed border-line-strong bg-surface-2/40 p-5 text-center text-sm text-ink-muted">
                                No completed submissions have a recorded reason yet.
                            </div>
                        @endif
                    </div>
                </article>
            </section>

            {{-- Tier 3: Cohort readiness (scales to 100+ cohorts, zero mobile horizontal scroll) --}}
            <section
                x-data="{
                    rows: @js($cohortRows),
                    search: '',
                    windowFilter: 'all',
                    needsAttentionOnly: false,
                    page: 1,
                    perPage: 10,
                    get filtered() {
                        const q = this.search.trim().toLowerCase();
                        return this.rows.filter((row) => {
                            if (this.windowFilter !== 'all' && row.window_key !== this.windowFilter) {
                                return false;
                            }
                            if (this.needsAttentionOnly && !row.needs_attention) {
                                return false;
                            }
                            if (q === '') {
                                return true;
                            }
                            return row.name.toLowerCase().includes(q)
                                || row.academic_year.toLowerCase().includes(q);
                        });
                    },
                    get totalPages() {
                        return Math.max(1, Math.ceil(this.filtered.length / this.perPage));
                    },
                    get paginated() {
                        const safePage = Math.min(this.page, this.totalPages);
                        const start = (safePage - 1) * this.perPage;
                        return this.filtered.slice(start, start + this.perPage);
                    },
                    get rangeStart() {
                        if (this.filtered.length === 0) return 0;
                        return ((Math.min(this.page, this.totalPages) - 1) * this.perPage) + 1;
                    },
                    get rangeEnd() {
                        return Math.min(this.filtered.length, Math.min(this.page, this.totalPages) * this.perPage);
                    },
                    resetFilters() {
                        this.search = '';
                        this.windowFilter = 'all';
                        this.needsAttentionOnly = false;
                        this.page = 1;
                    }
                }"
                x-effect="search; windowFilter; needsAttentionOnly; page = 1"
                class="overflow-hidden rounded-3xl border border-line bg-surface"
            >
                <div class="border-b border-line px-5 py-5 sm:px-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div>
                            <h2 class="text-lg font-black text-ink">
                                Cohort readiness
                            </h2>
                            <p class="mt-1 text-sm text-ink-muted">
                                Form A follows the study-wide phase. Each cohort has its own schedule for Form B.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <a
                                href="{{ route('admin.users.index', ['role' => 'student', 'no_cohort' => 1]) }}"
                                class="inline-flex min-h-9 items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-bold transition-[transform,background-color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none {{ $studentsWithoutCohorts > 0 ? 'border-warning-strong/40 bg-warning-tint text-warning-ink hover:opacity-90' : 'border-line bg-surface-2 text-ink-muted hover:text-ink' }}"
                            >
                                <span>No cohort:</span>
                                <span class="font-extrabold tabular-nums">{{ number_format($studentsWithoutCohorts) }}</span>
                            </a>

                            <a
                                href="{{ route('admin.users.index', ['role' => 'student', 'verification' => 'unverified']) }}"
                                class="inline-flex min-h-9 items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-bold transition-[transform,background-color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none {{ $unverifiedStudents > 0 ? 'border-warning-strong/40 bg-warning-tint text-warning-ink hover:opacity-90' : 'border-line bg-surface-2 text-ink-muted hover:text-ink' }}"
                            >
                                <span>Unverified students:</span>
                                <span class="font-extrabold tabular-nums">{{ number_format($unverifiedStudents) }}</span>
                            </a>
                        </div>
                    </div>

                    {{-- Study-wide cohort aggregates --}}
                    <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div class="rounded-2xl border border-line bg-surface-2/50 px-3.5 py-2.5">
                            <dt class="text-[11px] font-extrabold uppercase tracking-wider text-ink-muted">Active cohorts</dt>
                            <dd class="mt-0.5 text-lg font-black tabular-nums text-ink">{{ number_format(count($cohortRows)) }}</dd>
                        </div>
                        <div class="rounded-2xl border border-line bg-surface-2/50 px-3.5 py-2.5">
                            <dt class="text-[11px] font-extrabold uppercase tracking-wider text-ink-muted">Eligible students</dt>
                            <dd class="mt-0.5 text-lg font-black tabular-nums text-ink">{{ number_format($totalEligible) }}</dd>
                        </div>
                        <div class="rounded-2xl border border-line bg-surface-2/50 px-3.5 py-2.5">
                            <dt class="text-[11px] font-extrabold uppercase tracking-wider text-ink-muted">Diagnostic done</dt>
                            <dd class="mt-0.5 text-lg font-black tabular-nums text-ink">
                                {{ number_format($totalDiagDone) }}
                                @if ($totalDiagInc > 0)
                                    <span class="text-xs font-bold text-warning-ink">({{ number_format($totalDiagInc) }} active)</span>
                                @endif
                            </dd>
                        </div>
                        <div class="rounded-2xl border border-line bg-surface-2/50 px-3.5 py-2.5">
                            <dt class="text-[11px] font-extrabold uppercase tracking-wider text-ink-muted">Post-test done</dt>
                            <dd class="mt-0.5 text-lg font-black tabular-nums text-ink">
                                {{ number_format($totalPostDone) }}
                                @if ($totalPostInc > 0)
                                    <span class="text-xs font-bold text-warning-ink">({{ number_format($totalPostInc) }} active)</span>
                                @endif
                            </dd>
                        </div>
                    </dl>

                    {{-- Search & Filter bar --}}
                    @if (count($cohortRows) > 0)
                        <div class="mt-4 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                            <input
                                type="search"
                                x-model.debounce.150ms="search"
                                aria-label="Search cohorts"
                                placeholder="Search cohort or academic year…"
                                class="ui-field-control sm:w-72"
                            >

                            <select
                                x-model="windowFilter"
                                aria-label="Filter by Form B window"
                                class="ui-field-control sm:w-auto sm:min-w-48"
                            >
                                <option value="all">All Form B windows</option>
                                <option value="open">Open</option>
                                <option value="scheduled">Scheduled</option>
                                <option value="closed">Unscheduled</option>
                                <option value="ended">Ended</option>
                            </select>

                            <label class="inline-flex min-h-11 cursor-pointer items-center gap-2.5 rounded-xl border border-line-strong bg-surface px-3.5 text-sm font-bold text-ink select-none hover:bg-surface-2">
                                <input
                                    type="checkbox"
                                    x-model="needsAttentionOnly"
                                    class="h-4 w-4 rounded border-line-strong text-primary focus:ring-primary"
                                >
                                <span>Needs attention only</span>
                            </label>

                            <button
                                type="button"
                                x-show="search !== '' || windowFilter !== 'all' || needsAttentionOnly"
                                x-cloak
                                @click="resetFilters()"
                                class="inline-flex min-h-11 items-center justify-center rounded-xl px-3 text-sm font-bold text-primary-ink hover:bg-surface-2"
                            >
                                Clear filters
                            </button>
                        </div>
                    @endif
                </div>

                @if (count($cohortRows) === 0)
                    <div class="px-6 py-10 text-center text-sm text-ink-muted">
                        <p class="font-bold text-ink">No active cohorts exist.</p>
                        <p class="mt-1">Create an active cohort and schedule its Form B window before opening the pilot.</p>
                        <a
                            href="{{ route('admin.cohorts.index') }}"
                            class="mt-4 inline-flex min-h-11 items-center justify-center rounded-xl bg-primary px-4 text-sm font-bold text-white"
                        >
                            Go to Cohorts
                        </a>
                    </div>
                @else
                    {{-- Desktop table --}}
                    <div class="hidden md:block">
                        <table class="w-full divide-y divide-line text-sm">
                            <thead class="bg-surface-2 text-left text-xs uppercase tracking-wider text-ink-muted">
                                <tr>
                                    <th class="px-5 py-3.5 font-extrabold">Cohort</th>
                                    <th class="px-4 py-3.5 text-right font-extrabold">Eligible</th>
                                    <th class="px-4 py-3.5 font-extrabold">Diagnostic (Form A)</th>
                                    <th class="px-4 py-3.5 font-extrabold">Post-test (Form B)</th>
                                    <th class="px-4 py-3.5 font-extrabold">Submissions</th>
                                    <th class="px-5 py-3.5 font-extrabold">Form B window</th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-line">
                                <template x-for="row in paginated" :key="row.id">
                                    <tr class="hover:bg-surface-2/60">
                                        <td class="px-5 py-3.5">
                                            <a
                                                :href="row.url"
                                                class="font-bold text-primary-ink underline decoration-primary/40 underline-offset-4 hover:decoration-primary"
                                                x-text="row.name"
                                            ></a>
                                            <p
                                                x-show="row.academic_year"
                                                class="text-xs text-ink-muted"
                                                x-text="row.academic_year"
                                            ></p>
                                        </td>

                                        <td class="px-4 py-3.5 text-right font-extrabold tabular-nums text-ink" x-text="row.eligible"></td>

                                        <td class="px-4 py-3.5 tabular-nums">
                                            <span class="font-bold text-ink" x-text="row.diag_done + ' done'"></span>
                                            <span
                                                x-show="row.diag_inc > 0"
                                                class="ml-1.5 inline-flex rounded-full bg-warning-tint px-2 py-0.5 text-[11px] font-bold text-warning-ink"
                                                x-text="row.diag_inc + ' in progress'"
                                            ></span>
                                        </td>

                                        <td class="px-4 py-3.5 tabular-nums">
                                            <span class="font-bold text-ink" x-text="row.post_done + ' done'"></span>
                                            <span
                                                x-show="row.post_inc > 0"
                                                class="ml-1.5 inline-flex rounded-full bg-warning-tint px-2 py-0.5 text-[11px] font-bold text-warning-ink"
                                                x-text="row.post_inc + ' in progress'"
                                            ></span>
                                        </td>

                                        <td class="px-4 py-3.5 text-xs">
                                            <template x-if="row.reasons.length === 0">
                                                <span class="text-ink-muted">None</span>
                                            </template>
                                            <div x-show="row.reasons.length > 0" class="space-y-0.5">
                                                <template x-for="reason in row.reasons" :key="reason.label">
                                                    <div>
                                                        <span class="text-ink-muted" x-text="reason.label + ':'"></span>
                                                        <span class="font-bold tabular-nums text-ink" x-text="reason.total"></span>
                                                    </div>
                                                </template>
                                            </div>
                                        </td>

                                        <td class="px-5 py-3.5">
                                            <span
                                                class="inline-flex rounded-full px-2.5 py-1 text-xs font-bold"
                                                :class="{
                                                    'bg-success-tint text-success-ink': row.window_key === 'open',
                                                    'bg-primary-tint text-primary-ink': row.window_key === 'scheduled',
                                                    'bg-warning-tint text-warning-ink': row.window_key === 'closed',
                                                    'bg-surface-2 text-ink-muted': row.window_key === 'ended'
                                                }"
                                                x-text="row.window_label"
                                            ></span>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    {{-- Mobile stacked cards (zero horizontal scrolling) --}}
                    <div class="divide-y divide-line md:hidden">
                        <template x-for="row in paginated" :key="row.id">
                            <article class="space-y-3 p-4">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <a
                                            :href="row.url"
                                            class="block font-bold text-primary-ink underline decoration-primary/40 underline-offset-4"
                                            x-text="row.name"
                                        ></a>
                                        <p
                                            x-show="row.academic_year"
                                            class="mt-0.5 text-xs text-ink-muted"
                                            x-text="row.academic_year"
                                        ></p>
                                    </div>

                                    <span
                                        class="shrink-0 rounded-full px-2.5 py-1 text-xs font-bold"
                                        :class="{
                                            'bg-success-tint text-success-ink': row.window_key === 'open',
                                            'bg-primary-tint text-primary-ink': row.window_key === 'scheduled',
                                            'bg-warning-tint text-warning-ink': row.window_key === 'closed',
                                            'bg-surface-2 text-ink-muted': row.window_key === 'ended'
                                        }"
                                        x-text="row.window_label"
                                    ></span>
                                </div>

                                <dl class="grid grid-cols-3 gap-2 rounded-2xl border border-line bg-surface-2/50 p-3 text-xs tabular-nums">
                                    <div>
                                        <dt class="text-ink-muted">Eligible</dt>
                                        <dd class="mt-0.5 text-sm font-extrabold text-ink" x-text="row.eligible"></dd>
                                    </div>
                                    <div>
                                        <dt class="text-ink-muted">Diagnostic</dt>
                                        <dd class="mt-0.5 font-bold text-ink" x-text="row.diag_done + ' done'"></dd>
                                        <dd x-show="row.diag_inc > 0" class="text-[11px] font-bold text-warning-ink" x-text="row.diag_inc + ' active'"></dd>
                                    </div>
                                    <div>
                                        <dt class="text-ink-muted">Post-test</dt>
                                        <dd class="mt-0.5 font-bold text-ink" x-text="row.post_done + ' done'"></dd>
                                        <dd x-show="row.post_inc > 0" class="text-[11px] font-bold text-warning-ink" x-text="row.post_inc + ' active'"></dd>
                                    </div>
                                </dl>

                                <div x-show="row.reasons.length > 0" class="flex flex-wrap gap-1.5 text-xs">
                                    <template x-for="reason in row.reasons" :key="reason.label">
                                        <span class="rounded-lg border border-line bg-surface-2 px-2 py-0.5 text-ink-muted">
                                            <span x-text="reason.label + ':'"></span>
                                            <strong class="tabular-nums text-ink" x-text="reason.total"></strong>
                                        </span>
                                    </template>
                                </div>
                            </article>
                        </template>
                    </div>

                    {{-- Empty filter state --}}
                    <div
                        x-show="filtered.length === 0"
                        x-cloak
                        class="px-6 py-10 text-center text-sm text-ink-muted"
                    >
                        <p class="font-bold text-ink">No cohorts match your filters.</p>
                        <button
                            type="button"
                            @click="resetFilters()"
                            class="mt-3 inline-flex min-h-11 items-center justify-center rounded-xl border border-line-strong bg-surface px-4 text-sm font-bold text-ink hover:bg-surface-2"
                        >
                            Reset filters
                        </button>
                    </div>

                    {{-- Pagination footer --}}
                    <div
                        x-show="filtered.length > 0"
                        class="flex flex-wrap items-center justify-between gap-3 border-t border-line bg-surface-2/40 px-5 py-3.5 text-xs sm:px-6"
                    >
                        <p class="font-semibold tabular-nums text-ink-muted">
                            Showing <span class="font-extrabold text-ink" x-text="rangeStart"></span>–<span class="font-extrabold text-ink" x-text="rangeEnd"></span>
                            of <span class="font-extrabold text-ink" x-text="filtered.length"></span> cohorts
                        </p>

                        <div x-show="totalPages > 1" class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="page = Math.max(1, page - 1)"
                                :disabled="page <= 1"
                                class="inline-flex min-h-10 items-center justify-center rounded-xl border border-line-strong bg-surface px-3.5 text-xs font-bold text-ink transition-[transform,background-color] duration-150 ease-out hover:bg-surface-2 active:scale-[0.97] disabled:cursor-not-allowed disabled:opacity-50 motion-reduce:transition-none"
                            >
                                Previous
                            </button>

                            <span class="px-2 font-bold tabular-nums text-ink-muted" x-text="'Page ' + page + ' of ' + totalPages"></span>

                            <button
                                type="button"
                                @click="page = Math.min(totalPages, page + 1)"
                                :disabled="page >= totalPages"
                                class="inline-flex min-h-10 items-center justify-center rounded-xl border border-line-strong bg-surface px-3.5 text-xs font-bold text-ink transition-[transform,background-color] duration-150 ease-out hover:bg-surface-2 active:scale-[0.97] disabled:cursor-not-allowed disabled:opacity-50 motion-reduce:transition-none"
                            >
                                Next
                            </button>
                        </div>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
