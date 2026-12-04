<x-app-layout>
    <x-slot name="header">
        <x-faculty.page-header title="Support History">
            <x-slot:actions>
                <x-ui.button variant="secondary" type="button" onclick="window.print()">
                    Print Log
                </x-ui.button>
                <x-ui.button :href="route('faculty.dashboard').'#assign-intervention'">
                    Send Support
                </x-ui.button>
            </x-slot:actions>
        </x-faculty.page-header>
    </x-slot>

    @php
        $statusTab = $statusFilter ?? request('status', 'open');
        $selectedType = $typeFilter ?? '';
        $searchTerm = $search ?? '';
        $hasExtraFilters = $selectedType !== '' || $searchTerm !== '';

        $totalCount = (int) ($counts['total'] ?? 0);
        $openCount = (int) ($counts['open'] ?? 0);
        $completedCount = (int) ($counts['completed'] ?? 0);
        $completionPct = $totalCount > 0 ? round(($completedCount / $totalCount) * 100) : 0;

        $statusTabs = [
            'open' => ['Open', $openCount],
            'completed' => ['Completed', $completedCount],
            'all' => ['All', $totalCount],
        ];
    @endphp

    <div>
        <div class="rx-faculty-workspace mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <x-ui.alert variant="success">
                    {{ session('status') }}
                </x-ui.alert>
            @endif

            {{-- 1. Compact Summary Strip --}}
            <dl class="grid grid-cols-3 gap-3 sm:gap-4" aria-label="Support summary">
                <div class="rounded-2xl border border-line bg-surface p-4">
                    <dt class="text-xs font-semibold text-ink-muted">Open Follow-Ups</dt>
                    <dd class="mt-1 font-display text-2xl font-extrabold tabular-nums text-warning-ink sm:text-3xl">
                        {{ number_format($openCount) }}
                    </dd>
                </div>

                <div class="rounded-2xl border border-line bg-surface p-4">
                    <dt class="text-xs font-semibold text-ink-muted">Completed</dt>
                    <dd class="mt-1 font-display text-2xl font-extrabold tabular-nums text-success-ink sm:text-3xl">
                        {{ number_format($completedCount) }}
                    </dd>
                </div>

                <div class="rounded-2xl border border-line bg-surface p-4">
                    <dt class="text-xs font-semibold text-ink-muted">Completion Rate</dt>
                    <dd class="mt-1 font-display text-2xl font-extrabold tabular-nums text-ink sm:text-3xl">
                        {{ $completionPct }}%
                    </dd>
                </div>
            </dl>

            {{-- 2. Filter Bar: 1-Click Status Tabs + Type + Search --}}
            <x-ui.card class="print:hidden">
                <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Filter by status">
                        @foreach ($statusTabs as $tabKey => [$tabLabel, $tabCount])
                            <a
                                href="{{ route('faculty.interventions.index', array_filter([
                                    'status' => $tabKey,
                                    'type' => $selectedType !== '' ? $selectedType : null,
                                    'search' => $searchTerm !== '' ? $searchTerm : null,
                                ])) }}"
                                class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border px-3.5 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none {{ $statusTab === $tabKey
                                    ? 'border-primary-strong bg-primary-tint text-primary-ink'
                                    : 'border-line bg-surface text-ink-muted hover:text-ink' }}"
                            >
                                <span>{{ $tabLabel }}</span>
                                <span class="tabular-nums opacity-75">({{ number_format($tabCount) }})</span>
                            </a>
                        @endforeach
                    </div>

                    <form
                        method="GET"
                        action="{{ route('faculty.interventions.index') }}"
                        class="flex flex-col gap-2 sm:flex-row sm:items-center"
                    >
                        <input type="hidden" name="status" value="{{ $statusTab }}">

                        <label for="intervention-type-filter" class="sr-only">Filter by support type</label>
                        <select
                            id="intervention-type-filter"
                            name="type"
                            onchange="this.form.submit()"
                            class="ui-field-control sm:w-40"
                        >
                            <option value="">All types</option>
                            @foreach ($interventionTypes as $value => $label)
                                <option value="{{ $value }}" @selected($selectedType === $value)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>

                        <div class="flex items-center gap-2">
                            <label for="intervention-search" class="sr-only">Search student name, ID, or note</label>
                            <input
                                id="intervention-search"
                                type="search"
                                name="search"
                                value="{{ $searchTerm }}"
                                placeholder="Search student, ID, or note..."
                                class="w-full rounded-xl border border-line-strong bg-surface px-3.5 py-2 text-sm text-ink placeholder:text-ink-muted sm:w-56"
                            />
                            <x-ui.button type="submit" variant="secondary">Search</x-ui.button>
                        </div>
                    </form>
                </div>

                @if ($hasExtraFilters)
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3 text-xs text-ink-muted">
                        <span>
                            Showing {{ number_format($interventions->total()) }} matching {{ \Illuminate\Support\Str::plural('record', $interventions->total()) }}.
                        </span>
                        <a
                            href="{{ route('faculty.interventions.index', ['status' => $statusTab]) }}"
                            class="font-bold text-primary-ink underline hover:no-underline"
                        >
                            Clear search &amp; type filter
                        </a>
                    </div>
                @endif
            </x-ui.card>

            {{-- 3. Intervention Cards --}}
            <div class="space-y-4">
                @forelse ($interventions as $intervention)
                    @php
                        $typeLabel = \App\Models\FacultyIntervention::TYPE_LABELS[$intervention->intervention_type]
                            ?? ucfirst(str_replace('_', ' ', $intervention->intervention_type));
                    @endphp
                    <x-ui.card class="rx-faculty-intervention">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0 flex-1 space-y-2.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-ui.badge variant="primary">{{ $typeLabel }}</x-ui.badge>

                                    <x-ui.badge :variant="$intervention->is_completed ? 'success' : 'warning'">
                                        {{ $intervention->is_completed ? 'Completed' : 'Open' }}
                                    </x-ui.badge>

                                    @if (! $intervention->is_completed && $intervention->assigned_at)
                                        <span class="text-xs text-ink-muted">
                                            Sent {{ $intervention->assigned_at->diffForHumans() }}
                                        </span>
                                    @endif
                                </div>

                                <div>
                                    <div class="flex flex-wrap items-baseline gap-2">
                                        <h2 class="font-display text-lg font-extrabold text-ink">
                                            @if ($intervention->targetUser)
                                                {{ $intervention->targetUser->fullName() }}
                                            @else
                                                Unavailable student
                                            @endif
                                        </h2>

                                        @if ($intervention->targetUser?->student_id)
                                            <span class="text-xs font-semibold tabular-nums text-ink-muted">
                                                {{ $intervention->targetUser->student_id }}
                                            </span>
                                        @endif
                                    </div>

                                    <p class="mt-0.5 text-sm text-ink-muted">
                                        @if ($intervention->domain)
                                            Domain {{ $intervention->domain->domain_number }} — {{ $intervention->domain->domain_name }}
                                        @else
                                            General PhLE support
                                        @endif

                                        @if ($intervention->competency)
                                            <span aria-hidden="true">·</span>
                                            {{ $intervention->competency->competency_code }} — {{ $intervention->competency->title }}
                                        @endif
                                    </p>
                                </div>

                                @if ($intervention->custom_message)
                                    <div class="rounded-xl bg-surface-2/70 px-4 py-3">
                                        <p class="whitespace-pre-line text-sm leading-relaxed text-ink">
                                            {{ $intervention->custom_message }}
                                        </p>
                                    </div>
                                @endif

                                <p class="text-xs leading-relaxed text-ink-muted">
                                    Assigned {{ $intervention->assigned_at->copy()->timezone('Asia/Manila')->format('M j, Y g:i A') }}
                                    @if ($intervention->completed_at)
                                        <span aria-hidden="true">·</span>
                                        Completed {{ $intervention->completed_at->copy()->timezone('Asia/Manila')->format('M j, Y g:i A') }}
                                    @endif
                                </p>
                            </div>

                            <div class="flex shrink-0 flex-col gap-2 sm:items-end print:hidden">
                                @if (! $intervention->is_completed)
                                    <form
                                        method="POST"
                                        action="{{ route('faculty.interventions.complete', ['intervention' => $intervention->intervention_id]) }}"
                                        class="w-full sm:w-auto"
                                        data-confirm="Mark this intervention complete?"
                                    >
                                        @csrf
                                        @method('PATCH')

                                        <x-ui.button type="submit" class="w-full sm:w-auto">
                                            Mark Complete
                                        </x-ui.button>
                                    </form>
                                @endif

                                @if ($intervention->targetUser && ! $intervention->targetUser->trashed())
                                    <x-ui.button
                                        variant="secondary"
                                        class="w-full sm:w-auto"
                                        :href="route('faculty.dashboard', ['student' => $intervention->targetUser->user_id]).'#assign-intervention'"
                                    >
                                        Send follow-up
                                    </x-ui.button>
                                @endif
                            </div>
                        </div>
                    </x-ui.card>
                @empty
                    <x-ui.card class="py-12 text-center">
                        @if ($hasExtraFilters)
                            <h2 class="font-display text-lg font-extrabold text-ink">
                                No matching support records
                            </h2>
                            <p class="mx-auto mt-2 max-w-md text-sm text-ink-muted">
                                Try clearing your search or switching to another status tab.
                            </p>
                            <x-ui.button
                                variant="secondary"
                                class="mt-5"
                                :href="route('faculty.interventions.index', ['status' => $statusTab])"
                            >
                                Clear Filters
                            </x-ui.button>
                        @elseif ($statusTab === 'open' && $completedCount > 0)
                            <span class="inline-flex rounded-full bg-success-tint px-3 py-1 text-xs font-bold text-success-ink">
                                All caught up
                            </span>
                            <h2 class="mt-3 font-display text-lg font-extrabold text-ink">
                                No open follow-ups right now
                            </h2>
                            <p class="mx-auto mt-1.5 max-w-md text-sm text-ink-muted">
                                You have completed {{ number_format($completedCount) }} {{ \Illuminate\Support\Str::plural('support plan', $completedCount) }} so far.
                            </p>
                            <div class="mt-5 flex flex-wrap justify-center gap-2.5">
                                <x-ui.button
                                    variant="secondary"
                                    :href="route('faculty.interventions.index', ['status' => 'completed'])"
                                >
                                    View Completed ({{ number_format($completedCount) }})
                                </x-ui.button>
                                <x-ui.button :href="route('faculty.dashboard').'#assign-intervention'">
                                    Send New Support
                                </x-ui.button>
                            </div>
                        @else
                            <h2 class="font-display text-lg font-extrabold text-ink">
                                No support plans yet
                            </h2>
                            <p class="mx-auto mt-2 max-w-md text-sm text-ink-muted">
                                Support plans and reminders you send to students will appear here so you can track follow-through.
                            </p>
                            <x-ui.button
                                class="mt-5"
                                :href="route('faculty.dashboard').'#assign-intervention'"
                            >
                                Send Your First Support Plan
                            </x-ui.button>
                        @endif
                    </x-ui.card>
                @endforelse
            </div>

            @if ($interventions->hasPages())
                <div class="print:hidden">
                    {{ $interventions->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
