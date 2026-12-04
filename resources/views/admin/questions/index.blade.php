<x-app-layout surface="admin">
    <x-slot name="header">
        <x-admin.page-header title="Question Bank">
            <x-slot:actions>
                <x-ui.button variant="secondary" :href="route('admin.practice-questions.index')">
                    Practice questions
                </x-ui.button>

                <x-ui.button :href="route('admin.practice-questions.create')">
                    Add practice question
                </x-ui.button>
            </x-slot:actions>
        </x-admin.page-header>
    </x-slot>

    @php
        $selectedSubject = $domains->firstWhere('domain_id', $filters['domain_id']);

        $hasFilters = collect($filters)->contains(fn ($value) => filled($value));

        $showSubjects = ! request()->query->has('page')
            && request()->query('view') !== 'all'
            && ! $hasFilters;

        $bankContext = array_filter([
            ...$filters,
            'view' => 'all',
            'page' => $questions->currentPage(),
        ], fn ($value) => filled($value));

        $statusLabels = [
            'awaiting_validation' => 'Needs validation',
            'validation_issue' => 'Validation issue',
            'placeholder' => 'Placeholders',
            'validated' => 'Validated',
            'unvalidated' => 'Unvalidated',
            'editable' => 'Editable',
            'locked' => 'Locked',
            'served' => 'Served',
            'unserved' => 'Never served',
            'active' => 'Active',
            'inactive' => 'Inactive',
        ];

        $formLabels = [
            'pre_test_a' => 'Form A (Diagnostic)',
            'post_test_b' => 'Form B (Mock Board)',
        ];

        $scopeLinks = [
            [
                'label' => 'By subject',
                'selected' => $showSubjects,
                'url' => route('admin.questions.index'),
            ],
            [
                'label' => 'All questions',
                'selected' => ! $showSubjects && $filters['status'] === null && $filters['form'] === null && $filters['domain_id'] === null && ! filled($filters['q']),
                'url' => route('admin.questions.index', ['view' => 'all']).'#question-results',
            ],
            [
                'label' => 'Needs validation',
                'selected' => $filters['status'] === 'awaiting_validation',
                'url' => route('admin.questions.index', ['view' => 'all', 'status' => 'awaiting_validation']).'#question-results',
            ],
            [
                'label' => 'Validation issues',
                'selected' => $filters['status'] === 'validation_issue',
                'url' => route('admin.questions.index', ['view' => 'all', 'status' => 'validation_issue']).'#question-results',
            ],
            [
                'label' => 'Placeholders',
                'selected' => $filters['status'] === 'placeholder',
                'url' => route('admin.questions.index', ['view' => 'all', 'status' => 'placeholder']).'#question-results',
            ],
            [
                'label' => 'Editable',
                'selected' => $filters['status'] === 'editable',
                'url' => route('admin.questions.index', ['view' => 'all', 'status' => 'editable']).'#question-results',
            ],
        ];

        $activeChips = array_values(array_filter([
            filled($filters['q']) ? [
                'label' => 'Search: “'.$filters['q'].'”',
                'url' => route('admin.questions.index', [...$filters, 'q' => null, 'view' => 'all']).'#question-results',
            ] : null,
            $selectedSubject ? [
                'label' => 'Subject: '.$selectedSubject->domain_name,
                'url' => route('admin.questions.index', [...$filters, 'domain_id' => null, 'view' => 'all']).'#question-results',
            ] : null,
            filled($filters['form']) ? [
                'label' => 'Form: '.($formLabels[$filters['form']] ?? $filters['form']),
                'url' => route('admin.questions.index', [...$filters, 'form' => null, 'view' => 'all']).'#question-results',
            ] : null,
            filled($filters['status']) ? [
                'label' => 'Status: '.($statusLabels[$filters['status']] ?? ucfirst($filters['status'])),
                'url' => route('admin.questions.index', [...$filters, 'status' => null, 'view' => 'all']).'#question-results',
            ] : null,
        ]));
    @endphp

    <div class="admin-surface py-6 sm:pb-8">
        <div class="mx-auto max-w-7xl space-y-5 px-4 sm:px-6 lg:px-8">
            <x-admin.flash />

            {{-- Authoring & import shortcuts --}}
            <nav aria-label="Question bank tools" class="flex flex-wrap items-center justify-between gap-2">
                <p class="text-sm text-ink-muted">
                    Browse PhLE subjects or search across practice and research form questions.
                </p>

                <div class="flex flex-wrap items-center gap-2">
                    <x-ui.button variant="ghost" :href="route('research-editor.index')">
                        Research form editor
                    </x-ui.button>
                    <x-ui.button variant="ghost" :href="route('admin.research-form-imports.index')">
                        Import research CSV
                    </x-ui.button>
                </div>
            </nav>

            {{-- Search & filter panel --}}
            <form method="GET" action="{{ route('admin.questions.index') }}#question-results"
                class="space-y-4 rounded-2xl border border-line bg-surface p-4 sm:p-5">
                <input type="hidden" name="view" value="all">

                <nav aria-label="Quick question views" class="flex flex-wrap gap-1.5 border-b border-line pb-3">
                    @foreach ($scopeLinks as $scope)
                        <a href="{{ $scope['url'] }}"
                            @if ($scope['selected']) aria-current="page" @endif
                            class="inline-flex min-h-11 items-center justify-center rounded-xl px-3.5 py-2 text-sm font-bold transition-[background-color,color,transform] duration-150 ease-out active:scale-[0.98] motion-reduce:transform-none
                                {{ $scope['selected']
                                    ? 'border border-primary/30 bg-primary-tint text-primary-ink'
                                    : 'border border-transparent text-ink-muted hover:bg-surface-2 hover:text-ink' }}">
                            {{ $scope['label'] }}
                        </a>
                    @endforeach
                </nav>

                <div class="grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(0,2fr)_minmax(0,1.1fr)_minmax(0,1fr)_minmax(0,1fr)_auto]">
                    <div class="min-w-0 sm:col-span-2 xl:col-span-1">
                        <x-ui.field name="q" label="Find a question" type="search"
                            :value="$filters['q']" maxlength="100" placeholder="Type words from the question…" />
                    </div>

                    <div class="min-w-0">
                        <x-ui.field name="domain_id" label="Subject" type="select">
                            <option value="">All subjects</option>
                            @foreach ($domains as $domain)
                                <option value="{{ $domain->domain_id }}"
                                    @selected((string) $filters['domain_id'] === (string) $domain->domain_id)>
                                    {{ $domain->domain_name }}
                                </option>
                            @endforeach
                        </x-ui.field>
                    </div>

                    <div class="min-w-0">
                        <x-ui.field name="form" label="Research form" type="select">
                            <option value="">All forms</option>
                            <option value="pre_test_a" @selected($filters['form'] === 'pre_test_a')>Form A (Diagnostic)</option>
                            <option value="post_test_b" @selected($filters['form'] === 'post_test_b')>Form B (Mock Board)</option>
                        </x-ui.field>
                    </div>

                    <div class="min-w-0">
                        <x-ui.field name="status" label="Status" type="select">
                            <option value="">Any status</option>
                            <optgroup label="Review &amp; quality">
                                <option value="awaiting_validation" @selected($filters['status'] === 'awaiting_validation')>Awaiting validation</option>
                                <option value="validation_issue" @selected($filters['status'] === 'validation_issue')>Validation issue</option>
                                <option value="placeholder" @selected($filters['status'] === 'placeholder')>Placeholders</option>
                                <option value="validated" @selected($filters['status'] === 'validated')>Validated</option>
                                <option value="unvalidated" @selected($filters['status'] === 'unvalidated')>Unvalidated</option>
                            </optgroup>
                            <optgroup label="Editing &amp; usage">
                                <option value="editable" @selected($filters['status'] === 'editable')>Editable</option>
                                <option value="locked" @selected($filters['status'] === 'locked')>Locked</option>
                                <option value="served" @selected($filters['status'] === 'served')>Served to students</option>
                                <option value="unserved" @selected($filters['status'] === 'unserved')>Never served</option>
                            </optgroup>
                            <optgroup label="Visibility">
                                <option value="active" @selected($filters['status'] === 'active')>Active</option>
                                <option value="inactive" @selected($filters['status'] === 'inactive')>Inactive</option>
                            </optgroup>
                        </x-ui.field>
                    </div>

                    <x-ui.button type="submit" class="min-h-11 w-full sm:col-span-2 xl:col-span-1 xl:w-auto">
                        Search
                    </x-ui.button>
                </div>

                @if ($activeChips !== [])
                    <div class="flex flex-wrap items-center gap-2 border-t border-line pt-3" aria-label="Active filters">
                        <span class="text-xs font-bold text-ink-muted">Showing:</span>

                        @foreach ($activeChips as $chip)
                            <a href="{{ $chip['url'] }}"
                                class="inline-flex min-h-9 items-center gap-1.5 rounded-full border border-line bg-surface-2 px-3 py-1 text-xs font-bold text-ink transition-colors duration-150 ease-out hover:border-primary/40 hover:bg-primary-tint hover:text-primary-ink">
                                <span>{{ $chip['label'] }}</span>
                                <span aria-hidden="true" class="text-ink-muted">&times;</span>
                                <span class="sr-only">Remove filter</span>
                            </a>
                        @endforeach

                        <a href="{{ route('admin.questions.index', ['view' => 'all']).'#question-results' }}"
                            class="ml-auto inline-flex min-h-9 items-center text-xs font-bold text-primary-ink underline underline-offset-4 hover:text-primary">
                            Clear all
                        </a>
                    </div>
                @endif
            </form>

            @if ($showSubjects)
                <section aria-labelledby="question-subjects" class="space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 id="question-subjects" class="font-display text-lg font-extrabold text-ink">
                            Browse by PhLE subject
                        </h2>
                        <x-ui.button variant="secondary"
                            :href="route('admin.questions.index', ['view' => 'all']).'#question-results'">
                            View all {{ number_format($questions->total()) }} questions
                        </x-ui.button>
                    </div>

                    <ul class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        @forelse ($domains as $domain)
                            <li class="min-w-0">
                                <a href="{{ route('admin.questions.index', ['domain_id' => $domain->domain_id]) }}#question-results"
                                    class="group flex h-full items-center gap-3 rounded-2xl border border-line bg-surface p-4 transition-[background-color,border-color,transform] duration-150 ease-out hover:border-primary/40 hover:bg-surface-2/50 active:scale-[0.985] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary motion-reduce:transform-none">
                                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-primary-tint font-display text-sm font-extrabold tabular-nums text-primary-ink">
                                        {{ $domain->domain_number }}
                                    </span>
                                    <span class="min-w-0 flex-1 break-words font-display text-base font-bold leading-snug text-ink">
                                        {{ $domain->domain_name }}
                                    </span>
                                    <x-admin.icon name="arrow" class="size-4 shrink-0 text-ink-muted transition-colors duration-150 group-hover:text-primary-ink" aria-hidden="true" />
                                </a>
                            </li>
                        @empty
                            <li class="col-span-full rounded-2xl border border-line bg-surface p-6 text-sm text-ink-muted">
                                No subjects are configured yet.
                            </li>
                        @endforelse
                    </ul>
                </section>
            @else
                <section id="question-results" aria-labelledby="question-results-title" class="scroll-mt-24 space-y-3">
                    <div class="flex flex-wrap items-baseline justify-between gap-2">
                        <h2 id="question-results-title" class="min-w-0 break-words font-display text-lg font-extrabold text-ink">
                            {{ $selectedSubject?->domain_name ?? ($filters['status'] ? ($statusLabels[$filters['status']] ?? 'Filtered questions') : 'All questions') }}
                        </h2>

                        <p class="text-sm font-medium tabular-nums text-ink-muted">
                            @if ($questions->total() > 0)
                                Showing {{ number_format($questions->firstItem()) }}–{{ number_format($questions->lastItem()) }}
                                of {{ number_format($questions->total()) }}
                                {{ str('question')->plural($questions->total()) }}
                            @else
                                0 questions
                            @endif
                        </p>
                    </div>

                    @if ($questions->isEmpty())
                        <div class="rounded-2xl border border-line bg-surface p-8 text-center">
                            <p class="font-display text-base font-extrabold text-ink">
                                {{ $questions->total() ? 'There are no questions on this page' : ($hasFilters ? 'No questions match your filters' : 'No questions yet') }}
                            </p>
                            <p class="mt-1 text-sm text-ink-muted">
                                {{ $hasFilters
                                    ? 'Try different keywords or clear one of the active filters above.'
                                    : 'Add a practice question or import a research form CSV to populate the bank.' }}
                            </p>

                            <div class="mt-4 flex flex-wrap justify-center gap-2">
                                @if ($hasFilters)
                                    <x-ui.button variant="secondary"
                                        :href="route('admin.questions.index', ['view' => 'all']).'#question-results'">
                                        Clear all filters
                                    </x-ui.button>
                                @else
                                    <x-ui.button :href="route('admin.practice-questions.create')">
                                        Add practice question
                                    </x-ui.button>
                                @endif
                            </div>
                        </div>
                    @else
                        <div class="overflow-hidden rounded-2xl border border-line bg-surface">
                            @if ($questions->hasPages())
                                <div class="border-b border-line">
                                    <x-admin.pager :paginator="$questions" label="Question results at top" />
                                </div>
                            @endif

                            <ul class="divide-y divide-line">
                                @foreach ($questions as $question)
                                    @php
                                        $formName = match ($question->research_form) {
                                            'pre_test_a' => 'Form A',
                                            'post_test_b' => 'Form B',
                                            default => $question->research_form ?? 'Practice',
                                        };
                                        $domainName = $question->competency?->domain?->domain_name;
                                        $isValidated = $question->research_validated_at !== null && $question->research_validated_by !== null;
                                        $hasValidationIssue = ($question->research_validated_at === null) !== ($question->research_validated_by === null);
                                        $isPlaceholder = str_contains(strtoupper($question->question_text), 'DEVELOPMENT MOCK');
                                        $isFrozen = $question->contentIsFrozen();
                                    @endphp

                                    <li class="grid gap-3 px-4 py-4 transition-colors duration-150 ease-out hover:bg-surface-2/40 sm:px-5 md:grid-cols-[minmax(0,1fr)_auto] md:items-center">
                                        <div class="min-w-0 space-y-2 break-words">
                                            {{-- Source & subject metadata --}}
                                            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-muted">
                                                <span class="font-bold text-ink">
                                                    {{ $formName }}@if ($question->form_position !== null) · #{{ $question->form_position }}@endif
                                                </span>

                                                @if ($question->formVersion)
                                                    <span class="font-mono text-[11px]">
                                                        {{ $question->formVersion->version_code }}
                                                        ({{ $question->formVersion->is_active ? 'current' : 'historical' }})
                                                    </span>
                                                @endif

                                                @if (! $selectedSubject)
                                                    <span>&middot; {{ $domainName ?? 'Unknown subject' }}</span>
                                                @endif

                                                @if ($question->competency?->competency_code)
                                                    <span class="tabular-nums">&middot; {{ $question->competency->competency_code }}</span>
                                                @endif
                                            </div>

                                            {{-- Question stem --}}
                                            <p class="line-clamp-3 text-sm font-semibold leading-relaxed text-ink sm:text-base md:line-clamp-2">
                                                {{ $question->question_text }}
                                            </p>

                                            {{-- Actionable badges + quiet state metadata --}}
                                            <div class="flex flex-wrap items-center gap-2">
                                                @if ($isPlaceholder)
                                                    <x-ui.badge variant="warning">Development placeholder</x-ui.badge>
                                                @endif

                                                @if ($hasValidationIssue)
                                                    <x-ui.badge variant="danger">Validation issue</x-ui.badge>
                                                @elseif ($isValidated)
                                                    <x-ui.badge variant="success">Validated</x-ui.badge>
                                                @else
                                                    <x-ui.badge>Unvalidated</x-ui.badge>
                                                @endif

                                                @if (! $question->is_active)
                                                    <x-ui.badge variant="warning">Inactive</x-ui.badge>
                                                @endif

                                                <span class="text-xs font-medium text-ink-muted">
                                                    {{ $isFrozen ? 'Locked' : 'Editable' }}
                                                    @if ($question->first_served_at)
                                                        &middot; Served
                                                    @endif
                                                    @if ($question->is_active)
                                                        &middot; Active
                                                    @endif
                                                </span>
                                            </div>
                                        </div>

                                        <x-ui.button variant="secondary"
                                            class="min-h-11 justify-self-start px-3.5 transition-[background-color,border-color,color,transform] duration-150 ease-out active:scale-[0.98] motion-reduce:transform-none md:justify-self-end"
                                            :href="route('admin.questions.show', ['question' => $question->question_id, 'bank' => $bankContext])">
                                            View question
                                        </x-ui.button>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="border-t border-line">
                                <x-admin.pager :paginator="$questions" label="Question results" />
                            </div>
                        </div>
                    @endif
                </section>
            @endif
        </div>
    </div>
</x-app-layout>
