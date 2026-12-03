@php
    $today = now()->toDateString();
    $last7 = now()->subDays(6)->toDateString();
    $last30 = now()->subDays(29)->toDateString();

    $activeQuery = collect($filters)
        ->filter(fn ($value): bool => filled($value))
        ->all();

    $activeFilterCount = count($activeQuery);

    $groupedActions = $actions
        ->groupBy(function (string $action): string {
            $prefix = str($action)->before('.')->toString();

            return match ($prefix) {
                'user' => 'Users',
                'cohort' => 'Cohorts',
                'question' => 'Questions',
                'research_form', 'form' => 'Research Forms',
                'research_participant', 'participant' => 'Research Participants',
                'pilot' => 'Pilot Controls',
                'micro_pearl', 'pearl' => 'Micro Pearls',
                'diagnostic' => 'Diagnostic & Make-ups',
                default => str($prefix)->replace('_', ' ')->title()->toString(),
            };
        })
        ->sortKeys();

    $adminNamesById = $administrators->mapWithKeys(
        fn ($admin): array => [
            $admin->user_id => $admin->fullName().($admin->trashed() ? ' (Deleted)' : ''),
        ],
    );

    $filterChips = [];
    if (filled($filters['target_type'])) {
        $filterChips[] = [
            'label' => 'Category: '.($targetTypes[$filters['target_type']] ?? class_basename($filters['target_type'])),
            'remove_url' => route('admin.audit-logs.index', collect($activeQuery)->except('target_type')->all()),
        ];
    }
    if (filled($filters['date_from']) || filled($filters['date_to'])) {
        $rangeLabel = match (true) {
            $filters['date_from'] === $today && $filters['date_to'] === $today => 'Date: Today',
            $filters['date_from'] === $last7 && $filters['date_to'] === $today => 'Date: Last 7 days',
            $filters['date_from'] === $last30 && $filters['date_to'] === $today => 'Date: Last 30 days',
            filled($filters['date_from']) && filled($filters['date_to']) => 'Date: '.$filters['date_from'].' to '.$filters['date_to'],
            filled($filters['date_from']) => 'From: '.$filters['date_from'],
            default => 'Until: '.$filters['date_to'],
        };
        $filterChips[] = [
            'label' => $rangeLabel,
            'remove_url' => route('admin.audit-logs.index', collect($activeQuery)->except(['date_from', 'date_to'])->all()),
        ];
    }
    if (filled($filters['admin_id'])) {
        $filterChips[] = [
            'label' => 'Admin: '.($adminNamesById[$filters['admin_id']] ?? 'Selected admin'),
            'remove_url' => route('admin.audit-logs.index', collect($activeQuery)->except('admin_id')->all()),
        ];
    }
    if (filled($filters['action'])) {
        $filterChips[] = [
            'label' => 'Action: '.str($filters['action'])->replace(['.', '_'], ' ')->headline()->toString(),
            'remove_url' => route('admin.audit-logs.index', collect($activeQuery)->except('action')->all()),
        ];
    }
    if (filled($filters['target_id'])) {
        $filterChips[] = [
            'label' => 'Record ID: '.str($filters['target_id'])->limit(12, '…'),
            'remove_url' => route('admin.audit-logs.index', collect($activeQuery)->except('target_id')->all()),
        ];
    }

    $days = $logs->getCollection()->groupBy(fn ($log) => $log->created_at->toDateString());

    $formatValue = function ($value): string {
        return match (true) {
            $value === null => 'Not set',
            is_bool($value) => $value ? 'Yes' : 'No',
            is_string($value) => $value === '' ? '(Empty)' : $value,
            default => (string) json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        };
    };

    $actionTone = function (string $action): string {
        $lower = strtolower($action);

        return match (true) {
            str_contains($lower, 'emergency')
                || str_contains($lower, 'delete')
                || str_contains($lower, 'exclude')
                || str_contains($lower, 'revoke')
                || str_contains($lower, 'withdraw') => 'danger',
            str_contains($lower, 'archive')
                || str_contains($lower, 'lock')
                || str_contains($lower, 'override')
                || str_contains($lower, 'close') => 'warning',
            str_contains($lower, 'create')
                || str_contains($lower, 'publish')
                || str_contains($lower, 'approve')
                || str_contains($lower, 'restore')
                || str_contains($lower, 'include')
                || str_contains($lower, 'verify') => 'success',
            default => 'info',
        };
    };

    $datePresets = [
        [
            'label' => 'Today',
            'active' => $filters['date_from'] === $today && $filters['date_to'] === $today,
            'url' => route('admin.audit-logs.index', array_merge($activeQuery, ['date_from' => $today, 'date_to' => $today])),
        ],
        [
            'label' => 'Last 7 days',
            'active' => $filters['date_from'] === $last7 && $filters['date_to'] === $today,
            'url' => route('admin.audit-logs.index', array_merge($activeQuery, ['date_from' => $last7, 'date_to' => $today])),
        ],
        [
            'label' => 'Last 30 days',
            'active' => $filters['date_from'] === $last30 && $filters['date_to'] === $today,
            'url' => route('admin.audit-logs.index', array_merge($activeQuery, ['date_from' => $last30, 'date_to' => $today])),
        ],
        [
            'label' => 'All time',
            'active' => blank($filters['date_from']) && blank($filters['date_to']),
            'url' => route('admin.audit-logs.index', collect($activeQuery)->except(['date_from', 'date_to'])->all()),
        ],
    ];
