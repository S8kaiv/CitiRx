<x-app-layout>
    <x-slot name="header">
        <x-ui.page-header title="{{ __('Diagnostic Test') }}">
            <x-slot:actions>
                <a
                    href="{{ route('dashboard') }}"
                    class="inline-flex min-h-11 items-center rounded-xl border border-line bg-surface px-3.5 font-display text-xs font-bold text-ink-muted transition-colors duration-150 ease-out hover:border-line-strong hover:text-ink active:scale-[0.97] motion-reduce:transition-none"
                >
                    Exit &amp; resume later
                </a>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot>

    @php
        $questionsJson = $questions
            ->map(function ($question) {
                return [
                    'id' => $question->question_id,
                    'text' => $question->question_text,
                    'domain' => $question->competency->domain->domain_name,
                    'competency' => $question->competency->title,
                    'choices' => $question->choices
                        ->map(function ($choice) {
                            return [
                                'id' => $choice->choice_id,
                                'letter' => $choice->choice_letter,
                                'text' => $choice->choice_text,
                            ];
                        })
                        ->values()
                        ->all(),
                ];
            })
            ->values()
            ->all();
    @endphp

    <div
        class="ui-assessment-stage pt-6 pb-16 font-sans text-ink antialiased"
        x-data="diagnosticForm()"
        x-init="initialize()"
    >
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 space-y-5">

            {{-- Error Alerts --}}
            @if (session('error'))
                <div role="alert" class="flex items-center gap-3 rounded-2xl border-2 border-b-4 border-danger-strong/40 bg-danger-tint p-4 text-sm font-bold text-danger-ink shadow-xs">
                    <svg class="h-5 w-5 shrink-0 text-danger-strong" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="flex items-center gap-3 rounded-2xl border-2 border-b-4 border-danger-strong/40 bg-danger-tint p-4 text-sm font-bold text-danger-ink shadow-xs">
                    <svg class="h-5 w-5 shrink-0 text-danger-strong" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z" />
                    </svg>
                    <span>Please answer all diagnostic questions before submitting.</span>
                </div>
            @endif

            {{-- 2-Column Exam Desk --}}
            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">

                {{-- LEFT: ACTIVE QUESTION WORKSPACE --}}
                <div class="min-w-0 space-y-4 lg:col-span-8">

                    {{-- Progress Strip --}}
                    <div class="space-y-2">
                        <div class="flex flex-wrap items-center justify-between gap-2 font-display text-xs font-extrabold uppercase tracking-wider">
                            <span class="tabular-nums text-ink">
                                Question <span class="text-primary" x-text="currentIndex + 1"></span> of {{ $questions->count() }}
                            </span>

                            <span class="inline-flex items-center gap-2 rounded-full border border-success-strong/30 bg-success-tint px-3 py-1 text-xs font-extrabold tabular-nums text-success-ink">
                                <span class="h-2 w-2 rounded-full bg-success-strong" aria-hidden="true"></span>
                                <span><span x-text="answeredCount"></span> / {{ $questions->count() }} answered</span>
                            </span>
                        </div>

                        <div
                            class="ui-progress-track"
                            role="progressbar"
                            aria-label="Diagnostic progress"
                            aria-valuemin="0"
                            aria-valuemax="100"
                            x-bind:aria-valuenow="Math.round(progressPercentage)"
                        >
                            <div
                                class="ui-progress-fill"
                                x-bind:style="`--ui-progress: ${progressPercentage / 100}`"
                            ></div>
                        </div>
                    </div>

                    {{-- Main Question Card --}}
                    <section class="rounded-3xl border-2 border-b-4 border-line bg-surface p-5 shadow-xs sm:p-7">
                        <template x-for="(question, index) in questions" :key="question.id">
                            <div x-show="currentIndex === index" x-cloak class="space-y-5">

                                {{-- Subject & Topic --}}
                                <div class="flex flex-wrap items-center gap-2">
                                    <span
                                        class="inline-flex items-center rounded-xl border border-b-2 border-info-strong/30 bg-info-tint px-3 py-1 font-display text-xs font-extrabold text-info-ink"
                                        x-text="question.domain"
                                    ></span>
                                    <span class="font-bold text-line-strong" aria-hidden="true">&bull;</span>
                                    <span
                                        class="font-display text-xs font-bold text-ink-muted"
                                        x-text="question.competency"
                                    ></span>
                                </div>

                                {{-- Question Stem --}}
                                <h2
                                    class="font-display text-lg font-extrabold leading-relaxed text-ink sm:text-xl"
                                    x-text="question.text"
                                ></h2>

                                {{-- Answer Choices --}}
                                <div class="space-y-3 pt-1">
                                    <template x-for="choice in question.choices" :key="choice.id">
                                        <x-ui.choice-card x-bind:class="{ 'pointer-events-none opacity-80': saving }">
                                            <x-slot:control>
                                                <input
                                                    type="radio"
                                                    class="peer sr-only"
                                                    x-bind:name="'q_' + question.id"
                                                    x-bind:value="choice.id"
                                                    x-bind:checked="answers[question.id] === choice.id"
                                                    x-bind:disabled="saving"
                                                    x-on:change="selectAnswer(question.id, choice.id)"
                                                >
                                            </x-slot:control>

                                            <x-slot:letter>
                                                <span x-text="choice.letter"></span>
                                            </x-slot:letter>

                                            <span x-text="choice.text"></span>
                                        </x-ui.choice-card>
                                    </template>
                                </div>

                            </div>
                        </template>

                        {{-- Autosave Bar --}}
                        <div class="mt-6 flex min-h-6 items-center justify-between gap-3 border-t border-line pt-3 text-xs">
                            <div class="min-w-0">
                                <span x-show="saving" x-cloak class="inline-flex items-center gap-1.5 font-display font-bold text-ink-muted">
                                    <svg class="h-3.5 w-3.5 animate-spin text-primary" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                                    </svg>
                                    Saving answer…
                                </span>

                                <span x-show="!saving && saveError" x-cloak x-text="saveError" class="font-bold text-danger-ink"></span>

                                <span x-show="!saving && !saveError" x-cloak class="font-medium text-ink-muted">
                                    Answers save automatically as you click.
                                </span>
                            </div>

                            <span class="shrink-0 font-mono text-[10px] font-bold uppercase tracking-wider text-ink-muted">
                                Autosave on
                            </span>
                        </div>

                        {{-- Question Navigation --}}
                        <x-ui.assessment-actions label="Diagnostic navigation">
                            <div class="flex w-full items-center justify-between gap-3">
                                <x-ui.button
                                    type="button"
                                    variant="secondary"
                                    x-on:click="previousQuestion()"
                                    x-bind:disabled="currentIndex === 0 || saving"
                                >
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m15.75 19.5-7.5-7.5 7.5-7.5" />
                                    </svg>
                                    <span>Back</span>
                                </x-ui.button>

                                <template x-if="currentIndex < questions.length - 1">
                                    <x-ui.button
                                        type="button"
                                        x-on:click="nextQuestion()"
                                        x-bind:disabled="saving"
                                    >
                                        <span>Next Question</span>
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                                        </svg>
                                    </x-ui.button>
                                </template>

                                <template x-if="currentIndex === questions.length - 1 && answeredCount < questions.length">
                                    <x-ui.button
                                        type="button"
                                        x-on:click="goToNextUnanswered()"
                                        x-bind:disabled="saving"
                                    >
                                        <span>Next Unanswered</span>
                                    </x-ui.button>
                                </template>
                            </div>
                        </x-ui.assessment-actions>
                    </section>
                </div>

                {{-- RIGHT RAIL: STICKY QUESTION MAP & SUBMIT --}}
                <aside class="space-y-4 lg:sticky lg:top-24 lg:col-span-4">

                    {{-- Question Map Card --}}
                    <section
                        aria-label="Question map"
                        class="rounded-3xl border-2 border-b-4 border-line bg-surface p-5 shadow-xs"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <h2 class="font-display text-xs font-extrabold uppercase tracking-wider text-ink">
                                Question Map
                            </h2>
                            <span class="font-display text-xs font-bold tabular-nums text-ink-muted">
                                <span x-text="remainingCount"></span> left
                            </span>
                        </div>

                        {{-- Compact Legend --}}
                        <div class="mt-2.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] font-semibold text-ink-muted">
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-full bg-primary" aria-hidden="true"></span>
                                Current
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-full bg-success-strong" aria-hidden="true"></span>
                                Answered
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="h-2.5 w-2.5 rounded-full border border-line-strong bg-surface-2" aria-hidden="true"></span>
                                Left
                            </span>
                        </div>

                        {{-- 60-Item Grid (6x10 on desktop) --}}
                        <div class="mt-4 grid grid-cols-6 gap-1.5 sm:grid-cols-10 lg:grid-cols-6">
                            <template x-for="(question, index) in questions" :key="'nav-' + question.id">
                                <button
                                    type="button"
                                    @click="goToQuestion(index)"
                                    :disabled="saving"
                                    :aria-label="'Question ' + (index + 1) + (answers[question.id] ? ' (answered)' : ' (unanswered)')"
                                    :aria-current="currentIndex === index ? 'step' : false"
                                    class="flex h-9 w-full items-center justify-center rounded-xl font-display text-xs font-extrabold tabular-nums transition-colors duration-150 ease-out active:scale-[0.97] disabled:cursor-not-allowed disabled:opacity-40 motion-reduce:transition-none"
                                    :class="{
                                        'border-2 border-b-4 border-primary-lip bg-primary text-white shadow-xs': currentIndex === index,
                                        'border border-b-2 border-success-strong/60 bg-success-strong text-white': currentIndex !== index && answers[question.id],
                                        'border border-b-2 border-line bg-surface-2 text-ink-muted hover:border-line-strong hover:text-ink': currentIndex !== index && !answers[question.id]
                                    }"
                                    x-text="index + 1"
                                ></button>
                            </template>
                        </div>

                        {{-- Jump to Unanswered Shortcut --}}
                        <button
                            type="button"
                            x-show="remainingCount > 0"
                            x-cloak
                            @click="goToNextUnanswered()"
                            :disabled="saving"
                            class="mt-4 inline-flex min-h-10 w-full items-center justify-center rounded-xl border border-line bg-surface-2 px-3 py-2 font-display text-xs font-bold text-ink transition-colors duration-150 ease-out hover:border-primary/40 hover:text-primary active:scale-[0.97] disabled:opacity-40 motion-reduce:transition-none"
                        >
                            Jump to next unanswered →
                        </button>
                    </section>

                    {{-- Submit Diagnostic Card --}}
                    <section
                        aria-label="Submit diagnostic"
                        class="rounded-3xl border-2 border-b-4 border-line bg-surface p-5 shadow-xs"
                    >
                        <p
                            x-show="remainingCount > 0"
                            class="text-xs leading-relaxed text-ink-muted"
                        >
                            Answer <strong class="tabular-nums text-ink" x-text="remainingCount"></strong> more
                            <span x-text="remainingCount === 1 ? 'question' : 'questions'"></span> to unlock submission.
                        </p>

                        <p
                            x-show="remainingCount === 0"
                            x-cloak
                            class="text-xs font-bold leading-relaxed text-success-ink"
                        >
                            All {{ $questions->count() }} questions answered — ready to submit!
                        </p>

                        <form
                            method="POST"
                            action="{{ route('diagnostic.submit', ['session' => $session->session_id]) }}"
                            x-on:submit="handleSubmit($event)"
                            class="mt-3"
                        >
                            @csrf

                            <template x-for="(choiceId, questionId) in answers" :key="questionId">
                                <input
                                    type="hidden"
                                    x-bind:name="'answers[' + questionId + ']'"
                                    x-bind:value="choiceId"
                                >
                            </template>

                            <x-ui.button
                                type="submit"
                                class="w-full justify-center"
                                x-bind:disabled="answeredCount < questions.length || saving"
                            >
                                Complete Diagnostic
                            </x-ui.button>
                        </form>
                    </section>

                </aside>
            </div>
        </div>
    </div>

    <script>
        function diagnosticForm() {
            return {
                currentIndex: 0,
                answers: @js((object) old('answers', $savedAnswers ?? [])),
                questions: @js($questionsJson),
                saving: false,
                saveError: null,

                initialize() {
                    const firstUnanswered = this.questions.findIndex(
                        question => !this.answers[question.id]
                    );

                    this.currentIndex = firstUnanswered === -1
                        ? Math.max(0, this.questions.length - 1)
                        : firstUnanswered;
                },

                async selectAnswer(questionId, choiceId) {
                    const previousChoice = this.answers[questionId];

                    this.answers[questionId] = choiceId;
                    this.saving = true;
                    this.saveError = null;

                    try {
                        const response = await fetch(
                            @js(route('diagnostic.answer', ['session' => $session->session_id])),
                            {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                                },
                                body: JSON.stringify({
                                    question_id: questionId,
                                    choice_id: choiceId,
                                }),
                            }
                        );

                        if (!response.ok) {
                            throw new Error('Unable to save answer.');
                        }
                    } catch (error) {
                        if (previousChoice) {
                            this.answers[questionId] = previousChoice;
                        } else {
                            delete this.answers[questionId];
                        }

                        this.saveError = 'Your answer could not be saved. Please try again.';
                    } finally {
                        this.saving = false;
                    }
                },

                get answeredCount() {
                    return this.questions.filter(
                        question => !!this.answers[question.id]
                    ).length;
                },

                get remainingCount() {
                    return Math.max(0, this.questions.length - this.answeredCount);
                },

                get progressPercentage() {
                    if (this.questions.length === 0) return 0;
                    return (this.answeredCount / this.questions.length) * 100;
                },

                nextQuestion() {
                    if (!this.saving && this.currentIndex < this.questions.length - 1) {
                        this.currentIndex++;
                    }
                },

                previousQuestion() {
                    if (!this.saving && this.currentIndex > 0) {
                        this.currentIndex--;
                    }
                },

                goToQuestion(index) {
                    if (!this.saving) {
                        this.currentIndex = index;
                    }
                },

                goToNextUnanswered() {
                    if (this.saving) return;

                    const afterCurrent = this.questions.findIndex(
                        (q, idx) => idx > this.currentIndex && !this.answers[q.id]
                    );
                    if (afterCurrent !== -1) {
                        this.currentIndex = afterCurrent;
                        return;
                    }

                    const fromStart = this.questions.findIndex(
                        q => !this.answers[q.id]
                    );
                    if (fromStart !== -1) {
                        this.currentIndex = fromStart;
                    }
                },

                handleSubmit(event) {
                    if (this.saving) {
                        event.preventDefault();
                        return;
                    }

                    if (this.answeredCount < this.questions.length) {
                        event.preventDefault();
                        this.goToNextUnanswered();
                    }
                },
            };
        }
    </script>
</x-app-layout>
