<x-app-layout>
    <x-slot name="header">
        <x-ui.page-header title="Rx Vault" />
    </x-slot>

    @php
        $clearThreshold = \App\Services\RxVaultService::CLEAR_THRESHOLD;
        $hasFilters = $search !== '' || $domainId !== null || $sort !== 'recent';
        $panel = 'rounded-2xl border border-line bg-surface shadow-[0_4px_0_rgb(var(--color-line))]';
        $field = 'min-h-11 w-full rounded-xl border-line-strong bg-surface-2 text-sm text-ink focus:border-primary focus:ring-primary';
    @endphp

    <div class="mx-auto max-w-7xl space-y-6 px-4 pb-10 pt-6 sm:px-6 lg:px-8">
        @if (session('status'))
            <p role="status" class="rounded-xl border border-success-strong/30 bg-success-tint p-4 text-sm text-success-ink">
                {{ session('status') }}
            </p>
        @endif

        @if (session('error') || ($errors->any() && ! old('note_bookmark')))
            <p role="alert" class="rounded-xl border border-danger-strong/30 bg-danger-tint p-4 text-sm text-danger-ink">
                {{ session('error') ?? $errors->first() }}
            </p>
        @endif

        <section aria-labelledby="vault-summary" class="{{ $panel }} grid items-center gap-6 p-5 sm:p-7 lg:grid-cols-5">
            <div class="grid grid-cols-2 gap-3 lg:col-span-2 lg:border-r lg:border-line lg:pr-6">
                <div class="rounded-2xl border border-danger-strong/40 bg-danger-tint px-2 py-4 text-center text-danger-ink shadow-[0_4px_0_rgb(var(--color-danger-strong)/0.35)]">
                    <p class="font-display text-3xl font-black tabular-nums sm:text-4xl">
                        {{ number_format($activeCount) }}
                    </p>
                    <p class="mt-2 text-[10px] font-bold uppercase tracking-wide">Active mistakes</p>
                </div>

                <div class="rounded-2xl border border-warning-strong/40 bg-warning-tint px-2 py-4 text-center text-warning-ink shadow-[0_4px_0_rgb(var(--color-warning-strong)/0.35)]">
                    <p class="font-display text-3xl font-black tabular-nums sm:text-4xl">
                        {{ number_format($bookmarksCount) }}
                    </p>
                    <p class="mt-2 text-[10px] font-bold uppercase tracking-wide">Bookmarked questions</p>
                </div>
            </div>

            <div class="min-w-0 lg:col-span-3">
                <span class="inline-flex rounded-lg bg-info-tint px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-info-ink">
                    Clinical spaced recovery
                </span>

                <h2 id="vault-summary" class="mt-2 font-display text-xl font-extrabold text-ink">
                    Targeted Remediation Engine
                </h2>

                <p class="mt-1 text-sm leading-relaxed text-ink-muted">
                    A mistake clears after <strong>{{ $clearThreshold }} correct answers in a row.</strong>
                </p>

                <div class="mt-4 flex flex-wrap gap-x-3 gap-y-4 pb-1">
                    @if ($inProgressPractice)
                        <x-ui.button :href="route('practice.show', ['session' => $inProgressPractice->session_id])">
                            Resume practice
                        </x-ui.button>
                    @else
                        <form method="POST" action="{{ route('vault.drill', ['mode' => 'mistakes']) }}" class="w-full sm:w-auto">
                            @csrf

                            <button
                                type="submit"
                                @disabled($activeCount === 0)
                                class="btn-press [--lip:#7e1837] w-full rounded-xl bg-[#bc103e] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#a50e36] disabled:opacity-50"
                            >
                                Drill active mistakes
                            </button>
                        </form>

                        <form method="POST" action="{{ route('vault.drill', ['mode' => 'bookmarks']) }}" class="w-full sm:w-auto">
                            @csrf

                            <button
                                type="submit"
                                @disabled($bookmarksCount === 0)
                                class="btn-press [--lip:#a76824] w-full rounded-xl bg-[#f8c769] px-4 py-2.5 text-sm font-bold text-[#020617] hover:bg-[#ffd784] disabled:opacity-50"
                            >
                                Drill bookmarks
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </section>

        <nav aria-label="Rx Vault collections" class="flex flex-wrap gap-3">
            @foreach (['mistakes' => 'Mistake Locker', 'bookmarks' => 'Bookmarks'] as $tab => $label)
                <a
                    href="{{ route('vault.index', ['tab' => $tab]) }}"
                    @if ($activeTab === $tab) aria-current="page" @endif
                    @class([
                        'btn-press inline-flex min-h-11 items-center rounded-xl border px-4 py-2 text-sm font-bold',
                        'border-primary bg-primary text-white' => $activeTab === $tab,
                        '[--lip:rgb(var(--color-line-strong))] border-line bg-surface text-ink-muted hover:bg-surface-2 hover:text-ink' => $activeTab !== $tab,
                    ])
                >
                    {{ $label }}
                </a>
            @endforeach
        </nav>

        <form
            method="GET"
            action="{{ route('vault.index') }}"
            role="search"
            aria-label="Filter saved questions"
            class="{{ $panel }} flex flex-wrap items-center gap-2 p-3"
        >
            <input type="hidden" name="tab" value="{{ $activeTab }}">

            <div class="w-full min-w-0 sm:w-auto sm:flex-1">
                <label for="vault-search" class="sr-only">Search questions or topics</label>
                <input
                    id="vault-search"
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    maxlength="200"
                    placeholder="Search questions or topics"
                    class="{{ $field }}"
                >
            </div>

            <div class="w-full sm:w-48">
                <label for="vault-domain" class="sr-only">Subject</label>
                <select id="vault-domain" name="domain" class="{{ $field }}">
                    <option value="">All subjects</option>
                    @foreach ($domains as $domain)
                        <option value="{{ $domain->domain_id }}" @selected((string) $domainId === (string) $domain->domain_id)>
                            {{ $domain->domain_name }}
                        </option>
                    @endforeach
                </select>
            </div>

            @if ($isMistakes)
                <div class="w-full sm:w-44">
                    <label for="vault-sort" class="sr-only">Sort mistakes</label>
                    <select id="vault-sort" name="sort" class="{{ $field }}">
                        <option value="recent" @selected($sort === 'recent')>Most recent</option>
                        <option value="closest" @selected($sort === 'closest')>Closest to clearing</option>
                    </select>
                </div>
            @endif

            <x-ui.button type="submit" variant="secondary">Apply filters</x-ui.button>

            @if ($hasFilters)
                <a
                    href="{{ route('vault.index', ['tab' => $activeTab]) }}"
                    class="inline-flex min-h-11 items-center px-2 text-sm font-semibold text-primary-ink hover:underline"
                >
                    Clear filters
                </a>
            @endif
        </form>

        @forelse ($groups as $group)
            @php
                $domain = $group['domain'];
                $entries = $group['cards'];
            @endphp

            <section
                id="vault-domain-{{ $domain->domain_id }}"
                aria-labelledby="vault-heading-{{ $domain->domain_id }}"
                class="scroll-mt-24 space-y-3"
            >
                <div class="flex items-center justify-between gap-3">
                    <h2
                        id="vault-heading-{{ $domain->domain_id }}"
                        class="flex min-w-0 items-center gap-2 font-display text-base font-extrabold text-ink"
                    >
                        <span aria-hidden="true" class="h-2 w-2 shrink-0 rounded-full bg-primary"></span>
                        {{ $domain->domain_name }}
                    </h2>

                    @if ($entries->hasPages())
                        @php
                            $previous = $entries->previousPageUrl();
                            $next = $entries->nextPageUrl();
                        @endphp

                        <nav aria-label="{{ $domain->domain_name }} questions" class="flex shrink-0 gap-2">
                            <x-ui.button
                                variant="secondary"
                                :href="$previous"
                                :disabled="$previous === null"
                                :aria-label="'Previous questions in '.$domain->domain_name"
                                class="h-11 w-11 shrink-0 !p-0"
                            >
                                <x-admin.icon name="arrow" class="h-4 w-4 rotate-180" />
                            </x-ui.button>

                            <x-ui.button
                                variant="secondary"
                                :href="$next"
                                :disabled="$next === null"
                                :aria-label="'Next questions in '.$domain->domain_name"
                                class="h-11 w-11 shrink-0 !p-0"
                            >
                                <x-admin.icon name="arrow" class="h-4 w-4" />
                            </x-ui.button>
                        </nav>
                    @endif
                </div>

                @if ($entries->isEmpty())
                    <p class="text-sm text-ink-muted">No questions on this page for this subject.</p>
                @endif

                <div class="grid items-start gap-4 md:grid-cols-2">
                    @foreach ($entries as $entry)
                        @php
                            $question = $entry->question;
                            $answer = $question->correctChoice;
                        @endphp

                        <article class="{{ $panel }} min-w-0 space-y-3 p-4 sm:p-5">
                            @if ($isMistakes)
                                @php
                                    $streak = (int) $entry->consecutive_correct_count;
                                @endphp

                                <div class="flex justify-end">
                                    <span class="inline-flex items-center gap-1 rounded-full border border-line bg-surface-2 px-2 py-1 text-xs font-bold text-primary-ink">
                                        <span aria-hidden="true" class="mr-1 text-[10px] uppercase tracking-wide text-ink-muted">
                                            Streak
                                        </span>

                                        @for ($dot = 1; $dot <= $clearThreshold; $dot++)
                                            <span
                                                aria-hidden="true"
                                                @class([
                                                    'h-3 w-3 rounded-full border',
                                                    'border-primary bg-primary' => $dot <= $streak,
                                                    'border-dashed border-ink-muted/60' => $dot > $streak,
                                                ])
                                            ></span>
                                        @endfor

                                        <span aria-hidden="true" class="ml-0.5 tabular-nums">
                                            {{ $streak }}/{{ $clearThreshold }}
                                        </span>
                                        <span class="sr-only">
                                            {{ $streak }} of {{ $clearThreshold }} consecutive correct answers
                                        </span>
                                    </span>
                                </div>
                            @endif

                            <h3 class="break-words text-sm font-bold leading-relaxed text-ink">
                                {{ $question->question_text }}
                            </h3>

                            @if ($answer)
                                <p class="break-words rounded-r-xl border-l-2 border-success-strong bg-success-tint px-3 py-2.5 text-sm leading-relaxed text-success-ink">
                                    <strong>Answer</strong>
                                    <span>{{ $answer->choice_letter }}. {{ $answer->choice_text }}</span>
                                </p>
                            @endif

                            @if ($question->hypercorrection_rationale)
                                <p class="break-words text-xs leading-relaxed text-ink-muted">
                                    <strong class="text-ink">Rationale</strong>
                                    {{ $question->hypercorrection_rationale }}
                                </p>
                            @endif

                            @unless ($isMistakes)
                                @php
                                    $editingNote = old('note_bookmark') === $entry->bookmark_id;
                                    $bookmarkQuery = collect(request()->query())
                                        ->filter(fn ($value, $name) => in_array($name, ['q', 'domain', 'subjects_page'], true)
                                            || preg_match('/^subject_[1-9][0-9]*$/D', $name))
                                        ->put('subjects_page', $subjects->currentPage())
                                        ->put($entries->getPageName(), $entries->currentPage())
                                        ->all();
                                    $bookmarkQuery['bookmark'] = $entry->bookmark_id;
                                @endphp

                                <details @if ($editingNote) open @endif class="border-t border-line pt-3">
                                    <summary class="cursor-pointer text-sm font-semibold text-primary-ink">
                                        Bookmark options
                                    </summary>

                                    <form method="POST" action="{{ route('bookmarks.updateNotes', $bookmarkQuery) }}" class="mt-3 space-y-2">
                                        @csrf
                                        @method('PATCH')

                                        <label for="vault-notes-{{ $entry->bookmark_id }}" class="block text-xs font-semibold text-ink">
                                            Personal notes
                                        </label>

                                        <textarea
                                            id="vault-notes-{{ $entry->bookmark_id }}"
                                            name="personal_notes"
                                            rows="2"
                                            maxlength="2000"
                                            class="{{ $field }}"
                                        >{{ $editingNote ? old('personal_notes') : $entry->personal_notes }}</textarea>

                                        @if ($editingNote && $errors->has('personal_notes'))
                                            <p role="alert" class="text-xs font-semibold text-danger-ink">{{ $errors->first('personal_notes') }}</p>
                                        @endif

                                        <x-ui.button type="submit" variant="secondary">Save notes</x-ui.button>
                                    </form>

                                    <form method="POST" action="{{ route('bookmarks.destroy', $bookmarkQuery) }}" class="mt-2">
                                        @csrf
                                        @method('DELETE')

                                        <button type="submit" class="min-h-11 px-2 text-sm font-semibold text-danger-ink hover:underline">
                                            Remove bookmark
                                        </button>
                                    </form>
                                </details>
                            @endunless
                        </article>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="{{ $panel }} space-y-2 p-5">
                <h2 class="font-display font-bold text-ink">
                    @if ($subjects->currentPage() > 1)
                        No subjects on this page
                    @elseif ($hasFilters)
                        No questions match these filters
                    @else
                        {{ $isMistakes ? 'No active mistakes' : 'No bookmarks yet' }}
                    @endif
                </h2>

                @if ($subjects->currentPage() > 1)
                    <x-ui.button variant="secondary" :href="$subjects->url(1)">
                        Back to first subjects
                    </x-ui.button>
                @endif
            </div>
        @endforelse

        @if ($subjects->hasPages())
            <div class="space-y-2 border-t border-line pt-4">
                <p class="text-sm font-semibold text-ink">Subject pages</p>
                {{ $subjects->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