@endphp

<x-app-layout surface="admin">
    <x-slot name="header">
        <x-admin.page-header title="Audit history">
            <x-slot:actions>
                <a
                    href="{{ route('admin.audit-logs.export', request()->query()) }}"
                    class="inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-line-strong bg-surface px-4 text-sm font-bold text-ink transition-[transform,background-color,border-color] duration-150 ease-out hover:bg-surface-2 active:scale-[0.97] motion-reduce:transition-none focus:outline-none focus-visible:ring-4 focus-visible:ring-primary/25"
                >
                    <svg class="h-4 w-4 text-ink-muted" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path d="M10.75 2.75a.75.75 0 0 0-1.5 0v8.614L6.295 8.235a.75.75 0 1 0-1.09 1.03l4.25 4.5a.75.75 0 0 0 1.09 0l4.25-4.5a.75.75 0 0 0-1.09-1.03l-2.955 3.129V2.75Z" />
                        <path d="M3.5 12.75a.75.75 0 0 0-1.5 0v2.5A2.75 2.75 0 0 0 4.75 18h10.5A2.75 2.75 0 0 0 18 15.25v-2.5a.75.75 0 0 0-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5Z" />
                    </svg>
                    <span>Export filtered CSV</span>
                </a>
            </x-slot:actions>
        </x-admin.page-header>
    </x-slot>

    <div
        x-data="{
            allExpanded: false,
            toggleAll() {
                this.allExpanded = !this.allExpanded;
                this.$refs.timeline?.querySelectorAll('details[data-audit-entry]').forEach((el) => {
                    el.open = this.allExpanded;
                });
            },
            copiedId: null,
            copyId(id) {
                if (!navigator.clipboard) return;
                navigator.clipboard.writeText(id).then(() => {
                    this.copiedId = id;
                    setTimeout(() => {
                        if (this.copiedId === id) this.copiedId = null;
                    }, 1800);
                });
            }
        }"
        class="admin-surface pt-6 pb-8"
    >
        <div class="mx-auto max-w-7xl space-y-5 px-4 sm:px-6 lg:px-8">
            {{-- Quick category tabs --}}
            <nav aria-label="Filter by category" class="flex flex-wrap items-center gap-2">
                <a
                    href="{{ route('admin.audit-logs.index', collect($activeQuery)->except('target_type')->all()) }}"
                    @if (blank($filters['target_type'])) aria-current="page" @endif
                    class="inline-flex min-h-10 items-center rounded-xl border px-3.5 text-xs font-extrabold transition-[transform,background-color,border-color,color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none {{ blank($filters['target_type']) ? 'border-primary/40 bg-primary-tint text-primary-ink' : 'border-line bg-surface text-ink-muted hover:border-line-strong hover:text-ink' }}"
                >
                    All records
                </a>

                @foreach ($targetTypes as $type => $label)
                    @php
                        $isSelectedType = $filters['target_type'] === $type;
                    @endphp

                    <a
                        href="{{ route('admin.audit-logs.index', array_merge($activeQuery, ['target_type' => $type])) }}"
                        @if ($isSelectedType) aria-current="page" @endif
                        class="inline-flex min-h-10 items-center rounded-xl border px-3.5 text-xs font-extrabold transition-[transform,background-color,border-color,color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none {{ $isSelectedType ? 'border-primary/40 bg-primary-tint text-primary-ink' : 'border-line bg-surface text-ink-muted hover:border-line-strong hover:text-ink' }}"
                    >
                        {{ $label }}
                    </a>
                @endforeach
            </nav>

            {{-- Filter card --}}
            <form
                method="GET"
                action="{{ route('admin.audit-logs.index') }}"
                class="rounded-3xl border border-line bg-surface p-5"
            >
                {{-- Quick date presets --}}
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-line pb-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                            Timeframe
                        </span>

                        @foreach ($datePresets as $preset)
                            <a
                                href="{{ $preset['url'] }}"
                                class="inline-flex min-h-9 items-center rounded-lg border px-3 text-xs font-bold transition-[transform,background-color,border-color,color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none {{ $preset['active'] ? 'border-primary/40 bg-primary-tint text-primary-ink' : 'border-line bg-surface-2/60 text-ink-muted hover:border-line-strong hover:text-ink' }}"
                            >
                                {{ $preset['label'] }}
                            </a>
                        @endforeach
                    </div>

                    <p class="text-xs font-semibold text-ink-muted">
                        Immutable log · Changes cannot be edited or deleted
                    </p>
                </div>

                {{-- Main filter controls --}}
                <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                    <label class="block">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                            From date
                        </span>
                        <input
                            type="date"
                            name="date_from"
                            value="{{ $filters['date_from'] }}"
                            class="ui-field-control mt-1.5"
                        >
                    </label>

                    <label class="block">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                            To date
                        </span>
                        <input
                            type="date"
                            name="date_to"
                            value="{{ $filters['date_to'] }}"
                            class="ui-field-control mt-1.5"
                        >
                    </label>

                    <label class="block">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                            Administrator
                        </span>
                        <select name="admin_id" class="ui-field-control mt-1.5">
                            <option value="">All administrators</option>
                            @foreach ($administrators as $administrator)
                                <option value="{{ $administrator->user_id }}" @selected($filters['admin_id'] === $administrator->user_id)>
                                    {{ $administrator->fullName() }}{{ $administrator->trashed() ? ' (Deleted)' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                            Action
                        </span>
                        <select name="action" class="ui-field-control mt-1.5">
                            <option value="">All actions</option>
                            @foreach ($groupedActions as $groupLabel => $groupItems)
                                <optgroup label="{{ $groupLabel }}">
                                    @foreach ($groupItems as $action)
                                        <option value="{{ $action }}" @selected($filters['action'] === $action)>
                                            {{ str($action)->replace(['.', '_'], ' ')->headline()->toString() }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </label>

                    <label class="block">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                            Category
                        </span>
                        <select name="target_type" class="ui-field-control mt-1.5">
                            <option value="">All categories</option>
                            @foreach ($targetTypes as $type => $label)
                                <option value="{{ $type }}" @selected($filters['target_type'] === $type)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                </div>

                {{-- Advanced UUID lookup + Apply/Reset --}}
                <div class="mt-4 flex flex-col gap-3 border-t border-line pt-4 sm:flex-row sm:items-center sm:justify-between">
                    <details
                        class="group text-sm"
                        @if (filled($filters['target_id'])) open @endif
                    >
                        <summary class="inline-flex min-h-10 cursor-pointer list-none items-center gap-1.5 rounded-lg px-1 text-xs font-bold text-ink-muted hover:text-ink">
                            <svg class="h-3.5 w-3.5 transition-transform duration-150 group-open:rotate-90" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M7.21 14.77a.75.75 0 0 1 .02-1.06L11.168 10 7.23 6.29a.75.75 0 1 1 1.04-1.08l4.5 4.25a.75.75 0 0 1 0 1.08l-4.5 4.25a.75.75 0 0 1-1.06-.02Z" clip-rule="evenodd" />
                            </svg>
                            <span>Lookup by specific Record ID (UUID)</span>
                        </summary>

                        <div class="mt-2 sm:w-80">
                            <label class="block">
                                <span class="sr-only">Target record ID</span>
                                <input
                                    name="target_id"
                                    value="{{ $filters['target_id'] }}"
                                    placeholder="Paste exact record UUID…"
                                    class="ui-field-control font-mono text-xs"
                                >
                            </label>
                        </div>
                    </details>

                    <div class="rx-admin-actions flex flex-wrap items-center gap-2">
                        @if ($activeFilterCount > 0)
                            <a
                                href="{{ route('admin.audit-logs.index') }}"
                                class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line-strong bg-surface px-4 text-sm font-bold text-ink transition-[transform,background-color] duration-150 ease-out hover:bg-surface-2 active:scale-[0.97] motion-reduce:transition-none"
                            >
                                Reset
                            </a>
                        @endif

                        <button
                            type="submit"
                            class="btn-press inline-flex min-h-11 items-center justify-center rounded-xl bg-primary px-5 text-sm font-black text-white transition-[transform,background-color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                        >
                            Apply filters
                        </button>
                    </div>
                </div>
            </form>

            {{-- Active filter chips --}}
            @if ($filterChips !== [])
                <div class="flex flex-wrap items-center gap-2" aria-label="Active filters">
                    @foreach ($filterChips as $chip)
                        <a
                            href="{{ $chip['remove_url'] }}"
                            class="inline-flex min-h-9 items-center gap-1.5 rounded-full border border-primary/30 bg-primary-tint px-3 py-1 text-xs font-bold text-primary-ink transition-[transform,opacity] duration-150 ease-out hover:opacity-85 active:scale-[0.97] motion-reduce:transition-none"
                        >
                            <span>{{ $chip['label'] }}</span>
                            <span aria-hidden="true" class="text-sm leading-none">&times;</span>
                            <span class="sr-only">Remove filter</span>
                        </a>
                    @endforeach

                    <a
                        href="{{ route('admin.audit-logs.index') }}"
                        class="inline-flex min-h-9 items-center px-2 text-xs font-bold text-ink-muted underline underline-offset-4 hover:text-ink"
                    >
                        Clear all
                    </a>
                </div>
            @endif

            {{-- Results bar --}}
            <div class="flex flex-wrap items-center justify-between gap-3 px-1">
                <p class="text-sm font-semibold tabular-nums text-ink-muted">
                    @if ($logs->total() > 0)
                        Showing
                        <span class="font-extrabold text-ink">{{ number_format($logs->firstItem()) }}</span>–<span class="font-extrabold text-ink">{{ number_format($logs->lastItem()) }}</span>
                        of
                        <span class="font-extrabold text-ink">{{ number_format($logs->total()) }}</span>
                        {{ $logs->total() === 1 ? 'record' : 'records' }}
                    @else
                        0 records found
                    @endif
                </p>

                @if ($logs->count() > 0)
                    <button
                        type="button"
                        @click="toggleAll()"
                        class="inline-flex min-h-10 items-center justify-center rounded-xl border border-line-strong bg-surface px-3.5 text-xs font-bold text-ink transition-[transform,background-color] duration-150 ease-out hover:bg-surface-2 active:scale-[0.97] motion-reduce:transition-none"
                        x-text="allExpanded ? 'Collapse all on page' : 'Expand all on page'"
                    >
                        Expand all on page
                    </button>
                @endif
            </div>

            {{-- Day-grouped timeline --}}
            <div x-ref="timeline" class="space-y-6">
                @forelse ($days as $dateKey => $entries)
                    @php
                        $dayDate = $entries->first()->created_at;
                        $dayPrefix = match (true) {
                            $dayDate->isToday() => 'Today · ',
                            $dayDate->isYesterday() => 'Yesterday · ',
                            default => '',
                        };
                    @endphp

                    <section class="space-y-2.5" aria-labelledby="audit-day-{{ $entries->first()->log_id }}">
                        <div class="flex items-center justify-between gap-3 px-1">
                            <h2
                                id="audit-day-{{ $entries->first()->log_id }}"
                                class="text-xs font-extrabold uppercase tracking-wider text-ink-muted"
                            >
                                {{ $dayPrefix }}{{ $dayDate->format('l, M j, Y') }}
                            </h2>

                            <span class="rounded-full border border-line bg-surface px-2.5 py-0.5 text-xs font-bold tabular-nums text-ink-muted">
                                {{ $entries->count() }} {{ $entries->count() === 1 ? 'event' : 'events' }}
                            </span>
                        </div>

                        <ol class="space-y-2">
                            @foreach ($entries as $log)
                                @php
                                    $tone = $actionTone($log->action);
                                    $categoryLabel = $targetTypes[$log->target_type] ?? class_basename($log->target_type);
                                    $actionTitle = str($log->action)->replace(['.', '_'], ' ')->headline()->toString();
                                    $changeCount = is_array($log->changes) ? count($log->changes) : 0;
                                    $dotClass = match ($tone) {
                                        'danger' => 'bg-danger-strong',
                                        'warning' => 'bg-warning-strong',
                                        'success' => 'bg-success-strong',
                                        default => 'bg-primary',
                                    };
                                @endphp

                                <li>
                                    <details
                                        data-audit-entry
                                        class="group overflow-hidden rounded-2xl border border-line bg-surface transition-[border-color] duration-150 hover:border-line-strong"
                                    >
                                        <summary class="flex cursor-pointer list-none items-start justify-between gap-3 px-4 py-3.5 sm:px-5">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="h-2.5 w-2.5 shrink-0 rounded-full {{ $dotClass }}" aria-hidden="true"></span>

                                                    <span class="text-sm font-extrabold text-ink">
                                                        {{ $actionTitle }}
                                                    </span>

                                                    <x-ui.badge :variant="$tone === 'info' ? 'neutral' : $tone">
                                                        {{ $categoryLabel }}
                                                    </x-ui.badge>

                                                    @if ($changeCount > 0)
                                                        <span class="rounded-md bg-surface-2 px-2 py-0.5 text-[11px] font-bold tabular-nums text-ink-muted">
                                                            {{ $changeCount }} {{ $changeCount === 1 ? 'field' : 'fields' }}
                                                        </span>
                                                    @endif
                                                </div>

                                                <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-ink-muted">
                                                    <span>
                                                        By <strong class="font-bold text-ink">{{ $log->actorDisplayName() }}</strong>
                                                    </span>

                                                    @if ($log->admin?->trashed())
                                                        <span class="font-bold text-danger-ink">· Deleted admin</span>
                                                    @endif

                                                    @if ($log->reason)
                                                        <span class="hidden sm:inline" aria-hidden="true">·</span>
                                                        <span class="line-clamp-1 max-w-2xl">{{ $log->reason }}</span>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="flex shrink-0 items-center gap-2 pt-0.5">
                                                <time
                                                    datetime="{{ $log->created_at->toIso8601String() }}"
                                                    class="text-xs font-bold tabular-nums text-ink-muted"
                                                >
                                                    {{ $log->created_at->format('g:i A') }}
                                                </time>

                                                <svg
                                                    class="h-4 w-4 text-ink-muted transition-transform duration-150 ease-out group-open:rotate-180 motion-reduce:transition-none"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                    aria-hidden="true"
                                                >
                                                    <path fill-rule="evenodd" d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" />
                                                </svg>
                                            </div>
                                        </summary>

                                        <div class="space-y-4 border-t border-line bg-surface-2/35 px-4 py-4 text-sm sm:px-5">
                                            @if ($log->reason)
                                                <div class="rounded-xl border border-line bg-surface px-3.5 py-2.5">
                                                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-ink-muted">
                                                        Recorded reason
                                                    </p>
                                                    <p class="mt-1 break-words text-sm text-ink">
                                                        {{ $log->reason }}
                                                    </p>
                                                </div>
                                            @endif

                                            @if ($log->changes)
                                                <div>
                                                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-ink-muted">
                                                        What changed
                                                    </p>

                                                    <dl class="mt-2 grid gap-2.5 sm:grid-cols-2">
                                                        @foreach ($log->changes as $field => $change)
                                                            <div class="min-w-0 rounded-xl border border-line bg-surface p-3">
                                                                <dt class="text-xs font-extrabold text-ink">
                                                                    {{ str((string) $field)->replace('_', ' ')->title()->toString() }}
                                                                </dt>

                                                                <dd class="mt-2 flex flex-wrap items-center gap-1.5 text-xs">
                                                                    <span class="rounded-lg bg-surface-2 px-2 py-1 break-all text-ink-muted line-through decoration-ink-muted/60">
                                                                        {{ $formatValue($change['old'] ?? null) }}
                                                                    </span>

                                                                    <span aria-hidden="true" class="font-bold text-ink-muted">&rarr;</span>
                                                                    <span class="sr-only"> changed to </span>

                                                                    <span class="rounded-lg bg-primary-tint px-2 py-1 font-bold break-all text-primary-ink">
                                                                        {{ $formatValue($change['new'] ?? null) }}
                                                                    </span>
                                                                </dd>
                                                            </div>
                                                        @endforeach
                                                    </dl>
                                                </div>
                                            @else
                                                <p class="text-xs text-ink-muted">
                                                    No field-level changes recorded for this event.
                                                </p>
                                            @endif

                                            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-3 text-xs">
                                                <div class="flex flex-wrap items-center gap-2 font-mono text-ink-muted">
                                                    <span>{{ $log->action }}</span>
                                                    <span aria-hidden="true">&middot;</span>
                                                    <span class="break-all">{{ $log->target_id }}</span>
                                                    <button
                                                        type="button"
                                                        @click="copyId(@js($log->target_id))"
                                                        class="inline-flex min-h-8 items-center rounded-lg border border-line-strong bg-surface px-2 py-0.5 font-sans text-[11px] font-bold text-ink transition-[transform,background-color] duration-150 ease-out hover:bg-surface-2 active:scale-[0.97] motion-reduce:transition-none"
                                                        x-text="copiedId === @js($log->target_id) ? 'Copied' : 'Copy ID'"
                                                    >
                                                        Copy ID
                                                    </button>
                                                </div>

                                                <div class="flex flex-wrap items-center gap-3">
                                                    <span class="tabular-nums text-ink-muted">
                                                        {{ $log->created_at->format('M j, Y g:i:s A') }}
                                                    </span>

                                                    @if (isset($targetLinks[$log->log_id]))
                                                        <a
                                                            href="{{ $targetLinks[$log->log_id] }}"
                                                            class="inline-flex min-h-9 items-center font-bold text-primary-ink underline decoration-primary/40 underline-offset-4 hover:decoration-primary"
                                                        >
                                                            Open record
                                                        </a>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </details>
                                </li>
                            @endforeach
                        </ol>
                    </section>
                @empty
                    <div class="rounded-3xl border border-line bg-surface p-8 text-center">
                        <p class="text-sm font-bold text-ink">
                            No audit records match these filters.
                        </p>

                        @if ($activeFilterCount > 0)
                            <p class="mt-1 text-xs text-ink-muted">
                                Try widening the timeframe or clearing one of your active filters.
                            </p>
                            <a
                                href="{{ route('admin.audit-logs.index') }}"
                                class="mt-4 inline-flex min-h-11 items-center justify-center rounded-xl border border-line-strong bg-surface px-4 text-sm font-bold text-ink hover:bg-surface-2"
                            >
                                Reset all filters
                            </a>
                        @endif
                    </div>
                @endforelse
            </div>

            <x-admin.pager :paginator="$logs" label="Audit history" />
        </div>
    </div>
</x-app-layout>
