<x-app-layout surface="admin">
    <x-slot name="header">
        <x-admin.page-header title="Admin Dashboard">
            <x-slot:actions>
                <x-ui.button variant="secondary" :href="route('admin.system-health.index')">
                    System health
                </x-ui.button>

                <x-ui.button :href="route('admin.pilot.index')">
                    Pilot controls
                </x-ui.button>
            </x-slot:actions>
        </x-admin.page-header>
    </x-slot>

    @php
        $withoutCohort = $accountStats['students_without_cohort'] + $accountStats['faculty_without_cohort'];

        $blockedForms = collect($formStats)
            ->filter(fn (array $form) => ! $form['validation_complete']);

        $formsNeedingAttention = $blockedForms->count();

        $blockedFormLabels = $blockedForms
            ->pluck('label')
            ->implode(' · ');

        $unassignedBreakdown = collect([
            $accountStats['students_without_cohort'] > 0
                ? number_format($accountStats['students_without_cohort']).' '.str('student')->plural($accountStats['students_without_cohort'])
                : null,
            $accountStats['faculty_without_cohort'] > 0
                ? number_format($accountStats['faculty_without_cohort']).' faculty'
                : null,
        ])->filter()->implode(' · ');

        $unverifiedTotal = $accountStats['unverified'];
        $unverifiedStudents = $accountStats['students_unverified'] ?? 0;
        $unverifiedOther = max(0, $unverifiedTotal - $unverifiedStudents);
        $onlyStudentsUnverified = $unverifiedStudents > 0 && $unverifiedOther === 0;

        $unverifiedDetail = match (true) {
            $onlyStudentsUnverified => 'Students eligible for manual email verification',
            $unverifiedStudents > 0 => number_format($unverifiedStudents).' '.str('student')->plural($unverifiedStudents).' (manually verifiable) · '.number_format($unverifiedOther).' other',
            default => 'Active accounts awaiting email verification',
        };

        $attention = array_values(array_filter([
            [
                'label' => 'Questions with validation issues',
                'detail' => 'Partial validation metadata requires review in the question bank',
                'count' => $questionStats['validation_issues'],
                'url' => route('admin.questions.index', ['status' => 'validation_issue']).'#question-results',
                'severity' => 'danger',
            ],
            [
                'label' => 'Research forms needing attention',
                'detail' => $blockedFormLabels !== '' ? $blockedFormLabels.' — check readiness audit' : 'Review form readiness audit',
                'count' => $formsNeedingAttention,
                'url' => route('admin.research-forms.index'),
                'severity' => 'warning',
            ],
            [
                'label' => 'Questions awaiting validation',
                'detail' => 'Active items in submitted research form versions',
                'count' => $questionStats['needing_review'],
                'url' => route('admin.questions.index', ['status' => 'awaiting_validation']).'#question-results',
                'severity' => 'warning',
            ],
            [
                'label' => 'Accounts without a cohort',
                'detail' => $unassignedBreakdown !== '' ? $unassignedBreakdown : 'Active student and faculty accounts',
                'count' => $withoutCohort,
                'url' => route('admin.users.index', ['no_cohort' => 1]),
                'severity' => 'warning',
            ],
            [
                'label' => $onlyStudentsUnverified ? 'Unverified student accounts' : 'Unverified accounts',
                'detail' => $unverifiedDetail,
                'count' => $unverifiedTotal,
                'url' => route('admin.users.index', $onlyStudentsUnverified
                    ? ['role' => 'student', 'verification' => 'unverified']
                    : ['verification' => 'unverified']),
                'severity' => 'warning',
            ],
            [
                'label' => 'Micro Pearls awaiting review',
                'detail' => 'Submitted lessons ready for content review or publishing',
                'count' => $pearlStats['in_review'],
                'url' => route('content.pearls.index', ['status' => 'in_review']).'#pearl-results',
                'severity' => 'warning',
            ],
        ], fn (array $item) => $item['count'] > 0));

        $overviewMetrics = [
            [
                'label' => 'Active students',
                'total' => $accountStats['students'],
                'hint' => 'View student directory',
                'url' => route('admin.users.index', ['role' => 'student']),
                'tone' => 'neutral',
            ],
            [
                'label' => 'Active faculty',
                'total' => $accountStats['faculty'],
                'hint' => 'View faculty accounts',
                'url' => route('admin.users.index', ['role' => 'faculty']),
                'tone' => 'neutral',
            ],
            [
                'label' => 'Active cohorts',
                'total' => $cohortStats['active'],
                'hint' => $cohortStats['archived'] > 0
                    ? number_format($cohortStats['archived']).' archived'
                    : 'Manage cohorts',
                'url' => route('admin.cohorts.index'),
                'tone' => 'neutral',
            ],
            [
                'label' => 'Unassigned accounts',
                'total' => $withoutCohort,
                'hint' => $withoutCohort > 0
                    ? ($unassignedBreakdown !== '' ? $unassignedBreakdown : 'Assign cohorts')
                    : 'All assigned',
                'url' => route('admin.users.index', ['no_cohort' => 1]),
                'tone' => $withoutCohort > 0 ? 'warning' : 'neutral',
            ],
        ];

        $questionTiles = [
            [
                'label' => 'Locked',
                'count' => $questionStats['locked'],
                'url' => route('admin.questions.index', ['status' => 'locked']).'#question-results',
                'tone' => 'neutral',
            ],
            [
                'label' => 'Awaiting validation',
                'count' => $questionStats['needing_review'],
                'url' => route('admin.questions.index', ['status' => 'awaiting_validation']).'#question-results',
                'tone' => $questionStats['needing_review'] > 0 ? 'warning' : 'neutral',
            ],
            [
                'label' => 'Validation issues',
                'count' => $questionStats['validation_issues'],
                'url' => route('admin.questions.index', ['status' => 'validation_issue']).'#question-results',
                'tone' => $questionStats['validation_issues'] > 0 ? 'danger' : 'neutral',
            ],
            [
                'label' => 'Placeholders',
                'count' => $questionStats['placeholders'],
                'url' => route('admin.questions.index', ['status' => 'placeholder']).'#question-results',
                'tone' => $questionStats['placeholders'] > 0 ? 'warning' : 'neutral',
            ],
        ];

        $pearlTiles = [
            [
                'label' => 'Drafts',
                'count' => $pearlStats['drafts'],
                'url' => route('content.pearls.index', ['status' => 'draft']).'#pearl-results',
                'tone' => 'neutral',
            ],
            [
                'label' => 'In review',
                'count' => $pearlStats['in_review'],
                'url' => route('content.pearls.index', ['status' => 'in_review']).'#pearl-results',
                'tone' => $pearlStats['in_review'] > 0 ? 'warning' : 'neutral',
            ],
            [
                'label' => 'Published',
                'count' => $pearlStats['published'],
                'url' => route('content.pearls.index', ['status' => 'published']).'#pearl-results',
                'tone' => 'neutral',
            ],
        ];
    @endphp

