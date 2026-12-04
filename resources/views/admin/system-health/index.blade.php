@php
    $checks = $report['checks'] ?? [];
    $overall = $report['overall'] ?? 'unknown';

    $counts = [
        'ok' => collect($checks)->where('status', 'ok')->count(),
        'warning' => collect($checks)->where('status', 'warning')->count(),
        'error' => collect($checks)->where('status', 'error')->count(),
        'unknown' => collect($checks)->where('status', 'unknown')->count(),
    ];
    $attentionCount = $counts['error'] + $counts['warning'];

    $overallMeta = [
        'ok' => [
            'title' => 'All systems running normally',
            'description' => 'Core services, storage, and background checks are healthy. Students and staff can use CitiRx without interruption.',
            'badge' => 'success',
            'badge_label' => 'Healthy',
            'dot' => 'bg-success-strong',
            'ring' => 'border-success-strong/35',
        ],
        'warning' => [
            'title' => 'Running with minor warnings',
            'description' => 'CitiRx is online, but one or more setup or maintenance items should be reviewed by your IT administrator before official exams.',
            'badge' => 'warning',
            'badge_label' => 'Attention needed',
            'dot' => 'bg-warning-strong',
            'ring' => 'border-warning-strong/40',
        ],
        'error' => [
            'title' => 'Critical issue detected',
            'description' => 'One or more essential services are unavailable or misconfigured. Share the summary below with your IT administrator right away.',
            'badge' => 'danger',
            'badge_label' => 'Action required',
            'dot' => 'bg-danger-strong',
            'ring' => 'border-danger-strong/50',
        ],
        'unknown' => [
            'title' => 'Some checks could not be verified',
            'description' => 'A few background checks did not return a clear status. Refresh the page or ask your IT administrator to review.',
            'badge' => 'neutral',
            'badge_label' => 'Unverified',
            'dot' => 'bg-ink-muted',
            'ring' => 'border-line',
        ],
    ][$overall] ?? [
        'title' => 'Status unavailable',
        'description' => 'Unable to determine overall system health.',
        'badge' => 'neutral',
        'badge_label' => 'Unknown',
        'dot' => 'bg-ink-muted',
        'ring' => 'border-line',
    ];

    $statusBadge = [
        'ok' => ['variant' => 'success', 'label' => 'Healthy'],
        'warning' => ['variant' => 'warning', 'label' => 'Warning'],
        'error' => ['variant' => 'danger', 'label' => 'Critical'],
        'unknown' => ['variant' => 'neutral', 'label' => 'Unverified'],
    ];

    $plainPurpose = [
        'database' => 'Stores student accounts, cohorts, questions, and exam answers.',
        'storage' => 'Allows CitiRx to save sessions, logs, and temporary files safely.',
        'cache' => 'Keeps pages fast and tracks background service heartbeats.',
        'scheduler' => 'Runs automatic background checks and timed tasks every minute.',
        'queue' => 'Processes background jobs without slowing down student pages.',
        'failed_jobs' => 'Counts background tasks that stopped with an error.',
        'mail' => 'Sends account verification and password reset emails to users.',
        'backup' => 'Tracks the latest server-managed backup of CitiRx data.',
        'debug' => 'Must stay off during official exams so technical errors stay hidden.',
        'environment' => 'Shows which server mode CitiRx is currently running in.',
        'version' => 'Identifies the currently deployed build for IT support.',
    ];

    $groups = [
        [
            'id' => 'core',
            'title' => 'Core platform',
            'subtitle' => 'Essential services that keep logins, pages, and exam saving online.',
            'keys' => ['database', 'storage', 'cache'],
        ],
        [
            'id' => 'background',
            'title' => 'Background tasks & email',
            'subtitle' => 'Automated jobs, timed schedules, and outgoing user emails.',
            'keys' => ['scheduler', 'queue', 'failed_jobs', 'mail'],
        ],
        [
            'id' => 'safety',
            'title' => 'Safety, backups & deployment',
            'subtitle' => 'Data protection, pilot safety settings, and release details.',
            'keys' => ['backup', 'debug', 'environment', 'version'],
        ],
    ];

    $attentionChecks = collect($checks)
        ->filter(fn (array $check): bool => in_array($check['status'], ['error', 'warning'], true))
        ->sortByDesc(fn (array $check): int => $check['status'] === 'error' ? 2 : 1);

    $itSummaryLines = [
        'CitiRx System Health Summary',
        'Checked: '.$report['checked_at']->format('M j, Y g:i:s A'),
        'Overall: '.ucfirst($overall).' ('.$counts['ok'].' healthy, '.$counts['warning'].' warning, '.$counts['error'].' critical, '.$counts['unknown'].' unverified)',
        '',
    ];
    foreach ($checks as $key => $check) {
        $line = '['.strtoupper((string) $check['status']).'] '.$check['label'].': '.$check['summary'];
        if (filled($check['detail'])) {
            $line .= ' — '.$check['detail'];
        }
        $itSummaryLines[] = $line;
    }
    $itSummaryText = implode("\n", $itSummaryLines);
