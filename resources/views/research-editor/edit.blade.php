<x-app-layout>
    @php
        $locked = in_array($version->status, ['published', 'retired'], true)
            || $version->first_served_at
            || $version->sessions()->exists()
            || $version->questions()->whereNotNull('first_served_at')->exists();

        $requiredTotal = (int) $report['required_questions'];
        $activeCount = (int) ($report['active_questions'] ?? $version->questions()->where('is_active', true)->count());
        $progressPct = $requiredTotal > 0 ? min(100, round(($activeCount / $requiredTotal) * 100)) : 0;

        $initialCorrect = old('correct_choice', $question?->choices->firstWhere('is_correct', true)?->choice_letter ?? '');
        $initialCognitive = old('cognitive_level', $question?->cognitive_level ?? \App\Models\Question::COGNITIVE_LEVELS[0]);
        $initialRights = old('copyright_permission', $question?->copyright_permission ?? 'pending');

        $rightsLabels = [
            'permission confirmed' => 'Permission confirmed',
            'public domain' => 'Public domain',
            'licensed' => 'Licensed',
            'pending' => 'Pending review',
        ];
    @endphp

    <x-slot name="header">
        <x-ui.page-header :title="'Edit '.$version->version_code">
            <x-slot:actions>
                <x-ui.button variant="secondary" :href="route('research-editor.index')">
                    All Versions
                </x-ui.button>
                @if (auth()->user()->role === 'admin')
                    <x-ui.button variant="secondary" :href="route('admin.research-form-imports.index')">
                        Bulk CSV Entry
                    </x-ui.button>
                    <x-ui.button variant="secondary" :href="route('admin.research-forms.index')">
                        Publication Controls
                    </x-ui.button>
                @endif
            </x-slot:actions>
        </x-ui.page-header>
    </x-slot>

    <div
        x-data="{
            correctChoice: @js((string) $initialCorrect),
            cognitiveLevel: @js((string) $initialCognitive),
            rights: @js((string) $initialRights),
            questionText: @js((string) old('question_text', $question?->question_text ?? '')),
        }"
        class="mx-auto max-w-7xl space-y-5 px-4 py-6 sm:px-6 lg:px-8"
    >
        @if (session('status'))
            <x-ui.alert variant="success">{{ session('status') }}</x-ui.alert>
        @endif

        @foreach (['version', 'expected_lock_version'] as $field)
            @error($field)
                <x-ui.alert variant="danger">{{ $message }}</x-ui.alert>
            @enderror
        @endforeach

        @if ($revisionNote)
            <x-ui.alert variant="warning">
                <strong>Dean revision notes:</strong> {{ $revisionNote }}
            </x-ui.alert>
        @endif

        @if ($locked)
            <x-ui.card class="flex flex-col gap-3 border-info-strong/35 bg-info-tint/30 sm:flex-row sm:items-center sm:justify-between">
                <div class="space-y-0.5">
                    <p class="text-sm font-extrabold text-ink">This version is locked (read-only)</p>
                    <p class="text-xs text-ink-muted">Published or served versions cannot be edited directly. Create a separate revised draft to make changes.</p>
                </div>

                <form
                    method="POST"
                    action="{{ route('research-editor.copy', $version) }}"
                    data-confirm="Create a separate revised draft? The original version and its assessment records will be preserved."
                    class="shrink-0"
                >
                    @csrf
                    <input type="hidden" name="expected_lock_version" value="{{ $version->lock_version }}">
                    <x-ui.button type="submit">Create revised draft</x-ui.button>
                </form>
            </x-ui.card>
        @endif

        {{-- Top Question Navigator Bar (Fluid Prev / Next + Direct Jump) --}}
        <x-ui.card class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-2">
                @if ($position > 1)
                    <x-ui.button variant="secondary" :href="route('research-editor.edit', ['version' => $version, 'position' => $position - 1])">
                        ← Prev
                    </x-ui.button>
                @else
                    <x-ui.button variant="secondary" disabled>← Prev</x-ui.button>
                @endif

                <span class="rounded-xl bg-surface-2 px-3.5 py-2 font-display text-sm font-extrabold tabular-nums text-ink">
                    Question {{ $position }} of {{ $requiredTotal }}
                </span>

                @if ($position < $requiredTotal)
                    <x-ui.button variant="secondary" :href="route('research-editor.edit', ['version' => $version, 'position' => $position + 1])">
                        Next →
                    </x-ui.button>
                @else
                    <x-ui.button variant="secondary" disabled>Next →</x-ui.button>
                @endif
            </div>

            <form method="GET" action="{{ route('research-editor.edit', $version) }}" class="flex items-center gap-2">
                <label for="jump-position" class="text-xs font-bold text-ink-muted">Jump to #</label>
                <input
                    id="jump-position"
                    type="number"
                    name="position"
                    min="1"
                    max="{{ $requiredTotal }}"
                    value="{{ $position }}"
                    class="w-20 rounded-xl border border-line-strong bg-surface px-3 py-2 text-center text-sm font-bold tabular-nums text-ink"
                />
                <x-ui.button type="submit" variant="secondary">Go</x-ui.button>
            </form>
        </x-ui.card>

        <div class="grid items-start gap-6 lg:grid-cols-12">
            {{-- LEFT COLUMN (8 cols): Focused Question Composer --}}
            <div class="lg:col-span-8">
                <x-ui.card>
                    <form method="POST" action="{{ route('research-editor.save', $version) }}" class="space-y-6">
                        @csrf
                        @method('PUT')
                        <input type="hidden" name="expected_lock_version" value="{{ $version->lock_version }}">
                        <input type="hidden" name="form_position" value="{{ $position }}">
                        <input type="hidden" name="correct_choice" x-bind:value="correctChoice">
                        <input type="hidden" name="cognitive_level" x-bind:value="cognitiveLevel">
                        <input type="hidden" name="copyright_permission" x-bind:value="rights">

                        <fieldset @disabled($locked) class="space-y-6">
                            <legend class="sr-only">Question {{ $position }}</legend>

                            {{-- Competency & Cognitive Level --}}
                            <div class="space-y-4">
                                <div class="space-y-1.5">
                                    <label for="competency_id" class="block text-sm font-bold text-ink">
                                        PhLE Subject &amp; Competency <span class="text-danger-ink">*</span>
                                    </label>
                                    <select id="competency_id" name="competency_id" required class="ui-field-control w-full">
                                        @foreach ($domains as $domain)
                                            <optgroup label="Domain {{ $domain->domain_number }} — {{ $domain->domain_name }}">
                                                @foreach ($domain->competencies as $competency)
                                                    <option
                                                        value="{{ $competency->competency_id }}"
                                                        @selected(old('competency_id', $question?->competency_id) === $competency->competency_id)
                                                    >
                                                        {{ $competency->competency_code }} · {{ $competency->title }}
                                                    </option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                    </select>
                                    @error('competency_id')<p class="text-xs font-semibold text-danger-ink">{{ $message }}</p>@enderror
                                </div>

                                <div class="space-y-1.5">
                                    <span class="block text-sm font-bold text-ink">
                                        Cognitive Level <span class="text-danger-ink">*</span>
                                    </span>
                                    <div class="flex flex-wrap gap-1.5" role="radiogroup" aria-label="Cognitive level">
                                        @foreach (\App\Models\Question::COGNITIVE_LEVELS as $level)
                                            <button
                                                type="button"
                                                role="radio"
                                                :aria-checked="(cognitiveLevel === @js($level)).toString()"
                                                x-on:click="cognitiveLevel = @js($level)"
                                                :class="cognitiveLevel === @js($level)
                                                    ? 'border-primary-strong bg-primary-tint text-primary-ink'
                                                    : 'border-line bg-surface text-ink-muted hover:text-ink'"
                                                class="inline-flex min-h-[44px] items-center rounded-xl border px-3.5 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                                            >
                                                {{ ucfirst($level) }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            {{-- Question Stem --}}
                            <div class="space-y-1.5 border-t border-line pt-5">
                                <div class="flex items-baseline justify-between gap-2">
                                    <label for="question_text" class="text-sm font-bold text-ink">
                                        Question Text <span class="text-danger-ink">*</span>
                                    </label>
                                    <span class="text-xs tabular-nums text-ink-muted"><span x-text="questionText.length"></span>/10000</span>
                                </div>
                                <textarea
                                    id="question_text"
                                    name="question_text"
                                    rows="4"
                                    x-model="questionText"
                                    required
                                    placeholder="Write the clinical question stem..."
                                    class="ui-field-control min-h-[120px] w-full resize-none"
                                >{{ old('question_text', $question?->question_text) }}</textarea>
                                @error('question_text')<p class="text-xs font-semibold text-danger-ink">{{ $message }}</p>@enderror
                            </div>

                            {{-- 4 Visual Choice Cards with Inline Correct Toggle --}}
                            <div class="space-y-3 border-t border-line pt-5">
                                <div>
                                    <p class="text-sm font-bold text-ink">
                                        Answer Choices <span class="text-danger-ink">*</span>
                                    </p>
                                    <p class="text-xs text-ink-muted">Click <strong>Mark correct</strong> on the right option.</p>
                                </div>

                                @error('choices')<p class="text-xs font-semibold text-danger-ink" role="alert">{{ $message }}</p>@enderror
                                @error('correct_choice')<p class="text-xs font-semibold text-danger-ink" role="alert">{{ $message }}</p>@enderror

                                <div class="grid gap-3.5 sm:grid-cols-2">
                                    @foreach (['A', 'B', 'C', 'D'] as $letter)
                                        @php
                                            $choiceVal = old('choices.'.$letter, $question?->choices->firstWhere('choice_letter', $letter)?->choice_text);
                                        @endphp
                                        <div
                                            :class="correctChoice === @js($letter)
                                                ? 'border-success-strong bg-success-tint/35'
                                                : 'border-line bg-surface-2/40'"
                                            class="space-y-2 rounded-2xl border p-3.5 transition-colors duration-150 ease-out"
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
                                                name="choices[{{ $letter }}]"
                                                rows="2"
                                                required
                                                placeholder="Enter choice {{ $letter }}..."
                                                class="ui-field-control min-h-[68px] w-full resize-none"
                                            >{{ $choiceVal }}</textarea>
                                            @error('choices.'.$letter)<p class="text-xs font-semibold text-danger-ink">{{ $message }}</p>@enderror
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            {{-- Rationale, Source & Rights --}}
                            <div class="space-y-4 border-t border-line pt-5">
                                <div class="space-y-1.5">
                                    <label for="hypercorrection_rationale" class="block text-sm font-bold text-ink">
                                        Answer Rationale
                                    </label>
                                    <textarea
                                        id="hypercorrection_rationale"
                                        name="hypercorrection_rationale"
                                        rows="3"
                                        placeholder="Explain why the correct answer is right..."
                                        class="ui-field-control min-h-[96px] w-full resize-none"
                                    >{{ old('hypercorrection_rationale', $question?->hypercorrection_rationale) }}</textarea>
                                </div>

                                <div class="space-y-1.5">
                                    <label for="source_reference" class="block text-sm font-bold text-ink">
                                        Source Reference
                                    </label>
                                    <textarea
                                        id="source_reference"
                                        name="source_reference"
                                        rows="2"
                                        placeholder="Textbook title, edition, author, and page..."
                                        class="ui-field-control min-h-[76px] w-full resize-none"
                                    >{{ old('source_reference', $question?->source_reference) }}</textarea>
                                </div>

                                <div class="space-y-1.5">
                                    <span class="block text-sm font-bold text-ink">Source Rights</span>
                                    <div class="flex flex-wrap gap-1.5" role="radiogroup" aria-label="Source rights">
                                        @foreach ($rightsLabels as $value => $label)
                                            <button
                                                type="button"
                                                role="radio"
                                                :aria-checked="(rights === @js($value)).toString()"
                                                x-on:click="rights = @js($value)"
                                                :class="rights === @js($value)
                                                    ? 'border-primary-strong bg-primary-tint text-primary-ink'
                                                    : 'border-line bg-surface text-ink-muted hover:text-ink'"
                                                class="inline-flex min-h-[44px] items-center rounded-xl border px-3 text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                                            >
                                                {{ $label }}
                                            </button>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            @unless ($locked)
                                <div class="flex flex-wrap items-center justify-between gap-3 border-t border-line pt-5">
                                    <p class="text-xs text-ink-muted">
                                        Saving an unserved reviewed version returns it to Draft for fresh Dean approval.
                                    </p>
                                    <x-ui.button type="submit">
                                        Save Question {{ $position }}
                                    </x-ui.button>
                                </div>
                            @endunless
                        </fieldset>
                    </form>
                </x-ui.card>
            </div>

            {{-- RIGHT COLUMN (4 cols, sticky): Blueprint Progress & Submit Rail --}}
            <aside class="space-y-5 lg:sticky lg:top-24 lg:col-span-4">
                <x-ui.card class="space-y-4">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 class="font-display text-base font-extrabold text-ink">Form Progress</h2>
                            <p class="mt-0.5 text-xs text-ink-muted">
                                {{ str($version->status)->replace('_', ' ')->title() }}
                            </p>
                        </div>
                        <x-ui.badge :variant="$report['errors'] === [] ? 'success' : 'warning'">
                            {{ $report['errors'] === [] ? 'Ready to submit' : count($report['errors']).' to fix' }}
                        </x-ui.badge>
                    </div>

                    <div>
                        <div class="flex items-baseline justify-between text-xs">
                            <span class="font-semibold text-ink-muted">Active questions</span>
                            <span class="font-extrabold tabular-nums text-ink">{{ $activeCount }}/{{ $requiredTotal }} ({{ $progressPct }}%)</span>
                        </div>
                        <div class="mt-2 h-2 overflow-hidden rounded-full bg-surface-2">
                            <div class="h-full rounded-full {{ $progressPct >= 100 ? 'bg-success-strong' : 'bg-primary-strong' }}" style="width: {{ $progressPct }}%"></div>
                        </div>
                    </div>

                    @if ($report['errors'])
                        <details class="rounded-xl border border-warning-strong/35 bg-warning-tint/25 p-3 text-xs">
                            <summary class="cursor-pointer font-bold text-warning-ink">
                                Issues to resolve before review ({{ count($report['errors']) }})
                            </summary>
                            <ul class="mt-2.5 list-disc space-y-1.5 pl-4 text-ink">
                                @foreach ($report['errors'] as $issue)
                                    <li>{{ $issue }}</li>
                                @endforeach
                            </ul>
                        </details>
                    @endif

                    @if ($version->status === 'draft' && ! $locked)
                        <form
                            method="POST"
                            action="{{ route('research-editor.submit', $version) }}"
                            data-confirm="Send the complete version to the Dean for review?"
                            class="border-t border-line pt-4"
                        >
                            @csrf
                            <input type="hidden" name="expected_lock_version" value="{{ $version->lock_version }}">
                            <x-ui.button type="submit" class="w-full justify-center">
                                Submit complete form for review
                            </x-ui.button>
                        </form>
                    @endif
                </x-ui.card>

                <x-ui.card class="space-y-3">
                    <h2 class="font-display text-base font-extrabold text-ink">Blueprint Progress</h2>

                    <div class="space-y-2 text-xs">
                        @foreach ($report['domain_rows'] as $row)
                            <div class="flex items-center justify-between gap-2 rounded-xl border border-line bg-surface-2/40 px-3 py-2">
                                <span class="truncate font-semibold text-ink">{{ $row['domain_number'] }}. {{ $row['domain_name'] }}</span>
                                <span class="shrink-0 font-extrabold tabular-nums {{ $row['matches'] ? 'text-success-ink' : 'text-ink-muted' }}">
                                    {{ $row['actual'] }}/{{ $row['expected'] }}
                                </span>
                            </div>
                        @endforeach
                    </div>

                    <details class="border-t border-line pt-2 text-xs">
                        <summary class="min-h-[44px] cursor-pointer py-1.5 font-bold text-ink">View all competency targets</summary>
                        <div class="mt-2 grid gap-1.5">
                            @foreach ($report['competency_rows'] as $row)
                                <div class="flex items-center justify-between rounded-xl border border-line bg-surface-2/50 px-3 py-1.5">
                                    <strong class="text-ink">{{ $row['competency_code'] }}</strong>
                                    <span class="font-bold tabular-nums {{ $row['matches'] ? 'text-success-ink' : 'text-ink-muted' }}">
                                        {{ $row['actual'] }}/{{ $row['expected'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </details>
                </x-ui.card>
            </aside>
        </div>
    </div>
</x-app-layout>
