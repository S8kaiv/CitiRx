<x-app-layout>
    <x-slot name="header">
        <x-ui.page-header title="Flashcards" />
    </x-slot>

    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
        @if ($domain)
            @php
                $items = $domains->map(fn ($item) => [
                    'name' => $item->domain_name,
                    'url' => route('flashcards.domain', $item),
                    'count' => $item->competencies_count.' '.\Illuminate\Support\Str::plural('subject deck', $item->competencies_count),
                    'selected' => $item->is($domain),
                ]);
            @endphp

            <div class="grid items-start gap-5 lg:grid-cols-[18rem_minmax(0,1fr)] xl:grid-cols-[21.5rem_minmax(0,1fr)]">
                <x-ui.domain-picker
                    title="Choose a domain"
                    hint="Pick a domain to see its subject decks."
                    :items="$items"
                    :current="$domain->domain_name"
                />

                <section
                    aria-labelledby="deck-heading"
                    class="min-w-0 rounded-2xl border border-line bg-surface shadow-[0_6px_0_rgb(var(--color-line))]"
                >
                    <div class="flex items-center justify-between gap-3 rounded-t-2xl border-b border-line bg-surface px-4 py-5 sm:gap-4 sm:px-6">
                        <div class="min-w-0">
                            <h2 id="deck-heading" class="break-words font-display text-xl font-extrabold leading-tight text-ink sm:text-2xl">
                                {{ $domain->domain_name }}
                            </h2>

                            <p class="mt-2 text-sm text-ink-muted">
                                {{ $folders->count() }} {{ \Illuminate\Support\Str::plural('subject deck', $folders->count()) }}
                            </p>
                        </div>

                        <div aria-hidden="true" class="mb-[7px] grid h-[54px] w-[58px] shrink-0 place-items-center rounded-xl border border-primary bg-[color-mix(in_srgb,rgb(var(--color-primary-strong))_60%,rgb(var(--color-surface)))] shadow-[0_6px_0_rgb(var(--color-primary-lip)),0_7px_0_rgb(var(--color-primary-default)/.65),inset_0_2px_0_rgb(255_255_255/.25)] sm:h-[72px] sm:w-[78px] sm:rounded-[15px]">
                            <div class="relative h-[42px] w-[47px] scale-[.8] sm:scale-100">
                                <span class="absolute left-[10px] top-0.5 h-7 w-[34px] rounded-md border border-primary bg-primary-lip"></span>
                                <span class="absolute left-[7px] top-[7px] h-7 w-[34px] rounded-md border border-primary bg-primary-strong shadow-[0_2px_0_rgb(var(--color-primary-lip))]"></span>
                                <span class="absolute left-[3px] top-3 h-7 w-[34px] rounded-md border border-white/70 bg-[color-mix(in_srgb,rgb(var(--color-primary-default))_55%,white)] shadow-[0_3px_0_rgb(var(--color-primary-lip)),inset_0_2px_0_rgb(255_255_255/.4)]">
                                    <span class="absolute left-[7px] top-[9px] h-0.5 w-[15px] rounded-full bg-[color-mix(in_srgb,rgb(var(--color-primary-lip))_60%,black)]"></span>
                                    <span class="absolute left-[7px] top-[15px] h-0.5 w-[10px] rounded-full bg-[color-mix(in_srgb,rgb(var(--color-primary-lip))_60%,black)]"></span>
                                </span>
                            </div>
                        </div>
                    </div>

                    @if ($folders->isEmpty())
                        <p class="px-4 py-5 text-sm text-ink-muted sm:px-6">
                            No subjects in this domain yet.
                        </p>
                    @else
                        <ul class="divide-y divide-line px-4 sm:px-6">
                            @foreach ($folders as $folder)
                                <li>
                                    <a
                                        href="{{ route('flashcards.subject', [$domain, $folder]) }}"
                                        aria-label="Study {{ $folder->title }}"
                                        class="group flex min-h-20 items-center gap-3 rounded-lg py-3 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-ink"
                                    >
                                        <span aria-hidden="true" class="hidden h-9 w-9 shrink-0 place-items-center rounded-lg bg-primary-tint text-primary-ink sm:grid">
                                            <x-admin.icon name="questions" class="h-4 w-4" />
                                        </span>

                                        <span class="min-w-0 flex-1">
                                            <span class="block break-words font-display text-sm font-bold leading-snug text-ink group-hover:underline group-hover:underline-offset-4">
                                                {{ $folder->title }}
                                            </span>
                                            <span class="mt-1 block text-xs text-ink-muted">
                                                {{ $folder->competency_code }}
                                            </span>
                                        </span>

                                        <span aria-hidden="true" class="mb-1 inline-flex shrink-0 items-center gap-1 rounded-lg border border-primary-strong bg-primary-strong px-2.5 py-1.5 text-xs font-bold text-white shadow-[0_4px_0_rgb(var(--color-primary-lip))] group-active:translate-y-[3px] group-active:shadow-[0_1px_0_rgb(var(--color-primary-lip))] motion-safe:transition-[transform,box-shadow] motion-safe:duration-100">
                                            Study
                                            <x-admin.icon name="arrow" class="h-3.5 w-3.5" />
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            </div>
        @else
            <p class="rounded-2xl border border-line bg-surface p-5 text-sm text-ink-muted">
                No flashcard domains available yet.
            </p>
        @endif
    </div>
</x-app-layout>
