<x-app-layout>
    <x-slot name="header">
        <x-ui.page-header :title="$competency->title" :description="$domain->domain_name" />
    </x-slot>

    <div class="mx-auto max-w-3xl space-y-4 px-4 py-6 sm:px-6">
        <nav aria-label="Breadcrumb">
            <x-ui.button variant="ghost" :href="route('flashcards.domain', $domain)">
                <x-admin.icon name="arrow" class="h-4 w-4 rotate-180" />
                Back to subjects
            </x-ui.button>
        </nav>

        <section aria-label="Flashcard review" class="space-y-5 rounded-3xl border border-line bg-surface p-4 sm:p-6 shadow-[0_5px_0_rgb(var(--color-line))]">
            @if ($card)
                <div class="flex flex-wrap items-end justify-between gap-x-6 gap-y-4">
                    <div class="min-w-0 flex-1 basis-full space-y-2 sm:basis-48">
                        <p class="text-sm font-bold tabular-nums text-ink">
                            Card {{ $position }} of {{ $cardCount }}
                        </p>
                        <x-ui.progress :value="$position / $cardCount * 100" aria-hidden="true" />
                    </div>

                    @if ($cardCount > 1)
                        <form method="GET" action="{{ request()->url() }}" x-data
                            x-on:submit="$refs.cardNumber.value = $refs.cardNumber.valueAsNumber"
                            class="flex flex-wrap items-center gap-2">
                            <label for="flashcard-jump" class="text-sm font-semibold text-ink">
                                Jump to card
                            </label>
                            <input id="flashcard-jump" name="card" type="number" inputmode="numeric"
                                min="1" max="{{ $cardCount }}" step="1" value="{{ $position }}" required
                                x-ref="cardNumber" class="ui-field-control w-20 tabular-nums">
                            <x-ui.button variant="secondary" class="shadow-[0_4px_0_rgb(var(--color-line-strong))] active:translate-y-[3px] active:shadow-[0_1px_0_rgb(var(--color-line-strong))] motion-safe:transition-[transform,box-shadow] motion-safe:duration-100" type="submit">Go</x-ui.button>
                        </form>
                    @endif
                </div>

                <div x-data="{ flipped: false, animateFlip: false }">
                    <button type="button"
                        class="flashcard block w-full touch-manipulation rounded-2xl text-left focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-primary-ink shadow-[0_4px_0_rgb(var(--color-line-strong))] active:translate-y-[3px] active:shadow-[0_1px_0_rgb(var(--color-line-strong))] motion-safe:transition-[transform,box-shadow] motion-safe:duration-100"
                        aria-label="{{ 'Flip card. '.$card['question'] }}"
                        aria-pressed="false"
                        x-bind:aria-pressed="flipped.toString()"
                        x-bind:class="{ 'flashcard-animate': animateFlip }"
                        x-on:click="animateFlip = $event.detail > 0; flipped = !flipped"
                    >
                        <span class="flashcard-inner" aria-hidden="true">
                            <span class="flashcard-face flashcard-front flex min-h-[15rem] flex-col gap-4 rounded-2xl border border-line-strong bg-surface-2 p-5 sm:min-h-[17rem] sm:p-8">
                                <span class="text-sm font-bold text-primary-ink">Question</span>
                                <span class="my-auto whitespace-pre-line break-words font-display text-xl font-semibold leading-snug text-ink sm:text-2xl">{{ $card['question'] }}</span>
                                <span class="text-sm font-semibold text-primary-ink">Flip to reveal answer</span>
                            </span>

                            <span class="flashcard-face flashcard-back flex min-h-[15rem] flex-col gap-4 rounded-2xl border border-primary-ink/25 bg-primary-tint p-5 sm:min-h-[17rem] sm:p-8">
                                <span class="text-sm font-bold text-primary-ink">Answer</span>
                                <span class="my-auto whitespace-pre-line break-words font-display text-xl font-semibold leading-snug text-ink sm:text-2xl">{{ $card['answer'] }}</span>
                                <span class="text-sm font-semibold text-primary-ink">Flip back to question</span>
                            </span>
                        </span>
                    </button>

                    <span class="sr-only" role="status"
                        x-text="flipped ? @js('Answer: '.$card['answer']) : ''"></span>
                </div>

                @if ($cardCount > 1)
                    <nav aria-label="Flashcard pages" class="grid grid-cols-2 items-start gap-3">
                        <x-ui.button variant="secondary" class="shadow-[0_4px_0_rgb(var(--color-line-strong))] active:translate-y-[3px] active:shadow-[0_1px_0_rgb(var(--color-line-strong))] motion-safe:transition-[transform,box-shadow] motion-safe:duration-100"
                            :href="$position > 1 ? request()->fullUrlWithQuery(['card' => $position - 1]) : null"
                            :disabled="$position === 1">
                            <x-admin.icon name="arrow" class="h-4 w-4 shrink-0 rotate-180" />
                            Previous
                        </x-ui.button>

                        @if ($position < $cardCount)
                            <x-ui.button :href="request()->fullUrlWithQuery(['card' => $position + 1])">
                                Next card
                                <x-admin.icon name="arrow" class="h-4 w-4 shrink-0" />
                            </x-ui.button>
                        @else
                            <x-ui.button :href="route('flashcards.domain', $domain)">
                                Back to subjects
                            </x-ui.button>
                        @endif
                    </nav>
                @endif

                <div class="flex min-w-0 items-start gap-3 border-t border-line pt-4">
                    <x-admin.icon name="pearls" class="mt-0.5 h-5 w-5 shrink-0 text-primary-ink" />
                    <div class="min-w-0">
                        <p class="text-sm text-ink-muted">Source Micro Pearl</p>
                        <a href="{{ route('pearls.show', $card['pearl']) }}"
                            class="break-words text-sm font-semibold text-primary-ink underline underline-offset-2">
                            {{ $card['pearl']->title }}
                        </a>
                    </div>
                </div>
            @else
                <p class="text-ink-muted">This subject has no published flashcards yet.</p>
            @endif
        </section>
    </div>
</x-app-layout>
