<x-app-layout>
    @php
        $seconds = max(15, (int) ($pearl->estimated_read_seconds ?? 45));
        $readTimeLabel = $seconds < 60
            ? $seconds.' sec read'
            : (int) ceil($seconds / 60).' min read';

        $hasFlashcards = auth()->user()?->role === 'student' && $pearl->flashcards() !== [];
        $hasObjectives = filled($pearl->learning_objectives);
        $hasKeyPoints = filled($pearl->key_points);
        $hasPitfalls = filled($pearl->common_pitfalls);

        $recallItems = collect($pearl->recall_prompts ?? [])
            ->map(function ($prompt) {
                $question = is_array($prompt) ? trim((string) ($prompt['question'] ?? '')) : trim((string) $prompt);
                $answer = is_array($prompt) ? trim((string) ($prompt['answer'] ?? '')) : '';

                return $question !== '' ? ['question' => $question, 'answer' => $answer] : null;
            })
            ->filter()
            ->values();
    @endphp

    <x-slot name="header">
        <x-ui.page-header :title="$pearl->title">
            <x-slot:actions>
                @if ($hasFlashcards)
                    <x-ui.button :href="route('flashcards.show', $pearl)">
                        Study flashcards
                    </x-ui.button>
                @endif
                <x-ui.button variant="secondary" :href="route('pearls.index')">
                    Back to Micro Pearls
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot>

    <div class="py-6 sm:py-8">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="grid items-start gap-6 lg:grid-cols-12">

                {{-- LEFT COLUMN (8 cols): Primary Reading & Self-Check Flow --}}
                <div class="space-y-6 lg:col-span-8">

                    {{-- 1. Unified Lesson Article Card (Context + Quick Recall + Detailed Lesson) --}}
                    <x-ui.card class="space-y-6 p-5 sm:p-8">
                        {{-- Metadata Pills --}}
                        <div class="space-y-2.5">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="inline-flex items-center rounded-full bg-primary-tint px-3 py-1 font-bold text-primary-ink">
                                    Domain {{ $pearl->competency->domain->domain_number }} · {{ $pearl->competency->domain->domain_name }}
                                </span>

                                <span class="inline-flex items-center rounded-full bg-surface-2 px-3 py-1 font-bold text-ink-muted">
                                    {{ $pearl->competency->competency_code }}
                                </span>

                                <span class="inline-flex items-center rounded-full bg-surface-2 px-3 py-1 font-semibold tabular-nums text-ink-muted">
                                    {{ $readTimeLabel }}
                                </span>

                                @if ($pearl->is_ai_generated)
                                    <span class="inline-flex items-center rounded-full bg-info-tint px-3 py-1 font-bold text-info-ink">
                                        AI-assisted · Reviewed
                                    </span>
                                @endif
                            </div>

                            <p class="text-xs font-semibold text-ink-muted">
                                Topic: {{ $pearl->competency->title }}
                            </p>
                        </div>

                        {{-- Quick Recall Memory Hook --}}
                        <div class="rounded-2xl border border-primary-strong/25 bg-primary-tint/70 p-4 sm:p-5">
                            <p class="text-[11px] font-extrabold uppercase tracking-wider text-primary-ink">
                                Quick Recall — Remember This First
                            </p>
                            <p class="mt-1.5 text-base font-bold leading-relaxed text-ink">
                                {{ $pearl->mnemonic_summary }}
                            </p>
                        </div>

                        {{-- Detailed Lesson Body --}}
                        <div class="border-t border-line pt-6">
                            <h2 class="font-display text-lg font-extrabold text-ink">
                                Detailed Lesson
                            </h2>

                            <div class="mt-4 whitespace-pre-line text-[15px] leading-7 text-ink">
                                {{ $pearl->lesson_content }}
                            </div>
                        </div>
                    </x-ui.card>

                    {{-- 2. Interactive Active Recall (Self-Check) --}}
                    @if ($recallItems->isNotEmpty())
                        <x-ui.card
                            id="active-recall"
                            class="scroll-mt-24"
                            x-data="{
                                openAll: false,
                                openItems: {},
                                total: {{ $recallItems->count() }},
                                toggle(idx) {
                                    this.openItems[idx] = !this.openItems[idx];
                                },
                                toggleAll() {
                                    this.openAll = !this.openAll;
                                    for (let i = 0; i < this.total; i++) {
                                        this.openItems[i] = this.openAll;
                                    }
                                },
                            }"
                        >
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <h2 class="font-display text-lg font-extrabold text-ink">
                                        Active Recall
                                    </h2>
                                    <p class="mt-1 text-sm text-ink-muted">
                                        Answer in your head first, then tap a question to check yourself.
                                    </p>
                                </div>

                                @if ($recallItems->count() > 1)
                                    <button
                                        type="button"
                                        x-on:click="toggleAll()"
                                        class="inline-flex min-h-[44px] items-center rounded-xl border border-line-strong bg-surface px-3.5 text-xs font-bold text-ink transition-colors duration-150 ease-out hover:border-primary-ink/50 hover:bg-primary-tint hover:text-primary-ink active:scale-[0.97] motion-reduce:transition-none"
                                        x-text="openAll ? 'Hide all answers' : 'Reveal all answers'"
                                    >
                                        Reveal all answers
                                    </button>
                                @endif
                            </div>

                            <div class="mt-5 space-y-3">
                                @foreach ($recallItems as $idx => $item)
                                    <div class="overflow-hidden rounded-2xl border border-line bg-surface-2/40">
                                        <button
                                            type="button"
                                            x-on:click="toggle({{ $idx }})"
                                            :aria-expanded="(!!openItems[{{ $idx }}]).toString()"
                                            class="flex min-h-[48px] w-full items-center justify-between gap-4 px-4 py-3.5 text-left transition-colors duration-150 ease-out hover:bg-surface-2 active:scale-[0.99] motion-reduce:transition-none sm:px-5"
                                        >
                                            <span class="flex items-start gap-3">
                                                <span class="mt-0.5 inline-flex shrink-0 items-center rounded-lg bg-primary-tint px-2 py-0.5 text-xs font-extrabold tabular-nums text-primary-ink">
                                                    Q{{ $idx + 1 }}
                                                </span>
                                                <span class="font-display text-sm font-bold leading-snug text-ink sm:text-base">
                                                    {{ $item['question'] }}
                                                </span>
                                            </span>

                                            @if ($item['answer'] !== '')
                                                <span
                                                    class="shrink-0 rounded-lg border border-line bg-surface px-2.5 py-1 text-xs font-bold text-primary-ink"
                                                    x-text="openItems[{{ $idx }}] ? 'Hide' : 'Show answer'"
                                                >
                                                    Show answer
                                                </span>
                                            @endif
                                        </button>

                                        @if ($item['answer'] !== '')
                                            <div
                                                x-cloak
                                                x-show="!!openItems[{{ $idx }}]"
                                                x-transition.opacity.duration.150ms
                                                class="border-t border-line bg-surface px-4 py-4 sm:px-5"
                                            >
                                                <p class="text-[11px] font-extrabold uppercase tracking-wider text-success-ink">
                                                    Answer
                                                </p>
                                                <p class="mt-1.5 text-sm leading-relaxed text-ink">
                                                    {{ $item['answer'] }}
                                                </p>
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </x-ui.card>
                    @endif

                    {{-- 3. Quiet Sources & Review Info --}}
                    <x-ui.card class="bg-surface-2/40">
                        <h2 class="font-display text-sm font-extrabold text-ink">
                            Sources &amp; Review Info
                        </h2>

                        @if (filled($pearl->source_references))
                            <ul class="mt-3 list-disc space-y-1.5 pl-5 text-xs leading-relaxed text-ink-muted sm:text-sm">
                                @foreach ($pearl->source_references as $reference)
                                    <li>{{ $reference }}</li>
                                @endforeach
                            </ul>
                        @endif

                        <p class="mt-4 border-t border-line pt-3 text-xs text-ink-muted">
                            Content version {{ $pearl->content_version }}
                            @if ($pearl->reviewed_at)
                                · Reviewed {{ $pearl->reviewed_at->format('F j, Y') }}
                            @endif
                        </p>
                    </x-ui.card>
                </div>

                {{-- RIGHT COLUMN (4 cols, sticky): High-Yield Study Companion Rail --}}
                <aside class="space-y-5 lg:sticky lg:top-24 lg:col-span-4" aria-label="High-yield study notes">

                    {{-- Quick Study Actions --}}
                    @if ($hasFlashcards || $recallItems->isNotEmpty())
                        <x-ui.card class="space-y-2.5">
                            <p class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                                Study Actions
                            </p>

                            @if ($hasFlashcards)
                                <x-ui.button :href="route('flashcards.show', $pearl)" class="w-full justify-center">
                                    Practice Flashcards →
                                </x-ui.button>
                            @endif

                            @if ($recallItems->isNotEmpty())
                                <x-ui.button variant="secondary" href="#active-recall" class="w-full justify-center">
                                    Self-Check ({{ $recallItems->count() }} {{ \Illuminate\Support\Str::plural('question', $recallItems->count()) }})
                                </x-ui.button>
                            @endif
                        </x-ui.card>
                    @endif

                    {{-- Learning Objectives --}}
                    @if ($hasObjectives)
                        <x-ui.card>
                            <h2 class="font-display text-sm font-extrabold text-ink">
                                What You’ll Learn
                            </h2>

                            <ul class="mt-3 space-y-2.5">
                                @foreach ($pearl->learning_objectives as $objective)
                                    <li class="flex items-start gap-2.5 text-sm leading-relaxed text-ink-muted">
                                        <span class="mt-0.5 shrink-0 font-bold text-primary-ink" aria-hidden="true">✓</span>
                                        <span>{{ $objective }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </x-ui.card>
                    @endif

                    {{-- Key Points --}}
                    @if ($hasKeyPoints)
                        <div class="rounded-2xl border border-success-strong/30 bg-success-tint p-5">
                            <h2 class="font-display text-sm font-extrabold text-success-ink">
                                Key Points
                            </h2>
                            <p class="mt-0.5 text-xs text-success-ink/80">
                                Must-remember facts for the PhLE.
                            </p>

                            <ul class="mt-3.5 space-y-2.5">
                                @foreach ($pearl->key_points as $point)
                                    <li class="flex items-start gap-2.5 text-sm leading-relaxed text-success-ink">
                                        <span class="mt-0.5 shrink-0 font-bold" aria-hidden="true">✓</span>
                                        <span>{{ $point }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{-- Common Pitfalls --}}
                    @if ($hasPitfalls)
                        <div class="rounded-2xl border border-warning-strong/30 bg-warning-tint p-5">
                            <h2 class="font-display text-sm font-extrabold text-warning-ink">
                                Common Pitfalls
                            </h2>
                            <p class="mt-0.5 text-xs text-warning-ink/80">
                                Exam traps to watch out for.
                            </p>

                            <ul class="mt-3.5 space-y-2.5">
                                @foreach ($pearl->common_pitfalls as $pitfall)
                                    <li class="flex items-start gap-2.5 text-sm leading-relaxed text-warning-ink">
                                        <span class="mt-0.5 shrink-0 font-bold" aria-hidden="true">!</span>
                                        <span>{{ $pitfall }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </aside>
            </div>
        </div>
    </div>
</x-app-layout>
