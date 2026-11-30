<x-app-layout>
    <x-slot name="header">
        <x-ui.page-header title="Leaderboard"/>
    </x-slot>

    <div class="mx-auto max-w-7xl px-4 pb-8 pt-6 sm:px-6 lg:px-8">
        @if ($cohort === null)
            <section class="rounded-2xl border border-line bg-surface p-6 shadow-[0_5px_0_rgb(var(--color-line))]">
                <h2 class="font-display text-xl font-extrabold text-ink">No cohort assigned</h2>
                <p class="mt-2 text-sm text-ink-muted">Contact your administrator to be linked to your batch.</p>

                <x-ui.button variant="secondary" :href="route('dashboard')" class="mt-4">
                    Back to Dashboard
                </x-ui.button>
            </section>
        @else
            @php
                $rankGroups = $rows->groupBy('rank');
                $leaders = $rankGroups->get(1, collect());
                $leader = $leaders->first();
                $leaderXp = $leader['total_xp'] ?? 0;
                $spotlightTitle = $leaders->count() > 1 ? 'Joint leaders' : 'Cohort Leader';
                $initials = fn (string $name) => str($name)->explode(' ')->filter()->take(2)
                    ->map(fn (string $part) => mb_substr($part, 0, 1))->implode('');
            @endphp

            <div class="grid items-start gap-6 lg:grid-cols-5">
                <section aria-labelledby="cohort-heading" class="min-w-0 overflow-hidden rounded-2xl border border-line bg-surface lg:col-span-3 shadow-[0_5px_0_rgb(var(--color-line))]">
                    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-3 border-b border-line bg-surface px-4 py-4 sm:px-6">
                        <div class="min-w-0">
                            <h2 id="cohort-heading" class="break-words font-display text-lg font-extrabold text-ink sm:text-xl">
                                {{ $cohort->cohort_name }}
                            </h2>

                            <p class="mt-1 text-sm text-ink-muted">
                                {{ number_format($totalStudents) }}
                                {{ \Illuminate\Support\Str::plural('verified student', $totalStudents) }} ranked
                            </p>
                        </div>

                        @if ($currentRow !== null)
                            <div class="shrink-0 border-l border-line pl-3 sm:pl-5">
                                <p class="text-xs text-ink-muted">Your rank</p>

                                <p class="tabular-nums">
                                    <strong class="font-display text-xl text-primary-ink">#{{ $currentRank }}</strong>
                                    <span class="text-xs text-ink-muted">of {{ number_format($totalStudents) }}</span>
                                </p>

                                <a href="#your-row" class="mb-1 mt-1 inline-flex min-h-9 items-center rounded-lg border border-primary-ink/25 bg-primary-tint px-2 text-xs font-bold text-primary-ink shadow-[0_4px_0_rgb(var(--color-line-strong))] active:translate-y-[3px] active:shadow-[0_1px_0_rgb(var(--color-line-strong))] motion-safe:transition-[transform,box-shadow] motion-safe:duration-100">
                                    Find my row <span aria-hidden="true" class="ml-1">↓</span>
                                </a>
                            </div>
                        @endif
                    </div>

                    @if ($rankGroups->isEmpty())
                        <div class="px-4 py-6 sm:px-6">
                            <h3 class="font-display font-bold text-ink">No eligible students</h3>
                            <p class="mt-1 text-sm text-ink-muted">
                                No verified student accounts are currently available for this cohort.
                            </p>
                        </div>
                    @else
                        <table class="w-full text-left text-sm tabular-nums">
                            <caption class="sr-only">Cohort rankings by total XP</caption>

                            <thead class="bg-surface-2 text-xs font-bold uppercase tracking-wide text-ink-muted">
                                <tr>
                                    <th scope="col" class="w-14 px-2 py-3 text-center sm:w-20">Rank</th>
                                    <th scope="col" class="px-2 py-3 sm:px-4">Student</th>
                                    <th scope="col" class="hidden px-4 py-3 text-right sm:table-cell">Level</th>
                                    <th scope="col" class="whitespace-nowrap px-3 py-3 text-right sm:px-5">Total XP</th>
                                </tr>
                            </thead>

                            @foreach ($rankGroups as $rank => $group)
                                <tbody class="divide-y divide-line border-t border-line">
                                    @if ($group->count() > 1)
                                        <tr>
                                            <th colspan="4" scope="rowgroup" class="bg-surface-2 px-3 py-2 text-xs font-normal text-ink-muted sm:px-5">
                                                <strong class="text-ink">Shared rank #{{ $rank }}</strong>
                                                · {{ number_format($group->count()) }} students with equal XP
                                            </th>
                                        </tr>
                                    @endif

                                    @foreach ($group as $row)
                                        @php($isSelf = $row['user_id'] === ($currentRow['user_id'] ?? null))

                                        <tr
                                            @if ($isSelf) id="your-row" tabindex="-1" @endif
                                            @class([
                                                'scroll-mt-24 focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary-ink',
                                                'bg-primary-tint/60' => $isSelf,
                                            ])
                                        >
                                            <td @class([
                                                'border-l-[3px] px-1 py-3 text-center',
                                                'border-primary' => $isSelf,
                                                'border-transparent' => ! $isSelf,
                                            ])>
                                                <span @class([
                                                    'inline-flex rounded-md px-1.5 py-1 text-xs font-bold',
                                                    'bg-warning-tint text-warning-ink' => $rank === 1 && $leaderXp > 0,
                                                    'text-ink-muted' => $rank !== 1 || $leaderXp <= 0,
                                                ])>#{{ $rank }}</span>
                                            </td>

                                            <th scope="row" class="px-2 py-3 font-semibold text-ink sm:px-4">
                                                <span class="flex items-center gap-2">
                                                    <span aria-hidden="true" class="hidden h-8 w-8 shrink-0 place-items-center rounded-lg border border-line bg-surface-2 text-[10px] font-bold text-primary-ink min-[380px]:grid">
                                                        {{ $initials($row['display_name']) }}
                                                    </span>

                                                    <span class="min-w-0 break-words">
                                                        {{ $row['display_name'] }}

                                                        @if ($isSelf)
                                                            <span class="whitespace-nowrap rounded border border-primary-ink/25 px-1 text-[10px] text-primary-ink">(you)</span>
                                                        @endif

                                                        @if ($row['current_level'] !== null)
                                                            <span class="block text-xs font-normal text-ink-muted sm:hidden">
                                                                Level {{ $row['current_level'] }}
                                                            </span>
                                                        @endif
                                                    </span>
                                                </span>
                                            </th>

                                            <td class="hidden px-4 py-3 text-right text-ink-muted sm:table-cell">
                                                {{ $row['current_level'] ?? '—' }}
                                            </td>

                                            <td class="whitespace-nowrap px-3 py-3 text-right font-bold text-ink sm:px-5">
                                                {{ number_format($row['total_xp']) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            @endforeach
                        </table>

                        <p class="border-t border-line px-4 py-3 text-xs leading-5 text-ink-muted sm:px-6">
                            Students with equal XP share a rank. Rankings are informational and carry no rewards.
                        </p>
                    @endif
                </section>

                @if ($leader !== null)
                    <section
                        aria-labelledby="spotlight-title"
                        class="grid min-w-0 grid-cols-[minmax(0,1fr)_auto] items-center gap-3 rounded-[1.25rem] border border-line bg-surface p-4 shadow-[0_6px_0_rgb(var(--color-line))] sm:gap-5 sm:p-6 lg:col-span-2"
                    >
                        <div class="min-w-0">
                            @if ($leaderXp <= 0)
                                <h2 id="spotlight-title" class="font-display text-lg font-extrabold leading-tight text-ink">
                                    Rankings are just getting started
                                </h2>
                            @else
                                <h2 id="spotlight-title" class="text-sm font-bold text-warning-ink">
                                    {{ $spotlightTitle }}
                                </h2>

                                <div class="mt-2.5 flex items-center gap-3">
                                    @if ($leaders->count() === 1)
                                        <span
                                            aria-hidden="true"
                                            class="hidden h-10 w-10 shrink-0 place-items-center rounded-[0.625rem] border border-line-strong bg-surface-2 text-xs font-extrabold text-primary-ink shadow-[0_3px_0_rgb(var(--color-line))] xl:grid"
                                        >
                                            {{ $initials($leader['display_name']) }}
                                        </span>
                                    @endif

                                    <div class="min-w-0">
                                        <p class="break-words font-display text-2xl font-extrabold leading-tight tracking-tight text-ink sm:text-3xl">
                                            {{ $leaders->count() === 1 ? $leader['display_name'] : number_format($leaders->count()).' students tied for #1' }}
                                        </p>

                                        <p class="mt-1 text-sm tabular-nums text-ink-muted">
                                            <strong class="text-ink">{{ number_format($leaderXp) }}</strong>
                                            XP{{ $leaders->count() > 1 ? ' each' : '' }}
                                        </p>
                                    </div>
                                </div>
                            @endif
                        </div>

                        <div
                            aria-hidden="true"
                            class="grid h-[5.5rem] w-[4.75rem] place-items-center rounded-2xl border border-[#95703b] bg-warning-tint shadow-[0_5px_0_#745125] sm:h-[6.75rem] sm:w-28"
                        >
                            <div class="relative h-16 w-16 drop-shadow-[0_3px_0_#8f5e26]">
                                <span class="absolute left-1 top-3 h-[1.125rem] w-4 rounded-[5px_0_0_11px] border-[3px] border-[#e9ac57]"></span>
                                <span class="absolute right-1 top-3 h-[1.125rem] w-4 rounded-[0_5px_11px_0] border-[3px] border-[#e9ac57]"></span>
                                <span class="absolute left-7 top-9 h-4 w-2 bg-[#e8ae5e]"></span>
                                <span class="absolute inset-x-3.5 top-2 h-8 rounded-[4px_4px_14px_14px] bg-[#f3c371] shadow-[inset_-6px_0_#d79a49,inset_0_3px_#ffe4ae]"></span>
                                <span class="absolute bottom-2 left-[1.125rem] h-1.5 w-7 rounded-full bg-[#f3c371]"></span>
                            </div>
                        </div>
                    </section>
                @endif
            </div>
        @endif
    </div>
</x-app-layout>
