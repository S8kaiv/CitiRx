@php
    $groupedLevels = $levels->groupBy(fn ($level) => $level->tier->tier_name ?? 'Standard');
    $totalXp = (int) $user->total_xp;

    $tierIcons = [
        'Beginner' => '🥉',
        'Intermediate' => '🥈',
        'Advanced' => '🥇',
        'Board Ready' => '👑',
    ];
@endphp

<div class="space-y-3">
    <div>
        <h3 class="font-display text-xl font-black text-ink">
            Milestone Trophy Road
        </h3>

        <p class="text-xs font-medium text-muted-ink">
            Climb through each professional competency tier by earning practice XP.
        </p>
    </div>

    @foreach ($groupedLevels as $tierName => $tierLevels)
        @php
            $reachedCount = $tierLevels->filter(
                fn ($level) => (int) $level->min_xp <= $totalXp
            )->count();

            $tierComplete = $reachedCount === $tierLevels->count();

            $expandedByDefault = $tierLevels->contains(
                fn ($level) => (int) $level->level_number === (int) $currentLevel?->level_number
            );

            $panelId = 'level-tier-'.$tierLevels->first()->level_number;
        @endphp

        <div
            x-data="{ expanded: @js($expandedByDefault) }"
            class="rounded-xl border border-line bg-surface"
        >
            <h4 class="font-display text-base font-extrabold text-ink">
                <button
                    type="button"
                    x-on:click="expanded = !expanded"
                    x-bind:aria-expanded="expanded ? 'true' : 'false'"
                    aria-expanded="{{ $expandedByDefault ? 'true' : 'false' }}"
                    aria-controls="{{ $panelId }}"
                    class="flex min-h-14 w-full items-center justify-between gap-3 rounded-xl px-4 py-2.5 text-left transition-colors hover:bg-surface-2 focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary sm:px-5"
                >
                    <span class="flex min-w-0 items-center gap-2.5">
                        <span class="text-xl" aria-hidden="true">
                            {{ $tierIcons[$tierName] ?? '⭐' }}
                        </span>

                        <span>{{ $tierName }}</span>
                    </span>

                    <span class="flex shrink-0 items-center gap-3 sm:gap-4">
                        <span x-cloak x-show="!expanded" class="flex items-center gap-2">
                            <span aria-hidden="true" class="flex items-center gap-1">
                                @foreach ($tierLevels as $level)
                                    <span @class([
                                        'h-1.5 w-3 rounded-full sm:w-4',
                                        'bg-primary' => (int) $level->min_xp <= $totalXp,
                                        'bg-line' => (int) $level->min_xp > $totalXp,
                                    ])></span>
                                @endforeach
                            </span>

                            <span @class([
                                'whitespace-nowrap text-xs font-semibold tabular-nums',
                                'text-primary-ink' => $tierComplete,
                                'text-ink-muted' => ! $tierComplete,
                            ])>
                                {{ $tierComplete ? 'Complete' : $reachedCount.' of '.$tierLevels->count().' reached' }}
                            </span>
                        </span>

                        <span
                            aria-hidden="true"
                            x-bind:class="expanded ? 'rotate-[225deg]' : 'rotate-45'"
                            class="h-2.5 w-2.5 shrink-0 border-b-2 border-r-2 border-ink-muted"
                        ></span>
                    </span>
                </button>
            </h4>

            <div
                id="{{ $panelId }}"
                x-show="expanded"
                @unless ($expandedByDefault) x-cloak @endunless
                class="border-t border-line px-4 py-4 sm:px-5"
            >
                <div class="relative space-y-4 pl-2">
                    <div
                        aria-hidden="true"
                        class="absolute bottom-6 left-8 top-6 z-0 w-1.5 -translate-x-1/2 rounded-full bg-slate-200"
                    ></div>

                    @foreach ($tierLevels as $level)
                        @php
                            $isCurrent = (int) $level->level_number === (int) $currentLevel?->level_number;
                            $isReached = (int) $level->min_xp <= $totalXp;
                        @endphp

                        <div class="relative z-10 flex items-center gap-4">
                            @if ($isCurrent)
                                <div
                                    aria-hidden="true"
                                    style="--lip: rgb(var(--color-primary-lip));"
                                    class="btn-press flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border-2 border-b-4 border-primary/50 bg-primary text-white shadow-md ring-4 ring-primary/20"
                                >
                                    <span class="font-display text-base font-black">🎯</span>
                                </div>
                            @elseif ($isReached)
                                <div
                                    aria-hidden="true"
                                    style="--lip: rgb(var(--color-success-strong));"
                                    class="btn-press flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border-2 border-b-4 border-success-strong/50 bg-success-tint text-success-ink shadow-xs"
                                >
                                    <span class="font-display text-base font-black">✓</span>
                                </div>
                            @else
                                <div
                                    aria-hidden="true"
                                    class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl border-2 border-b-4 border-slate-300 bg-slate-100 text-slate-400 shadow-xs"
                                >
                                    <span class="text-sm">🔒</span>
                                </div>
                            @endif

                            <div @class([
                                'flex flex-1 flex-col justify-between gap-2.5 rounded-2xl p-3.5 transition-all sm:flex-row sm:items-center sm:p-4',
                                'border-2 border-b-4 border-primary/40 bg-primary-tint shadow-xs ring-1 ring-primary/20' => $isCurrent,
                                'border-2 border-b-4 border-success-strong/40 bg-success-tint' => $isReached && ! $isCurrent,
                                'border-2 border-b-4 border-line bg-surface' => ! $isReached,
                            ])>
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h5 class="font-display text-sm font-black leading-none text-ink sm:text-base">
                                            Level {{ $level->level_number }}
                                        </h5>

                                        @if ($isCurrent)
                                            <span
                                                class="rounded-full bg-primary px-2 py-0.5 font-display text-[9px] font-black uppercase tracking-wider text-white shadow-xs sm:text-[10px]"
                                            >
                                                Active Standing
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <div class="self-start sm:self-auto">
                                    <span @class([
                                        'inline-flex items-center rounded-xl border px-2.5 py-1 font-display text-xs font-extrabold shadow-2xs',
                                        'border-primary/40 bg-surface text-primary-ink' => $isCurrent,
                                        'border-success-strong/40 bg-surface text-success-ink' => $isReached && ! $isCurrent,
                                        'border-line-strong bg-surface text-ink-muted' => ! $isReached,
                                    ])>
                                        {{ number_format((int) $level->min_xp) }} XP
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    @endforeach
</div>

<div class="flex flex-wrap items-center gap-x-5 gap-y-2 border-t border-line pt-4">
    <x-ui.button :href="route('practice.intro')">
        Earn more XP
    </x-ui.button>

    <a
        href="{{ route('dashboard') }}"
        class="inline-flex min-h-11 items-center text-sm font-semibold text-ink-muted underline-offset-4 hover:text-ink hover:underline"
    >
        Back to dashboard
    </a>
</div>
