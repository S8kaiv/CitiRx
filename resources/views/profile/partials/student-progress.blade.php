<x-ui.card id="level-progression" class="scroll-mt-24">
    <details class="group" @if (request()->boolean('progress')) open @endif>
        <summary
            class="block cursor-pointer list-none rounded-xl focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary [&::-webkit-details-marker]:hidden"
        >
            <span class="sr-only">Level Progression</span>

            <span class="flex items-start gap-4 sm:gap-5">
                <span
                    aria-hidden="true"
                    class="grid h-14 w-14 shrink-0 place-items-center rounded-xl border-2 border-b-4 border-amber-400 bg-gold-tint text-2xl shadow-sm sm:h-16 sm:w-16"
                >
                    🛡️
                </span>

                <span class="min-w-0 flex-1">
                    <span class="rounded-full border border-amber-400/40 bg-gold-tint px-2.5 py-0.5 font-display text-[11px] font-extrabold uppercase tracking-wider text-gold-ink">
                        {{ $tierDisplayName }} Tier
                    </span>

                    <span class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span class="font-display text-3xl font-black leading-none tracking-tight text-ink sm:text-4xl">
                            Level {{ $levelNumber }}
                        </span>

                        <span class="rounded-xl border-2 border-amber-400/40 bg-gold-tint px-2.5 py-1 font-mono text-xs font-black text-gold-ink">
                            {{ number_format($xp) }} XP
                        </span>
                    </span>
                </span>

                <span
                    aria-hidden="true"
                    class="mr-1 mt-3 h-2.5 w-2.5 shrink-0 rotate-45 border-b-2 border-r-2 border-ink-muted group-open:rotate-[225deg]"
                ></span>
            </span>

            @if ($nextLevel)
                <span class="mt-5 block space-y-2 border-t border-amber-400/40 pt-4">
                    <span class="flex justify-between gap-3 font-display text-xs font-extrabold uppercase tracking-wider">
                        <span class="text-ink-muted">Level {{ $levelNumber }}</span>
                        <span class="text-primary-ink">Level {{ $nextLevel->level_number }}</span>
                    </span>

                    <span
                        aria-hidden="true"
                        class="block h-4 overflow-hidden rounded-full border border-line-strong bg-surface-2 p-px"
                    >
                        <span
                            class="block h-full rounded-full bg-primary"
                            style="width: {{ $progressPercent }}%"
                        ></span>
                    </span>

                    <span class="flex justify-between gap-3 text-xs font-semibold text-ink-muted">
                        <span>
                            {{ number_format($xpToNext) }} XP needed for Level {{ $nextLevel->level_number }}
                        </span>

                        <span class="shrink-0 font-extrabold tabular-nums text-ink">
                            <span class="sr-only">Progress to next level: </span>
                            {{ number_format($progressPercent, 1) }}%
                        </span>
                    </span>
                </span>
            @elseif ($currentLevel)
                <span class="mt-5 block border-t border-amber-400/40 pt-4 text-sm font-semibold text-ink-muted">
                    Maximum level reached.
                </span>
            @endif
        </summary>

        <div class="mt-4 space-y-5 border-t border-line pt-5">
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
                <p class="font-semibold text-ink">
                    {{ $streak }} {{ $streak === 1 ? 'day' : 'days' }} on your current streak
                </p>

                @if ($user->is_diagnostic_completed)
                    <a
                        href="{{ route('readiness.show') }}"
                        class="font-bold text-primary-ink underline-offset-4 hover:underline"
                    >
                        @if ($user->predicted_readiness_pct !== null)
                            PhLE readiness {{ number_format((float) $user->predicted_readiness_pct, 1) }}%

                            @if (isset($readinessLabels[$readinessBand]))
                                <span class="text-ink-muted">· {{ $readinessLabels[$readinessBand] }}</span>
                            @endif
                        @else
                            Readiness report
                        @endif
                    </a>
                @endif
            </div>

            @if ($levels->isNotEmpty())
                @include('progress.index')
            @endif
        </div>
    </details>
</x-ui.card>

<x-ui.card id="badges" class="space-y-4">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <h2 class="font-display text-lg font-black text-ink">Badges</h2>

        <span class="rounded-full border border-line bg-surface-2 px-3 py-1 text-xs font-bold text-ink-muted">
            {{ $earnedBadges->count() }} unlocked
        </span>
    </div>

    @if ($earnedBadges->isEmpty())
        <p class="text-sm font-medium text-ink-muted">Your earned badges will appear here.</p>
    @else
        <ul class="grid gap-3 sm:grid-cols-2">
            @foreach ($earnedBadges as $badge)
                <li class="flex min-w-0 items-start gap-3 rounded-xl border border-line bg-surface-2 p-3">
                    <span class="grid h-9 w-9 shrink-0 place-items-center rounded-lg bg-primary-tint text-primary-ink">
                        <x-admin.icon name="badges" class="h-5 w-5" />
                    </span>

                    <div class="min-w-0">
                        <p class="break-words text-sm font-bold text-ink">
                            {{ $badge->badge_name }}
                        </p>

                        <p class="mt-0.5 break-words text-xs text-ink-muted">
                            {{ $badge->description }}
                        </p>
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    <a
        href="{{ route('badges.index') }}"
        class="inline-flex min-h-11 items-center text-sm font-bold text-primary-ink underline-offset-4 hover:underline"
    >
        View badge collection
    </a>
</x-ui.card>
