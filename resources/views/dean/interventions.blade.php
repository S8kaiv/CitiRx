<x-app-layout>
    @php
        $allCount = $openCount + $completedCount;
        $completionPct = $allCount > 0 ? round(($completedCount / $allCount) * 100) : 0;
    @endphp

    <x-slot name="header">
        <x-ui.page-header title="Interventions">
            <x-slot:actions>
                <x-ui.button :href="route('dean.dashboard').'#dean-assign-intervention'">Assign Support</x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        @if (session('status'))
            <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
        @endif

        <dl class="grid grid-cols-3 gap-3 sm:gap-4" aria-label="Intervention summary">
            <div class="rounded-2xl border border-line bg-surface p-4">
                <dt class="text-xs font-semibold text-ink-muted">Open Follow-Ups</dt>
                <dd class="mt-1 font-display text-2xl font-extrabold tabular-nums text-warning-ink sm:text-3xl">{{ number_format($openCount) }}</dd>
            </div>
            <div class="rounded-2xl border border-line bg-surface p-4">
                <dt class="text-xs font-semibold text-ink-muted">Completed</dt>
                <dd class="mt-1 font-display text-2xl font-extrabold tabular-nums text-success-ink sm:text-3xl">{{ number_format($completedCount) }}</dd>
            </div>
            <div class="rounded-2xl border border-line bg-surface p-4">
                <dt class="text-xs font-semibold text-ink-muted">Completion Rate</dt>
                <dd class="mt-1 font-display text-2xl font-extrabold tabular-nums text-ink sm:text-3xl">{{ $completionPct }}%</dd>
            </div>
        </dl>

        <x-ui.card :padded="false" class="overflow-hidden">
            <div class="border-b border-line p-4 sm:p-6">
                <form method="GET" action="{{ route('dean.interventions.index') }}" class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <input type="hidden" name="status" value="{{ $status }}">

                    <div class="flex flex-wrap items-center gap-1.5" role="group" aria-label="Intervention status">
                        @foreach (['open' => ['Open', $openCount], 'completed' => ['Completed', $completedCount], 'all' => ['All', $allCount]] as $tabKey => [$tabLabel, $tabCount])
                            <a
                                href="{{ route('dean.interventions.index', array_filter(['cohort_id' => $selectedCohortId, 'status' => $tabKey])) }}"
                                class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border px-3.5 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none {{ $status === $tabKey
                                    ? 'border-primary-strong bg-primary-tint text-primary-ink'
                                    : 'border-line bg-surface text-ink-muted hover:text-ink' }}"
                            >
                                <span>{{ $tabLabel }}</span>
                                @if (! filled($selectedCohortId))
                                    <span class="tabular-nums opacity-75">({{ number_format($tabCount) }})</span>
                                @endif
                            </a>
                        @endforeach
                    </div>

                    <div class="sm:w-64">
                        <label for="dean-interventions-cohort" class="sr-only">Filter by cohort</label>
                        <select id="dean-interventions-cohort" name="cohort_id" onchange="this.form.submit()" class="ui-field-control w-full">
                            <option value="">All cohorts</option>
                            @foreach ($cohorts as $cohort)
                                <option value="{{ $cohort->cohort_id }}" @selected($selectedCohortId === $cohort->cohort_id)>{{ $cohort->cohort_name }}</option>
                            @endforeach
                        </select>
                    </div>
                </form>
            </div>

            @if ($interventions->isEmpty())
                <div class="p-10 text-center">
                    <h2 class="font-display text-lg font-extrabold text-ink">
                        {{ $status === 'open' ? 'No open interventions right now' : 'No interventions match these filters' }}
                    </h2>
                    <p class="mx-auto mt-1.5 max-w-md text-sm text-ink-muted">Switch status tabs or assign a new support plan from the dashboard.</p>
                    <div class="mt-5 flex flex-wrap justify-center gap-2.5">
                        @if ($status === 'open')
                            <x-ui.button variant="secondary" :href="route('dean.interventions.index', array_filter(['cohort_id' => $selectedCohortId, 'status' => 'all']))">View all statuses</x-ui.button>
                        @endif
                        <x-ui.button :href="route('dean.dashboard').'#dean-assign-intervention'">Assign Support</x-ui.button>
                    </div>
                </div>
            @else
                <ul class="divide-y divide-line">
                    @foreach ($interventions as $item)
                        @php
                            $typeLabel = \App\Models\FacultyIntervention::TYPE_LABELS[$item->intervention_type]
                                ?? ucfirst(str_replace('_', ' ', $item->intervention_type));
                        @endphp
                        <li class="flex flex-col gap-4 p-4 sm:flex-row sm:items-start sm:justify-between sm:p-6">
                            <div class="min-w-0 flex-1 space-y-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-ui.badge variant="primary">{{ $typeLabel }}</x-ui.badge>
                                    <x-ui.badge :variant="$item->is_completed ? 'success' : 'warning'">{{ $item->is_completed ? 'Completed' : 'Open' }}</x-ui.badge>
                                    @if (! $item->is_completed && $item->assigned_at)
                                        <span class="text-xs text-ink-muted">Sent {{ $item->assigned_at->diffForHumans() }}</span>
                                    @endif
                                </div>

                                <div>
                                    <p class="font-display text-base font-extrabold text-ink">
                                        {{ $item->targetUser?->fullName() ?? 'Unavailable student' }}
                                        <span class="ml-1.5 text-xs font-semibold text-ink-muted">· {{ $item->targetUser?->cohort?->cohort_name ?? 'No cohort' }}</span>
                                    </p>
                                    <p class="mt-0.5 text-xs text-ink-muted sm:text-sm">
                                        Assigned to <strong class="font-semibold text-ink">{{ $item->faculty?->fullName() ?? 'Unavailable faculty' }}</strong>
                                        · {{ $item->domain?->domain_name ?? 'Unknown domain' }}
                                        @if ($item->competency) · {{ $item->competency->competency_code }} {{ $item->competency->title }} @endif
                                    </p>
                                </div>

                                @if (filled($item->custom_message))
                                    <p class="rounded-xl bg-surface-2/70 px-3.5 py-2.5 whitespace-pre-line text-sm leading-relaxed text-ink">{{ $item->custom_message }}</p>
                                @endif

                                <p class="text-xs text-ink-muted">
                                    @if ($item->assigned_at) Assigned {{ $item->assigned_at->copy()->timezone('Asia/Manila')->format('M j, Y g:i A') }} @endif
                                    @if ($item->completed_at) · Completed {{ $item->completed_at->copy()->timezone('Asia/Manila')->format('M j, Y g:i A') }} @endif
                                </p>
                            </div>

                            <div class="flex shrink-0 flex-col gap-2 sm:items-end">
                                @unless ($item->is_completed)
                                    <form method="POST" action="{{ route('dean.interventions.complete', ['intervention' => $item->intervention_id]) }}" data-confirm="Mark this intervention complete?" class="w-full sm:w-auto">
                                        @csrf
                                        @method('PATCH')
                                        <x-ui.button type="submit" class="w-full sm:w-auto">Mark complete</x-ui.button>
                                    </form>
                                @endunless

                                @if ($item->targetUser && ! $item->targetUser->trashed())
                                    <x-ui.button variant="secondary" class="w-full sm:w-auto" :href="route('dean.students.show', $item->targetUser)">View student</x-ui.button>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif

            @if ($interventions->hasPages())
                <div class="border-t border-line px-4 py-4 sm:px-6">{{ $interventions->links() }}</div>
            @endif
        </x-ui.card>
    </div>
</x-app-layout>