<div class="admin-surface py-6 sm:pb-8">
    <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
        <x-admin.flash />

        <section aria-labelledby="admin-overview-heading" class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="admin-overview-heading" class="font-display text-xl font-extrabold text-ink">
                    Overview
                </h2>

                @if ($attention === [])
                    <x-ui.badge variant="success">All clear</x-ui.badge>
                @endif
            </div>

            @if ($attention !== [])
                <section aria-labelledby="admin-attention-heading"
                    class="overflow-hidden rounded-2xl border border-warning-strong/40 bg-surface">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-warning-strong/20 bg-warning-tint px-4 py-3">
                        <h3 id="admin-attention-heading" class="font-display text-sm font-extrabold text-warning-ink">
                            Needs attention
                        </h3>

                        <span class="text-xs font-bold tabular-nums text-warning-ink">
                            {{ count($attention) }} {{ str('queue')->plural(count($attention)) }}
                        </span>
                    </div>

                    <ul class="divide-y divide-line">
                        @foreach ($attention as $item)
                            <li>
                                <a href="{{ $item['url'] }}"
                                    class="rx-admin-attention-link flex min-h-14 items-center gap-3 px-4 py-3 text-sm transition-colors duration-150 ease-out focus-visible:ring-2 focus-visible:ring-inset focus-visible:ring-primary">
                                    <span class="min-w-0 flex-1">
                                        <span class="block break-words font-bold text-ink">
                                            {{ $item['label'] }}
                                        </span>
                                        <span class="mt-0.5 block break-words text-xs text-ink-muted">
                                            {{ $item['detail'] }}
                                        </span>
                                    </span>

                                    <x-ui.badge :variant="$item['severity'] === 'danger' ? 'danger' : 'warning'"
                                        class="shrink-0 tabular-nums">
                                        {{ number_format($item['count']) }}
                                    </x-ui.badge>

                                    <x-admin.icon name="arrow" class="h-4 w-4 shrink-0 text-ink-muted" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                @foreach ($overviewMetrics as $metric)
                    <a href="{{ $metric['url'] }}"
                        class="group block min-w-0 rounded-2xl border border-line bg-surface px-4 py-3 transition-[background-color,border-color,transform] duration-150 ease-out hover:border-primary/40 hover:bg-surface-2/60 active:scale-[0.985] motion-reduce:transform-none sm:px-5 sm:py-4">
                        <div class="flex items-start justify-between gap-2">
                            <dt class="text-sm font-medium text-ink-muted transition-colors duration-150 group-hover:text-ink">
                                {{ $metric['label'] }}
                            </dt>
                            <x-admin.icon name="arrow" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-ink-muted transition-colors duration-150 group-hover:text-primary-ink" />
                        </div>

                        <dd class="mt-1 font-display text-2xl font-extrabold tabular-nums {{ $metric['tone'] === 'warning' ? 'text-warning-ink' : 'text-ink' }}">
                            {{ number_format($metric['total']) }}
                        </dd>

                        <dd class="mt-1 text-xs text-ink-muted">
                            {{ $metric['hint'] }}
                        </dd>
                    </a>
                @endforeach
            </dl>
        </section>

        <div class="grid gap-5 xl:grid-cols-2">
            <x-admin.panel id="assessment-overview-heading" title="Assessment progress"
                description="Completion across active student accounts.">
                <x-slot:actions>
                    <x-ui.button variant="secondary" :href="route('admin.research-analytics.index')">
                        Open analytics
                    </x-ui.button>
                </x-slot:actions>

                <div class="space-y-4 rounded-xl border border-primary/25 bg-primary-tint/35 p-4">
                    <x-admin.progress label="Form A diagnostic"
                        :value="$assessmentStats['diagnostic_rate']"
                        :completed="$assessmentStats['diagnostic_completed']"
                        :total="$accountStats['students']" />

                    <x-admin.progress label="Form B mock board"
                        :value="$assessmentStats['mock_board_rate']"
                        :completed="$assessmentStats['mock_board_completed']"
                        :total="$accountStats['students']"
                        tone="success" />
                </div>

                <div class="mt-5 border-t border-line pt-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="font-display text-base font-extrabold text-ink">Form readiness</h3>
                        <x-ui.button variant="ghost" :href="route('admin.research-forms.index')">
                            Manage forms
                        </x-ui.button>
                    </div>

                    <ul class="divide-y divide-line">
                        @foreach ($formStats as $form => $stats)
                            <li class="py-3 last:pb-0">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <a href="{{ route('admin.questions.index', ['form' => $form]).'#question-results' }}"
                                        class="font-bold text-primary-ink underline-offset-4 hover:underline">
                                        {{ $stats['label'] }}
                                    </a>

                                    <x-ui.badge :variant="$stats['validation_complete'] ? 'success' : 'warning'">
                                        {{ $stats['validation_complete'] ? 'Content ready' : 'Review needed' }}
                                    </x-ui.badge>
                                </div>

                                <p class="mt-1 text-xs text-ink-muted">
                                    {{ $stats['validated_questions'] }}/{{ \App\Services\ResearchFormBlueprint::total($form) }} validated
                                    &middot; {{ $stats['active_questions'] }} active
                                    @if ($stats['placeholders'] > 0)
                                        &middot; {{ $stats['placeholders'] }} placeholders
                                    @endif
                                    @unless ($stats['positions_complete'])
                                        &middot; Incomplete positions
                                    @endunless
                                </p>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </x-admin.panel>

            <x-admin.panel id="recent-admin-activity-heading" title="Recent activity">
                <x-slot:actions>
                    <x-ui.button variant="ghost" :href="route('admin.audit-logs.index')">
                        Audit history
                    </x-ui.button>
                </x-slot:actions>

                <ol class="divide-y divide-line">
                    @forelse ($recentAudits->take(5) as $log)
                        <li class="flex items-start justify-between gap-3 py-3 first:pt-0 last:pb-0">
                            <div class="min-w-0">
                                <p class="break-words text-sm font-bold text-ink">
                                    {{ str($log->action)->replace(['.', '_'], ' ')->headline() }}
                                </p>
                                <p class="mt-0.5 break-words text-xs text-ink-muted">
                                    {{ $log->actorDisplayName() }}
                                </p>
                                @if (filled($log->reason))
                                    <p class="mt-1 line-clamp-1 break-words text-xs text-ink-muted">
                                        {{ $log->reason }}
                                    </p>
                                @endif
                            </div>

                            <time datetime="{{ $log->created_at->toIso8601String() }}"
                                title="{{ $log->created_at->format('M j, Y g:i A') }}"
                                class="mt-0.5 shrink-0 text-xs tabular-nums text-ink-muted">
                                {{ $log->created_at->diffForHumans(short: true) }}
                            </time>
                        </li>
                    @empty
                        <li class="text-sm text-ink-muted">No administrative activity yet.</li>
                    @endforelse
                </ol>
            </x-admin.panel>

            <x-admin.panel id="question-bank-heading" title="Question Bank">
                <x-slot:actions>
                    <x-ui.button variant="ghost" :href="route('admin.questions.index')">
                        Browse {{ number_format($questionStats['total']) }} questions
                    </x-ui.button>
                </x-slot:actions>

                <dl class="grid grid-cols-2 gap-2.5 text-sm sm:grid-cols-4">
                    @foreach ($questionTiles as $tile)
                        <a href="{{ $tile['url'] }}"
                            class="group block min-w-0 rounded-xl border border-line bg-surface-2/50 px-3 py-2.5 transition-[background-color,border-color,transform] duration-150 ease-out hover:border-primary/40 hover:bg-surface-2 active:scale-[0.98] motion-reduce:transform-none">
                            <dt class="text-xs font-medium text-ink-muted transition-colors duration-150 group-hover:text-ink">
                                {{ $tile['label'] }}
                            </dt>
                            <dd class="mt-1 font-display text-lg font-extrabold tabular-nums {{ match ($tile['tone']) {
                                'danger' => 'text-danger-ink',
                                'warning' => 'text-warning-ink',
                                default => 'text-ink',
                            } }}">
                                {{ number_format($tile['count']) }}
                            </dd>
                        </a>
                    @endforeach
                </dl>
            </x-admin.panel>

            <x-admin.panel id="content-workflow-heading" title="Micro Pearls">
                <x-slot:actions>
                    <x-ui.button variant="ghost" :href="route('content.pearls.index')">
                        Manage pearls
                    </x-ui.button>
                </x-slot:actions>

                <dl class="grid grid-cols-3 gap-2.5 text-sm">
                    @foreach ($pearlTiles as $tile)
                        <a href="{{ $tile['url'] }}"
                            class="group block min-w-0 rounded-xl border border-line bg-surface-2/50 px-3 py-2.5 transition-[background-color,border-color,transform] duration-150 ease-out hover:border-primary/40 hover:bg-surface-2 active:scale-[0.98] motion-reduce:transform-none">
                            <dt class="text-xs font-medium text-ink-muted transition-colors duration-150 group-hover:text-ink">
                                {{ $tile['label'] }}
                            </dt>
                            <dd class="mt-1 font-display text-lg font-extrabold tabular-nums {{ $tile['tone'] === 'warning' ? 'text-warning-ink' : 'text-ink' }}">
                                {{ number_format($tile['count']) }}
                            </dd>
                        </a>
                    @endforeach
                </dl>
            </x-admin.panel>
        </div>
    </div>
</div>
</x-app-layout>
