<x-app-layout>
    <x-slot name="header">
        <x-ui.page-header title="Practice question">
            <x-slot:actions>
                <x-ui.button variant="secondary" :href="route($routePrefix.'.index')">
                    Back to Practice Questions
                </x-ui.button>
                <x-ui.button :href="route($routePrefix.'.create')">
                    Add another question
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot>

    <div class="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        @if (session('status'))
            <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
        @endif

        <div class="grid items-start gap-6 lg:grid-cols-12">
            {{-- LEFT COLUMN (8 cols): Question Stem, Highlighted Choices & Rationale --}}
            <div class="space-y-6 lg:col-span-8">
                <x-ui.card class="space-y-5 p-5 sm:p-7">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <x-ui.badge :variant="$question->is_active ? 'success' : 'neutral'">
                            {{ $question->is_active ? 'Active in practice pool' : 'Inactive' }}
                        </x-ui.badge>

                        @if ($question->competency?->domain)
                            <span class="inline-flex items-center rounded-full bg-primary-tint px-3 py-1 font-bold text-primary-ink">
                                Domain {{ $question->competency->domain->domain_number }} · {{ $question->competency->domain->domain_name }}
                            </span>
                        @endif

                        @if ($question->competency?->competency_code)
                            <span class="inline-flex items-center rounded-full bg-surface-2 px-3 py-1 font-bold text-ink-muted">
                                {{ $question->competency->competency_code }}
                            </span>
                        @endif

                        @if ($question->cognitive_level)
                            <span class="inline-flex items-center rounded-full bg-surface-2 px-3 py-1 font-semibold text-ink-muted">
                                {{ ucfirst($question->cognitive_level) }}
                            </span>
                        @endif
                    </div>

                    <h2 class="whitespace-pre-line break-words font-display text-lg font-extrabold leading-relaxed text-ink sm:text-xl">
                        {{ $question->question_text }}
                    </h2>

                    <ol class="space-y-3">
                        @foreach ($question->choices as $choice)
                            <li class="rounded-2xl border p-4 {{ $choice->is_correct
                                ? 'border-success-strong/40 bg-success-tint/40'
                                : 'border-line bg-surface-2/40' }}">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-display text-sm font-extrabold {{ $choice->is_correct ? 'text-success-ink' : 'text-ink' }}">
                                        Choice {{ $choice->choice_letter }}
                                    </span>
                                    @if ($choice->is_correct)
                                        <x-ui.badge variant="success">Correct answer</x-ui.badge>
                                    @endif
                                </div>
                                <p class="mt-1.5 whitespace-pre-line break-words text-sm leading-relaxed text-ink">
                                    {{ $choice->choice_text }}
                                </p>
                            </li>
                        @endforeach
                    </ol>
                </x-ui.card>

                <x-ui.card class="p-5 sm:p-7">
                    <h2 class="font-display text-base font-extrabold text-ink">Answer rationale</h2>
                    <p class="mt-3 whitespace-pre-line break-words text-[15px] leading-7 text-ink">
                        {{ $question->hypercorrection_rationale }}
                    </p>
                </x-ui.card>
            </div>

            {{-- RIGHT COLUMN (4 cols, sticky): Status, Source & Rights --}}
            <aside class="space-y-5 lg:sticky lg:top-24 lg:col-span-4">
                @if ($lockReason)
                    <x-ui.alert>{{ $lockReason }}</x-ui.alert>
                @endif

                <x-ui.card class="space-y-4">
                    <h2 class="font-display text-base font-extrabold text-ink">Source &amp; Rights</h2>

                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-ink-muted">Source reference</p>
                        <p class="mt-1.5 whitespace-pre-line break-words text-sm leading-relaxed text-ink">
                            {{ $question->source_reference }}
                        </p>
                    </div>

                    <div class="border-t border-line pt-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-ink-muted">Rights status</p>
                        <p class="mt-1 text-sm font-semibold text-ink">
                            {{ $question->copyright_permission ?? 'Not recorded for this older item' }}
                        </p>
                    </div>

                    @if (auth()->user()->role === 'admin')
                        <div class="border-t border-line pt-4">
                            <x-ui.button variant="secondary" :href="route('admin.questions.show', $question)" class="w-full justify-center">
                                Open Question Bank controls
                            </x-ui.button>
                        </div>
                    @endif
                </x-ui.card>
            </aside>
        </div>
    </div>
</x-app-layout>
