<x-app-layout>
    <x-slot name="header">
        <x-ui.page-header title="Add practice question">
            <x-slot:actions>
                <x-ui.button variant="secondary" :href="route($routePrefix.'.imports.create')">
                    Import Excel / CSV
                </x-ui.button>
                <x-ui.button variant="secondary" :href="route($routePrefix.'.index')">
                    Back to Practice Questions
                </x-ui.button>
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot>

    @php
        $rightsOptions = [
            'permission confirmed' => ['Original / Permission confirmed', 'Written by WCC faculty or used with permission.'],
            'public domain' => ['Public domain', 'No copyright restrictions apply.'],
            'licensed' => ['Licensed for this use', 'Covered by an institutional or open license.'],
        ];
    @endphp

    <div
        x-data="{
            competencyId: @js((string) old('competency_id', '')),
            cognitiveLevel: @js((string) old('cognitive_level', '')),
            questionText: @js((string) old('question_text', '')),
            choiceA: @js((string) old('choices.A.text', '')),
            choiceB: @js((string) old('choices.B.text', '')),
            choiceC: @js((string) old('choices.C.text', '')),
            choiceD: @js((string) old('choices.D.text', '')),
            correctChoice: @js((string) old('correct_choice', '')),
            rationale: @js((string) old('hypercorrection_rationale', '')),
            sourceRef: @js((string) old('source_reference', '')),
            rights: @js((string) old('copyright_permission', '')),

            get allChoicesFilled() {
                return this.choiceA.trim() !== ''
                    && this.choiceB.trim() !== ''
                    && this.choiceC.trim() !== ''
                    && this.choiceD.trim() !== '';
            },
            get isReady() {
                return this.competencyId !== ''
                    && this.questionText.trim() !== ''
                    && this.allChoicesFilled
                    && this.correctChoice !== ''
                    && this.rationale.trim() !== ''
                    && this.sourceRef.trim() !== ''
                    && this.rights !== '';
            },
        }"
        class="mx-auto max-w-6xl px-4 py-6 sm:px-6 lg:px-8"
    >
        @if ($errors->any())
            <x-ui.alert variant="danger" class="mb-6">
                <p class="font-bold">Please check the highlighted fields before saving:</p>
                <ul class="mt-1.5 list-disc space-y-1 pl-5 text-sm">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </x-ui.alert>
        @endif

        <form
            method="POST"
            action="{{ route($routePrefix.'.store') }}"
            data-confirm="Save this question and make it available for adaptive practice?"
            class="grid items-start gap-6 lg:grid-cols-12"
        >
            @csrf
            <input type="hidden" name="cognitive_level" x-bind:value="cognitiveLevel">
            <input type="hidden" name="correct_choice" x-bind:value="correctChoice">
            <input type="hidden" name="copyright_permission" x-bind:value="rights">

            {{-- LEFT COLUMN (8 cols): Guided 3-Step Composer --}}
            <div class="space-y-6 lg:col-span-8">

                {{-- STEP 1: Topic & Question Stem --}}
                <x-ui.card class="space-y-5">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary-tint font-display text-xs font-extrabold text-primary-ink">1</span>
                        <div>
                            <h2 class="font-display text-lg font-extrabold text-ink">Topic &amp; Question</h2>
                            <p class="text-xs text-ink-muted">Choose the PhLE competency and write the question prompt students will see.</p>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label for="competency_id" class="block text-sm font-bold text-ink">
                            PhLE Subject &amp; Competency <span class="text-danger-ink">*</span>
                        </label>
                        <select
                            id="competency_id"
                            name="competency_id"
                            x-model="competencyId"
                            required
                            class="ui-field-control w-full"
                            @error('competency_id') aria-invalid="true" @enderror
                        >
                            <option value="">Choose a subject &amp; competency...</option>
                            @foreach ($domains as $domain)
                                <optgroup label="Domain {{ $domain->domain_number }} — {{ $domain->domain_name }}">
                                    @foreach ($domain->competencies as $competency)
                                        <option value="{{ $competency->competency_id }}" @selected((string) old('competency_id') === (string) $competency->competency_id)>
                                            {{ $competency->competency_code }} — {{ $competency->title }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('competency_id')<p class="text-xs font-semibold text-danger-ink">{{ $message }}</p>@enderror
                    </div>

                    <div class="space-y-1.5">
                        <span class="block text-sm font-bold text-ink">
                            Cognitive Level <span class="font-normal text-ink-muted">(optional)</span>
                        </span>
                        <div class="flex flex-wrap gap-1.5" role="radiogroup" aria-label="Cognitive level">
                            <button
                                type="button"
                                role="radio"
                                :aria-checked="(cognitiveLevel === '').toString()"
                                x-on:click="cognitiveLevel = ''"
                                :class="cognitiveLevel === '' ? 'border-primary-strong bg-primary-tint text-primary-ink' : 'border-line bg-surface text-ink-muted hover:text-ink'"
                                class="inline-flex min-h-[44px] items-center rounded-xl border px-3 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                            >
                                Not set
                            </button>
                            @foreach (\App\Models\Question::COGNITIVE_LEVELS as $level)
                                <button
                                    type="button"
                                    role="radio"
                                    :aria-checked="(cognitiveLevel === @js($level)).toString()"
                                    x-on:click="cognitiveLevel = @js($level)"
                                    :class="cognitiveLevel === @js($level) ? 'border-primary-strong bg-primary-tint text-primary-ink' : 'border-line bg-surface text-ink-muted hover:text-ink'"
                                    class="inline-flex min-h-[44px] items-center rounded-xl border px-3 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                                >
                                    {{ ucfirst($level) }}
                                </button>
                            @endforeach
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <div class="flex items-baseline justify-between gap-2">
                            <label for="question_text" class="text-sm font-bold text-ink">
                                Question Text <span class="text-danger-ink">*</span>
                            </label>
                            <span class="text-xs tabular-nums text-ink-muted"><span x-text="questionText.length"></span>/2000</span>
                        </div>
                        <textarea
                            id="question_text"
                            name="question_text"
                            rows="4"
                            maxlength="2000"
                            x-model="questionText"
                            required
                            placeholder="Write the clinical scenario or question clearly..."
                            class="ui-field-control min-h-[120px] w-full resize-none"
                            @error('question_text') aria-invalid="true" @enderror
                        >{{ old('question_text') }}</textarea>
                        @error('question_text')<p class="text-xs font-semibold text-danger-ink">{{ $message }}</p>@enderror
                    </div>
                </x-ui.card>

                {{-- STEP 2: Choices & Visual Correct-Answer Picker + Rationale --}}
                <x-ui.card class="space-y-5">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary-tint font-display text-xs font-extrabold text-primary-ink">2</span>
                        <div>
                            <h2 class="font-display text-lg font-extrabold text-ink">Answer Choices &amp; Explanation</h2>
                            <p class="text-xs text-ink-muted">Enter all 4 options, then click <strong>Mark correct</strong> on the right answer.</p>
                        </div>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach (['A', 'B', 'C', 'D'] as $letter)
                            <div
                                :class="correctChoice === @js($letter)
                                    ? 'border-success-strong bg-success-tint/35'
                                    : 'border-line bg-surface-2/40'"
                                class="space-y-2.5 rounded-2xl border p-3.5 transition-colors duration-150 ease-out"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <label for="choice-{{ $letter }}" class="text-sm font-extrabold text-ink">
                                        Choice {{ $letter }} <span class="text-danger-ink">*</span>
                                    </label>

                                    <button
                                        type="button"
                                        x-on:click="correctChoice = @js($letter)"
                                        :aria-pressed="(correctChoice === @js($letter)).toString()"
                                        :class="correctChoice === @js($letter)
                                            ? 'border-success-strong bg-success-strong text-white'
                                            : 'border-line-strong bg-surface text-ink-muted hover:text-ink'"
                                        class="inline-flex min-h-[36px] items-center rounded-lg border px-2.5 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                                    >
                                        <span x-text="correctChoice === @js($letter) ? 'Correct ✓' : 'Mark correct'">Mark correct</span>
                                    </button>
                                </div>

                                <textarea
                                    id="choice-{{ $letter }}"
                                    name="choices[{{ $letter }}][text]"
                                    rows="2"
                                    maxlength="1000"
                                    x-model="choice{{ $letter }}"
                                    required
                                    placeholder="Enter option {{ $letter }}..."
                                    class="ui-field-control min-h-[72px] w-full resize-none"
                                >{{ old('choices.'.$letter.'.text') }}</textarea>
                            </div>
                        @endforeach
                    </div>

                    @error('choices')<p class="text-xs font-semibold text-danger-ink" role="alert">{{ $message }}</p>@enderror
                    @error('correct_choice')<p class="text-xs font-semibold text-danger-ink" role="alert">{{ $message }}</p>@enderror

                    <div class="space-y-1.5 border-t border-line pt-4">
                        <div class="flex items-baseline justify-between gap-2">
                            <label for="hypercorrection_rationale" class="text-sm font-bold text-ink">
                                Answer Rationale <span class="text-danger-ink">*</span>
                            </label>
                            <span class="text-xs tabular-nums text-ink-muted"><span x-text="rationale.length"></span>/2000</span>
                        </div>
                        <p class="text-xs text-ink-muted">Explain why the correct answer is right and clear up common misconceptions.</p>
                        <textarea
                            id="hypercorrection_rationale"
                            name="hypercorrection_rationale"
                            rows="4"
                            maxlength="2000"
                            x-model="rationale"
                            required
                            placeholder="Students will read this explanation right after answering..."
                            class="ui-field-control min-h-[112px] w-full resize-none"
                            @error('hypercorrection_rationale') aria-invalid="true" @enderror
                        >{{ old('hypercorrection_rationale') }}</textarea>
                        @error('hypercorrection_rationale')<p class="text-xs font-semibold text-danger-ink">{{ $message }}</p>@enderror
                    </div>
                </x-ui.card>

                {{-- STEP 3: Source & Permission --}}
                <x-ui.card class="space-y-5">
                    <div class="flex items-center gap-3">
                        <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-primary-tint font-display text-xs font-extrabold text-primary-ink">3</span>
                        <div>
                            <h2 class="font-display text-lg font-extrabold text-ink">Source &amp; Permission</h2>
                            <p class="text-xs text-ink-muted">Document where the question comes from so our bank stays academically verified.</p>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <label for="source_reference" class="block text-sm font-bold text-ink">
                            Source Reference <span class="text-danger-ink">*</span>
                        </label>
                        <p class="text-xs text-ink-muted">For original items, note the faculty author and textbook reference (title, edition, page).</p>
                        <textarea
                            id="source_reference"
                            name="source_reference"
                            rows="3"
                            maxlength="2000"
                            x-model="sourceRef"
                            required
                            placeholder="e.g. Goodman & Gilman’s Pharmacological Basis of Therapeutics, 14th ed., p. 214"
                            class="ui-field-control min-h-[88px] w-full resize-none"
                            @error('source_reference') aria-invalid="true" @enderror
                        >{{ old('source_reference') }}</textarea>
                        @error('source_reference')<p class="text-xs font-semibold text-danger-ink">{{ $message }}</p>@enderror
                    </div>

                    <div class="space-y-2">
                        <span class="block text-sm font-bold text-ink">
                            Rights &amp; Permission Status <span class="text-danger-ink">*</span>
                        </span>
                        <div class="grid gap-2.5 sm:grid-cols-3" role="radiogroup" aria-label="Rights and permission status">
                            @foreach ($rightsOptions as $value => [$label, $desc])
                                <button
                                    type="button"
                                    role="radio"
                                    :aria-checked="(rights === @js($value)).toString()"
                                    x-on:click="rights = @js($value)"
                                    :class="rights === @js($value)
                                        ? 'border-primary-strong bg-primary-tint text-primary-ink'
                                        : 'border-line bg-surface text-ink hover:bg-surface-2'"
                                    class="flex flex-col items-start rounded-xl border p-3.5 text-left transition-colors duration-150 ease-out active:scale-[0.98] motion-reduce:transition-none"
                                >
                                    <span class="text-xs font-extrabold">{{ $label }}</span>
                                    <span class="mt-1 text-[11px] leading-snug opacity-80">{{ $desc }}</span>
                                </button>
                            @endforeach
                        </div>
                        @error('copyright_permission')<p class="text-xs font-semibold text-danger-ink">{{ $message }}</p>@enderror
                    </div>
                </x-ui.card>
            </div>

            {{-- RIGHT COLUMN (4 cols, sticky): Live Readiness Checklist & Save Action --}}
            <aside class="space-y-5 lg:sticky lg:top-24 lg:col-span-4">
                <x-ui.card class="space-y-5">
                    <div>
                        <h2 class="font-display text-base font-extrabold text-ink">Ready to Save?</h2>
                        <p class="mt-1 text-xs leading-relaxed text-ink-muted">
                            Saved questions enter the student adaptive practice pool right away and lock once a student answers them.
                        </p>
                    </div>

                    <ul class="space-y-2.5 text-xs">
                        <li class="flex items-center gap-2.5">
                            <span :class="competencyId !== '' ? 'bg-success-tint text-success-ink' : 'bg-surface-2 text-ink-muted'" class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full font-bold" x-text="competencyId !== '' ? '✓' : '·'">·</span>
                            <span :class="competencyId !== '' ? 'font-semibold text-ink' : 'text-ink-muted'">PhLE competency selected</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span :class="questionText.trim() !== '' ? 'bg-success-tint text-success-ink' : 'bg-surface-2 text-ink-muted'" class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full font-bold" x-text="questionText.trim() !== '' ? '✓' : '·'">·</span>
                            <span :class="questionText.trim() !== '' ? 'font-semibold text-ink' : 'text-ink-muted'">Question text written</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span :class="allChoicesFilled ? 'bg-success-tint text-success-ink' : 'bg-surface-2 text-ink-muted'" class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full font-bold" x-text="allChoicesFilled ? '✓' : '·'">·</span>
                            <span :class="allChoicesFilled ? 'font-semibold text-ink' : 'text-ink-muted'">All 4 choices filled (A–D)</span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span :class="correctChoice !== '' ? 'bg-success-tint text-success-ink' : 'bg-surface-2 text-ink-muted'" class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full font-bold" x-text="correctChoice !== '' ? '✓' : '·'">·</span>
                            <span :class="correctChoice !== '' ? 'font-semibold text-ink' : 'text-ink-muted'">
                                <span x-show="correctChoice === ''">Correct answer marked</span>
                                <span x-show="correctChoice !== ''" x-cloak>Choice <span x-text="correctChoice"></span> marked correct</span>
                            </span>
                        </li>
                        <li class="flex items-center gap-2.5">
                            <span :class="rationale.trim() !== '' && sourceRef.trim() !== '' && rights !== '' ? 'bg-success-tint text-success-ink' : 'bg-surface-2 text-ink-muted'" class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full font-bold" x-text="rationale.trim() !== '' && sourceRef.trim() !== '' && rights !== '' ? '✓' : '·'">·</span>
                            <span :class="rationale.trim() !== '' && sourceRef.trim() !== '' && rights !== '' ? 'font-semibold text-ink' : 'text-ink-muted'">Rationale, source &amp; rights set</span>
                        </li>
                    </ul>

                    <div class="space-y-2.5 border-t border-line pt-4">
                        <button
                            type="submit"
                            x-bind:disabled="!isReady"
                            class="ui-button ui-button-primary flex w-full items-center justify-center"
                        >
                            Save practice question
                        </button>
                        <x-ui.button variant="secondary" :href="route($routePrefix.'.index')" class="w-full justify-center">
                            Cancel
                        </x-ui.button>
                    </div>
                </x-ui.card>
            </aside>
        </form>
    </div>
</x-app-layout>
