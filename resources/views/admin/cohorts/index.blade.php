<x-app-layout surface="admin">
    <x-slot name="header">
        <x-admin.page-header title="Cohorts">
            <x-slot:actions>
                <x-ui.button variant="secondary"
                    :href="route('admin.users.index', ['assign' => 1, 'no_cohort' => 1])">
                    Assign students
                </x-ui.button>

                <x-ui.button :href="route('admin.cohorts.create')">
                    Create cohort
                </x-ui.button>
            </x-slot:actions>
        </x-admin.page-header>
    </x-slot>

    @php
        $windowLabels = [
            'open' => 'Open now',
            'scheduled' => 'Scheduled',
            'unscheduled' => 'Not scheduled',
            'ended' => 'Ended',
        ];

        $hasFilters = $filters['q'] !== ''
            || $filters['academic_year'] !== ''
            || $filters['window'] !== ''
            || $filters['status'] !== 'active';

        $scopeLinks = [
            [
                'label' => 'Active',
                'selected' => $filters['status'] === 'active' && $filters['window'] === '',
                'params' => ['status' => 'active', 'window' => null],
            ],
            [
                'label' => 'Mock Board open',
                'selected' => $filters['window'] === 'open',
                'params' => ['status' => 'active', 'window' => 'open'],
            ],
            [
                'label' => 'Needs schedule',
                'selected' => $filters['window'] === 'unscheduled',
                'params' => ['status' => 'active', 'window' => 'unscheduled'],
            ],
            [
                'label' => 'Archived',
                'selected' => $filters['status'] === 'archived',
                'params' => ['status' => 'archived', 'window' => null],
            ],
            [
                'label' => 'All',
                'selected' => $filters['status'] === 'all' && $filters['window'] === '',
                'params' => ['status' => 'all', 'window' => null],
            ],
        ];

        $activeChips = array_values(array_filter([
            $filters['q'] !== '' ? [
                'label' => 'Search: “'.$filters['q'].'”',
                'url' => route('admin.cohorts.index', [...$filters, 'q' => null]),
            ] : null,
            $filters['academic_year'] !== '' ? [
                'label' => 'Year: '.$filters['academic_year'],
                'url' => route('admin.cohorts.index', [...$filters, 'academic_year' => null]),
            ] : null,
            $filters['window'] !== '' ? [
                'label' => 'Mock Board: '.($windowLabels[$filters['window']] ?? ucfirst($filters['window'])),
                'url' => route('admin.cohorts.index', [...$filters, 'window' => null]),
            ] : null,
            $filters['status'] !== 'active' ? [
                'label' => 'Status: '.ucfirst($filters['status']),
                'url' => route('admin.cohorts.index', [...$filters, 'status' => 'active']),
            ] : null,
        ]));

        $summaryCards = [
            [
                'label' => 'Active cohorts',
                'total' => $summary['active'],
                'hint' => 'Currently running',
                'url' => route('admin.cohorts.index', ['status' => 'active']),
                'tone' => 'neutral',
            ],
            [
                'label' => 'Mock Board open',
                'total' => $summary['window_open'],
                'hint' => 'Open right now',
                'url' => route('admin.cohorts.index', ['window' => 'open']),
                'tone' => $summary['window_open'] > 0 ? 'success' : 'neutral',
            ],
            [
                'label' => 'Mock Board scheduled',
                'total' => $summary['window_scheduled'],
                'hint' => 'Upcoming windows',
                'url' => route('admin.cohorts.index', ['window' => 'scheduled']),
                'tone' => 'neutral',
            ],
            [
                'label' => 'Archived cohorts',
                'total' => $summary['archived'],
                'hint' => 'Past batches',
                'url' => route('admin.cohorts.index', ['status' => 'archived']),
                'tone' => 'neutral',
            ],
        ];
    @endphp

    <div class="admin-surface py-6 sm:pb-8">
        <div class="mx-auto max-w-7xl space-y-5 px-4 sm:px-6 lg:px-8">
            <x-admin.flash />

            {{-- Clickable summary strip --}}
            <dl class="grid grid-cols-2 gap-3 lg:grid-cols-4">
                @foreach ($summaryCards as $card)
                    <a href="{{ $card['url'] }}"
                        class="group block min-w-0 rounded-2xl border border-line bg-surface px-4 py-3.5 transition-[background-color,border-color,transform] duration-150 ease-out hover:border-primary/40 hover:bg-surface-2/60 active:scale-[0.985] motion-reduce:transform-none sm:px-5">
                        <div class="flex items-start justify-between gap-2">
                            <dt class="text-xs font-bold uppercase tracking-wider text-ink-muted transition-colors duration-150 group-hover:text-ink">
                                {{ $card['label'] }}
                            </dt>
                            <x-admin.icon name="arrow" class="mt-0.5 h-3.5 w-3.5 shrink-0 text-ink-muted transition-colors duration-150 group-hover:text-primary-ink" />
                        </div>
                        <dd class="mt-1 font-display text-2xl font-extrabold tabular-nums {{ $card['tone'] === 'success' ? 'text-success-ink' : 'text-ink' }}">
                            {{ number_format($card['total']) }}
                        </dd>
                        <dd class="mt-0.5 text-xs text-ink-muted">
                            {{ $card['hint'] }}
                        </dd>
                    </a>
                @endforeach
            </dl>

            <section aria-labelledby="cohorts-heading" class="space-y-4">
                <div class="flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="cohorts-heading" class="font-display text-lg font-extrabold text-ink">
                        Cohort directory
                    </h2>

                    <p class="text-sm font-medium tabular-nums text-ink-muted">
                        {{ number_format($cohorts->total()) }}
                        {{ str('cohort')->plural($cohorts->total()) }}
                        @if ($hasFilters)
                            matching filters
                        @endif
                    </p>
                </div>

                {{-- Search & filter bar --}}
                <form method="GET" action="{{ route('admin.cohorts.index') }}"
                    class="space-y-4 rounded-2xl border border-line bg-surface p-4 sm:p-5">
                    @if ($filters['status'] !== 'active')
                        <input type="hidden" name="status" value="{{ $filters['status'] }}">
                    @endif

                    <nav aria-label="Quick cohort views" class="flex flex-wrap gap-1.5 border-b border-line pb-3">
                        @foreach ($scopeLinks as $scope)
                            <a href="{{ route('admin.cohorts.index', [...$filters, ...$scope['params']]) }}"
                                @if ($scope['selected']) aria-current="page" @endif
                                class="inline-flex min-h-11 items-center justify-center rounded-xl px-3.5 py-2 text-sm font-bold transition-[background-color,color,transform] duration-150 ease-out active:scale-[0.98] motion-reduce:transform-none
                                    {{ $scope['selected']
                                        ? 'border border-primary/30 bg-primary-tint text-primary-ink'
                                        : 'border border-transparent text-ink-muted hover:bg-surface-2 hover:text-ink' }}">
                                {{ $scope['label'] }}
                            </a>
                        @endforeach
                    </nav>

                    <div class="grid items-end gap-3 md:grid-cols-[minmax(0,2fr)_minmax(0,1fr)_minmax(0,1fr)_auto]">
                        <div class="min-w-0">
                            <x-ui.field id="cohorts-search" name="q" type="search" label="Find a cohort"
                                :value="$filters['q']" maxlength="100" placeholder="Type a batch name or academic year…" />
                        </div>

                        <div class="min-w-0 space-y-1.5">
                            <label for="cohorts-year" class="block text-sm font-bold text-ink">Academic year</label>
                            <select id="cohorts-year" name="academic_year" class="ui-field-control">
                                <option value="">All years</option>
                                @foreach ($academicYears as $year)
                                    <option value="{{ $year }}" @selected($filters['academic_year'] === $year)>
                                        {{ $year }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="min-w-0 space-y-1.5">
                            <label for="cohorts-window" class="block text-sm font-bold text-ink">Mock Board (Form B)</label>
                            <select id="cohorts-window" name="window" class="ui-field-control">
                                <option value="">Any schedule</option>
                                @foreach ($windowLabels as $value => $label)
                                    <option value="{{ $value }}" @selected($filters['window'] === $value)>
                                        {{ $label }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <x-ui.button type="submit" class="min-h-11 w-full md:w-auto">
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

                            <a href="{{ route('admin.cohorts.index') }}"
                                class="ml-auto inline-flex min-h-9 items-center text-xs font-bold text-primary-ink underline underline-offset-4 hover:text-primary">
                                Clear all
                            </a>
                        </div>
                    @endif
                </form>

                {{-- Paginated cohort list --}}
                @if ($cohorts->isEmpty())
                    <div class="rounded-2xl border border-line bg-surface p-8 text-center">
                        <p class="font-display text-base font-extrabold text-ink">
                            {{ $hasFilters ? 'No cohorts match your filters' : 'No active cohorts yet' }}
                        </p>
                        <p class="mt-1 text-sm text-ink-muted">
                            {{ $hasFilters
                                ? 'Try a different search term or clear one of the active filters above.'
                                : 'Create a cohort to group students and faculty by batch and schedule their Mock Board (Form B) window.' }}
                        </p>

                        <div class="mt-4">
                            @if ($hasFilters)
                                <x-ui.button variant="secondary" :href="route('admin.cohorts.index')">
                                    Clear all filters
                                </x-ui.button>
                            @else
                                <x-ui.button :href="route('admin.cohorts.create')">
                                    Create your first cohort
                                </x-ui.button>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="overflow-hidden rounded-2xl border border-line bg-surface">
                        @if ($cohorts->hasPages())
                            <div class="border-b border-line">
                                <x-admin.pager :paginator="$cohorts" label="Cohorts at top" />
                            </div>
                        @endif

                        <ul class="divide-y divide-line">
                            @foreach ($cohorts as $cohort)
                                @php
                                    $window = $cohort->postTestWindowStatus();
                                    $isArchived = $cohort->archived_at !== null;
                                    $windowLabel = match ($window) {
                                        'open' => 'Mock Board open',
                                        'scheduled' => 'Scheduled',
                                        'ended' => 'Ended',
                                        'archived' => 'Archived',
                                        default => 'Not scheduled',
                                    };
                                    $windowVariant = match ($window) {
                                        'open' => 'success',
                                        'scheduled' => 'info',
                                        default => 'neutral',
                                    };
                                @endphp

                                <li class="grid grid-cols-[minmax(0,1fr)_auto] items-start gap-x-4 gap-y-2.5 px-4 py-3.5 transition-colors duration-150 ease-out hover:bg-surface-2/40
                                    md:grid-cols-[minmax(0,1.7fr)_minmax(0,0.9fr)_minmax(0,1.2fr)_auto] md:items-center md:py-4">
                                    {{-- Cohort name & year --}}
                                    <div class="col-start-1 row-start-1 min-w-0">
                                        <p class="text-xs font-bold uppercase tracking-wider text-ink-muted">
                                            {{ $cohort->academic_year }}
                                        </p>
                                        <h3 class="mt-0.5 break-words font-display text-base font-extrabold leading-snug text-ink">
                                            {{ $cohort->cohort_name }}
                                        </h3>
                                        @if (! $isArchived && $cohort->students_count === 0)
                                            <p class="mt-1 text-xs font-semibold text-warning-ink">
                                                No students assigned yet
                                            </p>
                                        @endif
                                    </div>

                                    {{-- People counts --}}
                                    <div class="col-span-2 flex flex-wrap items-baseline gap-x-4 gap-y-1 text-sm tabular-nums md:col-span-1 md:block">
                                        <p class="font-semibold text-ink">
                                            {{ number_format($cohort->students_count) }}
                                            <span class="font-normal text-ink-muted">{{ str('student')->plural($cohort->students_count) }}</span>
                                        </p>
                                        <p class="text-xs text-ink-muted md:mt-0.5">
                                            {{ number_format($cohort->faculty_count) }} faculty
                                        </p>
                                    </div>

                                    {{-- Target PhLE & Mock Board schedule --}}
                                    <div class="col-span-2 space-y-1 text-xs md:col-span-1">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <x-ui.badge :variant="$windowVariant">
                                                {{ $windowLabel }}
                                            </x-ui.badge>

                                            @if ($cohort->post_test_opens_at && $cohort->post_test_closes_at && ! $isArchived)
                                                <span class="tabular-nums text-ink-muted">
                                                    {{ $cohort->post_test_opens_at->format('M j') }} – {{ $cohort->post_test_closes_at->format('M j, Y') }}
                                                </span>
                                            @endif
                                        </div>

                                        <p class="text-ink-muted">
                                            Target PhLE:
                                            <span class="font-semibold tabular-nums text-ink">
                                                {{ $cohort->target_phle_date?->format('M j, Y') ?? 'Not set' }}
                                            </span>
                                        </p>
                                    </div>

                                    {{-- Row actions --}}
                                    <div class="col-start-2 row-start-1 flex items-center justify-end gap-1.5 md:col-start-4">
                                        @unless ($isArchived)
                                            <x-ui.button variant="ghost"
                                                class="min-h-11 px-2.5"
                                                :href="route('admin.cohorts.edit', $cohort)"
                                                :aria-label="'Edit '.$cohort->cohort_name">
                                                Edit
                                            </x-ui.button>
                                        @endunless

                                        <x-ui.button variant="secondary"
                                            class="min-h-11 px-3.5 transition-[background-color,border-color,color,transform] duration-150 ease-out active:scale-[0.98] motion-reduce:transform-none"
                                            :href="route('admin.cohorts.show', $cohort)"
                                            :aria-label="'View cohort '.$cohort->cohort_name">
                                            Manage
                                        </x-ui.button>
                                    </div>
                                </li>
                            @endforeach
                        </ul>

                        <div class="border-t border-line">
                            <x-admin.pager :paginator="$cohorts" label="Cohorts" />
                        </div>
                    </div>
                @endif
            </section>
        </div>
    </div>
</x-app-layout>
