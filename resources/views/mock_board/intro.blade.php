<x-app-layout>
    <x-slot name="header">
        <x-ui.page-header title="Mock Board" />
    </x-slot>

    @php
        $completed = $mockBoardStatus['completed'];
        $inProgress = $mockBoardStatus['in_progress'];
        $canStart = (bool) $mockBoardStatus['can_start'];
        $reason = $mockBoardStatus['reason'];
        $subjects = $mockBoardStatus['availability'];
        $minutes = $mockBoardStatus['duration_minutes'];
        $questionCount = \App\Services\ResearchFormBlueprint::total(\App\Models\Question::FORM_POST_TEST_B);
        $subjectCount = $subjects->count();

        $statusTitle = match (true) {
            $completed !== null => 'Post-test completed',
            $inProgress !== null => 'Post-test in progress',
            $canStart => 'Open for eligible students',
            default => 'Post-test unavailable',
        };

        $cardClasses = 'rounded-2xl border border-line bg-surface shadow-[0_5px_0_rgb(var(--color-line))]';
    @endphp

    <div class="mx-auto max-w-7xl space-y-5 px-4 pb-8 pt-6 sm:px-6 lg:px-8">
        @if (session('error'))
            <p role="alert" class="rounded-xl border border-danger-strong/30 bg-danger-tint p-4 text-sm font-semibold text-danger-ink">
                {{ session('error') }}
            </p>
        @endif

        @if (session('status'))
            <p role="status" class="rounded-xl border border-info-strong/30 bg-info-tint p-4 text-sm font-semibold text-info-ink">
                {{ session('status') }}
            </p>
        @endif

        <div class="grid items-start gap-6 lg:grid-cols-5">
            <section
                aria-labelledby="mock-board-status"
                @class([
                    'rounded-2xl border bg-surface p-5 shadow-[0_5px_0_rgb(var(--color-line))] sm:p-6 lg:col-span-2 lg:col-start-4 lg:row-start-1',
                    'border-primary-ink/30' => $completed || $inProgress || $canStart,
                    'border-warning-ink/30' => ! ($completed || $inProgress || $canStart),
                ])
            >
                <div class="flex items-center gap-3">
                    <span
                        aria-hidden="true"
                        @class([
                            'grid h-11 w-11 shrink-0 place-items-center rounded-xl border border-current/20 shadow-[0_3px_0_rgb(var(--color-line))]',
                            'bg-primary-tint text-primary-ink' => $completed || $inProgress || $canStart,
                            'bg-warning-tint text-warning-ink' => ! ($completed || $inProgress || $canStart),
                        ])
                    >
                        <x-admin.icon name="mock-board" class="h-5 w-5" />
                    </span>

                    <div>
                        <p class="text-xs font-semibold text-ink-muted">Exam status</p>
                        <h2 id="mock-board-status" class="font-display text-xl font-extrabold leading-tight text-ink">
                            {{ $statusTitle }}
                        </h2>
                    </div>
                </div>

                @if ($reason)
                    <p class="mt-4 text-sm leading-relaxed text-ink-muted">{{ $reason }}</p>
                @elseif ($canStart && ! $completed && ! $inProgress)
                    <p class="mt-4 text-sm leading-relaxed text-ink-muted">
                        Your {{ $minutes }}-minute timer begins when you start the post-test.
                    </p>
                @endif

                <div class="mt-4">
                    @if ($completed)
                        <x-ui.button :href="route('mock-board.results', ['session' => $completed->session_id])" class="w-full">
                            View Results
                        </x-ui.button>
                    @elseif ($inProgress)
                        <x-ui.button :href="route('mock-board.take', ['session' => $inProgress->session_id])" class="w-full">
                            Resume Post-Test
                        </x-ui.button>
                    @elseif ($canStart)
                        <form method="POST" action="{{ route('mock-board.start') }}">
                            @csrf

                            <x-ui.button type="submit" class="w-full">
                                Start Post-Test
                            </x-ui.button>
                        </form>
                    @else
                        <x-ui.button variant="secondary" :disabled="true" class="w-full">
                            Post-Test Unavailable
                        </x-ui.button>
                    @endif
                </div>
            </section>

            <div class="min-w-0 space-y-6 lg:col-span-3 lg:col-start-1 lg:row-start-1">
                <section aria-labelledby="mock-board-overview" class="{{ $cardClasses }} p-4 sm:p-6">
                    <span class="inline-flex rounded-lg border border-primary-ink/25 bg-primary-tint px-2 py-1 text-xs font-bold text-primary-ink">
                        Form B
                    </span>

                    <h2 id="mock-board-overview" class="mt-3 font-display text-2xl font-extrabold leading-tight text-ink sm:text-3xl">
                        Pharmacy Mock Board Assessment
                    </h2>

                    <p class="mt-2 text-sm leading-relaxed text-ink-muted">
                        This assessment measures your pharmacy knowledge after using CitiRx.
                    </p>

                    <dl class="mt-5 grid grid-cols-3 gap-2 sm:gap-3">
                        @foreach (['Questions' => $questionCount, 'Minutes' => $minutes, 'Subjects' => $subjectCount] as $label => $value)
                            <div class="flex min-w-0 flex-col rounded-xl border border-primary-ink/20 bg-surface-2 p-2 shadow-[0_4px_0_rgb(var(--color-line))] sm:p-3">
                                <dt class="order-2 mt-1 text-xs font-semibold text-ink-muted">{{ $label }}</dt>
                                <dd class="order-1 font-display text-xl font-extrabold tabular-nums text-primary-ink sm:text-2xl">{{ $value }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>

                <section aria-labelledby="mock-board-rules" class="{{ $cardClasses }} p-4 sm:p-6">
                    <h2 id="mock-board-rules" class="font-display text-lg font-extrabold text-ink">
                        Before you begin
                    </h2>

                    <ul class="mt-3 list-disc space-y-2 pl-4 text-sm leading-relaxed text-ink-muted marker:text-primary-ink">
                        <li>
                            <strong class="text-ink">Navigate freely.</strong>
                            Questions appear in a saved randomized order. You can skip questions and return to them.
                        </li>
                        <li>
                            <strong class="text-ink">Watch the timer.</strong>
                            Answers save as you go and submit automatically when time runs out.
                            Skipped questions still count toward the total score.
                        </li>
                        <li>
                            <strong class="text-ink">Feedback is hidden during the exam.</strong>
                            The post-test does not affect XP, streaks, badges, or mastery.
                        </li>
                    </ul>
                </section>

                <details close class="{{ $cardClasses }} group p-2">
                    <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 rounded-xl border border-primary-ink/25 bg-surface-2 px-3 py-3 shadow-[0_4px_0_rgb(var(--color-primary-lip)/0.45)] focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-ink active:translate-y-[3px] active:shadow-[0_1px_0_rgb(var(--color-primary-lip)/0.45)] motion-safe:transition-[transform,box-shadow] motion-safe:duration-100 [&::-webkit-details-marker]:hidden">
                        <span>
                            <span class="block font-display text-sm font-extrabold text-ink">Subject breakdown</span>
                            <span class="mt-1 block text-xs text-ink-muted">
                                {{ $questionCount }} questions across {{ $subjectCount }}
                                {{ \Illuminate\Support\Str::plural('subject', $subjectCount) }}
                            </span>
                        </span>

                        <span aria-hidden="true" class="shrink-0 text-lg font-semibold text-primary-ink">
                            <span class="group-open:hidden">+</span>
                            <span class="hidden group-open:inline">−</span>
                        </span>
                    </summary>

                    <ol class="mx-2 mt-4 divide-y divide-line border-t border-line text-sm sm:mx-3">
                        @foreach ($subjects as $subject)
                            @php($ready = $subject['available'] === $subject['required'])

                            <li class="flex items-center gap-2 py-3 sm:gap-3">
                                <span aria-hidden="true" class="w-6 shrink-0 text-xs tabular-nums text-ink-muted">
                                    {{ str_pad((string) $subject['domain_number'], 2, '0', STR_PAD_LEFT) }}
                                </span>

                                <span class="min-w-0 flex-1 break-words font-semibold text-ink">
                                    {{ $subject['domain_name'] }}
                                </span>

                                <span @class([
                                    'shrink-0 text-right text-xs tabular-nums',
                                    'text-ink-muted' => $ready,
                                    'rounded-md bg-warning-tint px-2 py-1 font-semibold text-warning-ink' => ! $ready,
                                ])>
                                    @if ($ready)
                                        {{ $subject['required'] }} {{ \Illuminate\Support\Str::plural('item', $subject['required']) }}
                                    @else
                                        {{ $subject['available'] }}/{{ $subject['required'] }} ready
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ol>
                </details>
            </div>
        </div>
    </div>
</x-app-layout>
