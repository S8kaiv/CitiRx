<div class="space-y-6 p-6 sm:p-8">
    <div class="flex items-start justify-between gap-4">
        <h2 id="practice-setup-title" class="font-display text-lg font-bold text-ink">
            Practice Setup
        </h2>

        <x-ui.button
            variant="ghost"
            autofocus
            x-on:click="$dispatch('close-modal', 'practice-setup')"
        >
            Close
        </x-ui.button>
    </div>

    @if ($user->is_diagnostic_completed)
        @if (session('status'))
            <div
                role="status"
                class="rounded-2xl border-2 border-b-4 border-primary/30 bg-primary-tint/60 p-4 font-display text-xs font-bold text-primary shadow-sm"
            >
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="rounded-2xl border-2 border-b-4 border-danger-strong/40 bg-danger-tint p-4 font-display text-xs font-bold text-danger-ink shadow-sm">
                {{ session('error') }}
            </div>
        @endif

        @if ($inProgressPractice)
            <p class="text-sm text-ink-muted">
                Finish your current practice session before starting a new one.
            </p>

            <x-ui.button :href="route('practice.show', ['session' => $inProgressPractice->session_id])" class="w-full">
                Resume Session
            </x-ui.button>
        @else

            <div>
                <h3 class="font-display font-bold text-ink">Adaptive Practice</h3>
                <p class="mt-1 text-xs leading-relaxed text-ink-muted sm:text-sm">
                    Questions are weighted based on your Bayesian mastery. Competencies requiring reinforcement are
                    prioritized, while previously mastered topics cycle in to ensure long-term retention.
                </p>
            </div>

            @php
                $selectedPracticeLength = in_array($practiceLength, $practiceLengths, true)
                    ? $practiceLength
                    : $practiceLengths[0];
            @endphp

            <form method="POST" action="{{ route('practice.start') }}" class="space-y-6">
                @csrf

                <fieldset>
                    <legend class="mb-2.5 font-display text-xs font-bold uppercase tracking-wider text-ink">
                        Session Length
                    </legend>

                    <div class="grid w-full grid-cols-3 gap-3">
                        @foreach ($practiceLengths as $length)
                            <label class="ui-length-choice">
                                <input
                                    type="radio"
                                    name="length"
                                    value="{{ $length }}"
                                    class="ui-length-choice-input"
                                    @checked((int) old('length', $selectedPracticeLength) === $length)
                                >

                                <span class="ui-length-choice-card">
                                    <span class="ui-length-choice-value">{{ $length }}</span>
                                    <span class="ui-length-choice-label">Items</span>
                                </span>
                            </label>
                        @endforeach
                    </div>

                    @error('length')
                        <p class="mt-2 text-xs font-semibold text-danger-ink">{{ $message }}</p>
                    @enderror
                </fieldset>

                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <label
                            for="domain_filter_id"
                            class="font-display text-xs font-bold uppercase tracking-wider text-ink"
                        >
                            Domain Focus (Optional)
                        </label>

                        <span class="font-display text-[10px] font-semibold uppercase tracking-wider text-ink-muted">
                            Adaptive Filter
                        </span>
                    </div>

                    <select
                        name="domain_filter_id"
                        id="domain_filter_id"
                        class="block w-full rounded-xl border-2 border-line bg-surface px-3.5 py-2.5 text-sm font-semibold text-ink shadow-xs transition focus:border-primary focus:outline-none focus:ring-0"
                    >
                        <option value="">All Domains (Full Table of Specifications)</option>

                        @foreach ($practiceDomains as $domain)
                            <option
                                value="{{ $domain->domain_id }}"
                                @selected((string) old('domain_filter_id', $practiceDomainId) === (string) $domain->domain_id)
                            >
                                {{ $domain->domain_name }}
                            </option>
                        @endforeach
                    </select>

                    @error('domain_filter_id')
                        <p class="mt-2 text-xs font-semibold text-danger-ink">{{ $message }}</p>
                    @enderror

                    <p class="mt-2 text-[11px] leading-normal text-ink-muted">
                        Leaving this set to <strong>All Domains</strong> provides the most balanced calibration
                        toward your Board Readiness score.
                    </p>
                </div>

                <div class="space-y-3 pt-3">
                    <x-ui.button type="submit" class="w-full">
                        Start Practice Session
                    </x-ui.button>

                    @if ($inProgressPractice)
                        <x-ui.button
                            :href="route('practice.show', ['session' => $inProgressPractice->session_id])"
                            variant="secondary"
                            class="w-full"
                        >
                            Resume Session
                        </x-ui.button>
                    @endif
                </div>
            </form>
        @endif
    @else
        <p class="text-sm text-ink-muted">
            Complete the diagnostic test before starting practice.
        </p>

        <x-ui.button :href="$diagnosticUrl">
            {{ $inProgressDiagnostic ? 'Resume Diagnostic' : 'Start Diagnostic' }}
        </x-ui.button>
    @endif
</div>