@endphp

<x-app-layout surface="admin">
    <x-slot name="header">
        <x-admin.page-header title="System Health">
            <x-slot:actions>
                <a
                    href="{{ route('admin.system-health.index') }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line-strong bg-surface px-4 text-sm font-bold text-ink transition-[transform,background-color,border-color] duration-150 ease-out hover:bg-surface-2 active:scale-[0.97] motion-reduce:transition-none focus:outline-none focus-visible:ring-4 focus-visible:ring-primary/25"
                >
                    Refresh now
                </a>

                <a
                    href="{{ route('admin.audit-logs.index') }}"
                    class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line-strong bg-surface px-4 text-sm font-bold text-ink transition-[transform,background-color,border-color] duration-150 ease-out hover:bg-surface-2 active:scale-[0.97] motion-reduce:transition-none focus:outline-none focus-visible:ring-4 focus-visible:ring-primary/25"
                >
                    Audit history
                </a>
            </x-slot:actions>
        </x-admin.page-header>
    </x-slot>

    <div
        x-data="{
            filter: 'all',
            copied: false,
            reportText: @js($itSummaryText),
            copySummary() {
                if (!navigator.clipboard) return;
                navigator.clipboard.writeText(this.reportText).then(() => {
                    this.copied = true;
                    setTimeout(() => { this.copied = false; }, 2200);
                });
            },
            matches(status) {
                if (this.filter === 'all') return true;
                if (this.filter === 'attention') return status === 'error' || status === 'warning';
                if (this.filter === 'ok') return status === 'ok';
                return true;
            }
        }"
        class="admin-surface pt-6 pb-8"
    >
        <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
            {{-- Tier 1: Plain-English Overall Health Verdict --}}
            <section class="rounded-3xl border-2 {{ $overallMeta['ring'] }} bg-surface p-5 sm:p-6">
                <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
                    <div class="min-w-0 max-w-3xl">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <span class="h-3 w-3 shrink-0 rounded-full {{ $overallMeta['dot'] }}" aria-hidden="true"></span>
                            <p class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                                Overall status
                            </p>
                            <x-ui.badge :variant="$overallMeta['badge']">
                                {{ $overallMeta['badge_label'] }}
                            </x-ui.badge>
                        </div>

                        <h2 class="mt-2.5 text-2xl font-black tracking-tight text-ink sm:text-3xl">
                            {{ $overallMeta['title'] }}
                        </h2>

                        <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                            {{ $overallMeta['description'] }}
                        </p>
                    </div>

                    <div class="flex flex-col gap-2.5 sm:flex-row sm:items-center lg:flex-col lg:items-end">
                        <button
                            type="button"
                            @click="copySummary()"
                            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-line-strong bg-surface-2 px-4 text-sm font-bold text-ink transition-[transform,background-color,border-color] duration-150 ease-out hover:bg-surface active:scale-[0.97] motion-reduce:transition-none focus:outline-none focus-visible:ring-4 focus-visible:ring-primary/25"
                        >
                            <span x-text="copied ? 'Copied for IT support' : 'Copy summary for IT'">
                                Copy summary for IT
                            </span>
                        </button>

                        <time
                            class="text-xs font-semibold tabular-nums text-ink-muted"
                            datetime="{{ $report['checked_at']->toIso8601String() }}"
                        >
                            Checked {{ $report['checked_at']->format('M j, Y g:i:s A') }}
                        </time>
                    </div>
                </div>

                {{-- 4-metric status breakdown --}}
                <dl class="mt-5 grid grid-cols-2 gap-3 border-t border-line pt-5 sm:grid-cols-4">
                    <div class="rounded-2xl border border-line bg-surface-2/50 px-4 py-3">
                        <dt class="text-[11px] font-extrabold uppercase tracking-wider text-ink-muted">Healthy</dt>
                        <dd class="mt-1 text-xl font-black tabular-nums text-success-ink">{{ $counts['ok'] }}</dd>
                    </div>
                    <div class="rounded-2xl border border-line bg-surface-2/50 px-4 py-3">
                        <dt class="text-[11px] font-extrabold uppercase tracking-wider text-ink-muted">Warnings</dt>
                        <dd class="mt-1 text-xl font-black tabular-nums {{ $counts['warning'] > 0 ? 'text-warning-ink' : 'text-ink' }}">{{ $counts['warning'] }}</dd>
                    </div>
                    <div class="rounded-2xl border border-line bg-surface-2/50 px-4 py-3">
                        <dt class="text-[11px] font-extrabold uppercase tracking-wider text-ink-muted">Critical</dt>
                        <dd class="mt-1 text-xl font-black tabular-nums {{ $counts['error'] > 0 ? 'text-danger-ink' : 'text-ink' }}">{{ $counts['error'] }}</dd>
                    </div>
                    <div class="rounded-2xl border border-line bg-surface-2/50 px-4 py-3">
                        <dt class="text-[11px] font-extrabold uppercase tracking-wider text-ink-muted">Unverified</dt>
                        <dd class="mt-1 text-xl font-black tabular-nums text-ink-muted">{{ $counts['unknown'] }}</dd>
                    </div>
                </dl>
            </section>

            {{-- Priority callout: items needing attention right now --}}
            @if ($attentionChecks->isNotEmpty())
                <section
                    aria-labelledby="health-attention-heading"
                    class="rounded-3xl border border-warning-strong/40 bg-warning-tint/35 p-5 sm:p-6"
                >
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h2 id="health-attention-heading" class="text-base font-black text-ink">
                                Needs attention ({{ $attentionChecks->count() }})
                            </h2>
                            <p class="mt-0.5 text-xs text-ink-muted">
                                Share these items with your IT or server administrator—they cannot be changed from this page.
                            </p>
                        </div>
                    </div>

                    <ul class="mt-4 space-y-2.5">
                        @foreach ($attentionChecks as $key => $check)
                            @php
                                $isError = $check['status'] === 'error';
                            @endphp

                            <li class="flex flex-col gap-2 rounded-2xl border {{ $isError ? 'border-danger-strong/40 bg-surface' : 'border-warning-strong/35 bg-surface' }} p-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="text-sm font-extrabold text-ink">
                                            {{ $check['label'] }}
                                        </span>
                                        <x-ui.badge :variant="$isError ? 'danger' : 'warning'">
                                            {{ $check['summary'] }}
                                        </x-ui.badge>
                                    </div>

                                    @if (filled($check['detail']))
                                        <p class="mt-1 text-xs leading-relaxed text-ink-muted">
                                            {{ $check['detail'] }}
                                        </p>
                                    @endif
                                </div>

                                <span class="shrink-0 text-xs font-bold {{ $isError ? 'text-danger-ink' : 'text-warning-ink' }}">
                                    {{ $isError ? 'Fix immediately' : 'Review before pilot' }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            {{-- Filter bar for all checks --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filter health checks">
                    <button
                        type="button"
                        @click="filter = 'all'"
                        :aria-pressed="(filter === 'all').toString()"
                        class="inline-flex min-h-10 items-center rounded-xl border px-3.5 text-xs font-extrabold transition-[transform,background-color,border-color,color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                        :class="filter === 'all' ? 'border-primary/40 bg-primary-tint text-primary-ink' : 'border-line bg-surface text-ink-muted hover:border-line-strong hover:text-ink'"
                    >
                        All checks ({{ count($checks) }})
                    </button>

                    <button
                        type="button"
                        @click="filter = 'attention'"
                        :aria-pressed="(filter === 'attention').toString()"
                        class="inline-flex min-h-10 items-center rounded-xl border px-3.5 text-xs font-extrabold transition-[transform,background-color,border-color,color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                        :class="filter === 'attention' ? 'border-warning-strong/40 bg-warning-tint text-warning-ink' : 'border-line bg-surface text-ink-muted hover:border-line-strong hover:text-ink'"
                    >
                        Needs attention ({{ $attentionCount }})
                    </button>

                    <button
                        type="button"
                        @click="filter = 'ok'"
                        :aria-pressed="(filter === 'ok').toString()"
                        class="inline-flex min-h-10 items-center rounded-xl border px-3.5 text-xs font-extrabold transition-[transform,background-color,border-color,color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                        :class="filter === 'ok' ? 'border-success-strong/40 bg-success-tint text-success-ink' : 'border-line bg-surface text-ink-muted hover:border-line-strong hover:text-ink'"
                    >
                        Healthy ({{ $counts['ok'] }})
                    </button>
                </div>
            </div>

            {{-- Grouped Health Checks --}}
            <div class="space-y-6">
                @foreach ($groups as $group)
                    @php
                        $groupChecks = collect($group['keys'])
                            ->filter(fn (string $key): bool => isset($checks[$key]))
                            ->mapWithKeys(fn (string $key): array => [$key => $checks[$key]]);
                        $groupHasAttention = $groupChecks->contains(
                            fn (array $c): bool => in_array($c['status'], ['error', 'warning'], true),
                        );
                        $groupHasOk = $groupChecks->contains(
                            fn (array $c): bool => $c['status'] === 'ok',
                        );
                    @endphp

                    <section
                        x-show="filter === 'all' || (filter === 'attention' && @js($groupHasAttention)) || (filter === 'ok' && @js($groupHasOk))"
                        aria-labelledby="health-group-{{ $group['id'] }}"
                        class="space-y-3"
                    >
                        <div class="px-1">
                            <h2 id="health-group-{{ $group['id'] }}" class="text-base font-black text-ink">
                                {{ $group['title'] }}
                            </h2>
                            <p class="mt-0.5 text-xs text-ink-muted">
                                {{ $group['subtitle'] }}
                            </p>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
                            @foreach ($groupChecks as $key => $check)
                                @php
                                    $status = $check['status'] ?? 'unknown';
                                    $badge = $statusBadge[$status] ?? $statusBadge['unknown'];
                                    $cardBorder = match ($status) {
                                        'error' => 'border-danger-strong/50',
                                        'warning' => 'border-warning-strong/45',
                                        default => 'border-line',
                                    };
                                    $summaryColor = match ($status) {
                                        'error' => 'text-danger-ink',
                                        'warning' => 'text-warning-ink',
                                        'ok' => 'text-ink',
                                        default => 'text-ink-muted',
                                    };
                                @endphp

                                <article
                                    x-show="matches(@js($status))"
                                    class="flex flex-col justify-between rounded-3xl border {{ $cardBorder }} bg-surface p-5"
                                >
                                    <div>
                                        <div class="flex items-start justify-between gap-3">
                                            <h3 class="text-sm font-extrabold text-ink">
                                                {{ $check['label'] }}
                                            </h3>

                                            <x-ui.badge :variant="$badge['variant']">
                                                {{ $badge['label'] }}
                                            </x-ui.badge>
                                        </div>

                                        <p class="mt-3 text-xl font-black tracking-tight {{ $summaryColor }}">
                                            {{ $check['summary'] }}
                                        </p>

                                        @if (isset($plainPurpose[$key]))
                                            <p class="mt-2 text-xs leading-relaxed text-ink-muted">
                                                {{ $plainPurpose[$key] }}
                                            </p>
                                        @endif
                                    </div>

                                    @if (filled($check['detail']))
                                        <p class="mt-4 border-t border-line pt-3 text-xs font-medium text-ink-muted">
                                            {{ $check['detail'] }}
                                        </p>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>

            {{-- Empty filter state when clicking "Needs attention" and everything is healthy --}}
            @if ($attentionCount === 0)
                <div
                    x-show="filter === 'attention'"
                    x-cloak
                    class="rounded-3xl border border-line bg-surface p-8 text-center"
                >
                    <p class="text-sm font-bold text-ink">
                        No warnings or critical issues right now.
                    </p>
                    <p class="mt-1 text-xs text-ink-muted">
                        All monitored services are healthy.
                    </p>
                </div>
            @endif

            {{-- Read-only safety note --}}
            <div class="rounded-2xl border border-line bg-surface-2/60 px-4 py-3.5 text-xs leading-relaxed text-ink-muted">
                <strong class="font-bold text-ink">Read-only status page:</strong>
                This screen reports health only. For security, it cannot run server commands, trigger backups, reveal environment secrets, or inspect queue payloads.
            </div>
        </div>
    </div>
</x-app-layout>
