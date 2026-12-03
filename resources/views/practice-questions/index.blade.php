@php
    $isAdmin = $routePrefix === 'admin.practice-questions';
    $activeQuery = collect($filters)
        ->filter(fn (string $value): bool => $value !== '')
        ->all();
    $hasFilters = $activeQuery !== [];

    $selectedDomain = $domains->firstWhere('domain_id', $filters['domain_id']);

    $statusLabels = [
        'active' => 'Live for students',
        'editable' => 'Editable',
        'locked' => 'Locked (already served)',
        'inactive' => 'Inactive',
    ];

    $statusTabs = [
        ['key' => '', 'label' => 'All practice', 'count' => $counts['total']],
        ['key' => 'active', 'label' => 'Live for students', 'count' => $counts['active']],
        ['key' => 'editable', 'label' => 'Editable', 'count' => $counts['editable']],
        ['key' => 'locked', 'label' => 'Locked', 'count' => $counts['locked']],
        ['key' => 'inactive', 'label' => 'Inactive', 'count' => $counts['inactive']],
    ];

    $filterChips = [];
    if ($filters['q'] !== '') {
        $filterChips[] = [
            'label' => 'Search: "'.$filters['q'].'"',
            'url' => route($routePrefix.'.index', collect($activeQuery)->except('q')->all()).'#practice-results',
        ];
    }
    if ($selectedDomain) {
        $filterChips[] = [
            'label' => 'Subject: '.$selectedDomain->domain_number.'. '.$selectedDomain->domain_name,
            'url' => route($routePrefix.'.index', collect($activeQuery)->except('domain_id')->all()).'#practice-results',
        ];
    }
    if ($filters['status'] !== '') {
        $filterChips[] = [
            'label' => 'Status: '.($statusLabels[$filters['status']] ?? ucfirst($filters['status'])),
            'url' => route($routePrefix.'.index', collect($activeQuery)->except('status')->all()).'#practice-results',
        ];
    }
    if ($filters['cognitive_level'] !== '') {
        $filterChips[] = [
            'label' => 'Level: '.ucfirst($filters['cognitive_level']),
            'url' => route($routePrefix.'.index', collect($activeQuery)->except('cognitive_level')->all()).'#practice-results',
        ];
    }
@endphp

<x-app-layout :surface="$isAdmin ? 'admin' : 'default'">
    <x-slot name="header">
        @if ($isAdmin)
            <x-admin.page-header title="Practice Questions">
                <x-slot:actions>
                    <a
                        href="{{ route('admin.questions.index') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line-strong bg-surface px-4 text-sm font-bold text-ink transition-[transform,background-color,border-color] duration-150 ease-out hover:bg-surface-2 active:scale-[0.97] motion-reduce:transition-none"
                    >
                        Question Bank
                    </a>

                    <a
                        href="{{ route($routePrefix.'.imports.create') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line-strong bg-surface px-4 text-sm font-bold text-ink transition-[transform,background-color,border-color] duration-150 ease-out hover:bg-surface-2 active:scale-[0.97] motion-reduce:transition-none"
                    >
                        Import Excel / CSV
                    </a>

                    <a
                        href="{{ route($routePrefix.'.create') }}"
                        class="btn-press inline-flex min-h-11 items-center justify-center rounded-xl bg-primary px-4 text-sm font-black text-white transition-[transform,background-color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                    >
                        Add practice question
                    </a>
                </x-slot:actions>
            </x-admin.page-header>
        @else
            <x-ui.page-header title="Practice Questions">
                <x-slot:actions>
                    <x-ui.button variant="secondary" :href="route($routePrefix.'.imports.create')">
                        Import Excel / CSV
                    </x-ui.button>
                    <x-ui.button :href="route($routePrefix.'.create')">
                        Add practice question
                    </x-ui.button>
                </x-slot:actions>
            </x-ui.page-header>
        @endif
    </x-slot>

    <div class="admin-surface pt-6 pb-8">
        <div class="mx-auto max-w-7xl space-y-5 px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <x-ui.alert variant="success" aria-live="polite">
                    {{ session('status') }}
                </x-ui.alert>
            @endif

            {{-- Quick status tabs --}}
            <nav aria-label="Filter practice questions by status" class="flex flex-wrap items-center gap-2">
                @foreach ($statusTabs as $tab)
                    @php
                        $isCurrent = $filters['status'] === $tab['key'];
                        $tabQuery = $tab['key'] === ''
                            ? collect($activeQuery)->except('status')->all()
                            : array_merge($activeQuery, ['status' => $tab['key']]);
                    @endphp

                    <a
                        href="{{ route($routePrefix.'.index', $tabQuery) }}#practice-results"
                        @if ($isCurrent) aria-current="page" @endif
                        class="inline-flex min-h-10 items-center gap-2 rounded-xl border px-3.5 text-xs font-extrabold transition-[transform,background-color,border-color,color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none {{ $isCurrent ? 'border-primary/40 bg-primary-tint text-primary-ink' : 'border-line bg-surface text-ink-muted hover:border-line-strong hover:text-ink' }}"
                    >
                        <span>{{ $tab['label'] }}</span>
                        <span class="rounded-md px-1.5 py-0.5 text-[11px] tabular-nums {{ $isCurrent ? 'bg-surface/70 text-primary-ink' : 'bg-surface-2 text-ink-muted' }}">
                            {{ number_format($tab['count']) }}
                        </span>
                    </a>
                @endforeach
            </nav>

            {{-- Clickable PhLE Subject coverage tiles --}}
            @if ($domains->isNotEmpty())
                <section aria-labelledby="practice-subjects-heading" class="space-y-2.5">
                    <div class="flex flex-wrap items-center justify-between gap-2 px-1">
                        <h2 id="practice-subjects-heading" class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                            Coverage by PhLE subject
                        </h2>

                        @if ($selectedDomain)
                            <a
                                href="{{ route($routePrefix.'.index', collect($activeQuery)->except('domain_id')->all()) }}#practice-results"
                                class="text-xs font-bold text-primary-ink underline underline-offset-4"
                            >
                                Show all subjects
                            </a>
                        @endif
                    </div>

                    <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($domains as $domain)
                            @php
                                $isSelected = $filters['domain_id'] === $domain->domain_id;
                                $domainCount = (int) $domain->getAttribute('practice_count');
                                $tileQuery = $isSelected
                                    ? collect($activeQuery)->except('domain_id')->all()
                                    : array_merge($activeQuery, ['domain_id' => $domain->domain_id]);
                            @endphp

                            <a
                                href="{{ route($routePrefix.'.index', $tileQuery) }}#practice-results"
                                class="group flex items-center justify-between gap-3 rounded-2xl border px-4 py-3 transition-[transform,background-color,border-color] duration-150 ease-out active:scale-[0.98] motion-reduce:transition-none {{ $isSelected ? 'border-primary/45 bg-primary-tint text-primary-ink' : 'border-line bg-surface text-ink hover:border-line-strong hover:bg-surface-2/60' }}"
                            >
                                <div class="flex min-w-0 items-center gap-2.5">
                                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-lg text-xs font-extrabold tabular-nums {{ $isSelected ? 'bg-surface text-primary-ink' : 'bg-surface-2 text-ink-muted' }}">
                                        {{ $domain->domain_number }}
                                    </span>
                                    <span class="truncate text-sm font-bold">
                                        {{ $domain->domain_name }}
                                    </span>
                                </div>

                                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-xs font-extrabold tabular-nums {{ $domainCount === 0 ? 'bg-warning-tint text-warning-ink' : ($isSelected ? 'bg-surface text-primary-ink' : 'bg-surface-2 text-ink-muted') }}">
                                    {{ number_format($domainCount) }}
                                </span>
                            </a>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Search & Filter bar --}}
            <form
                method="GET"
                action="{{ route($routePrefix.'.index') }}#practice-results"
                class="rounded-3xl border border-line bg-surface p-4 sm:p-5"
            >
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-12">
                    <label class="block sm:col-span-2 lg:col-span-5">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                            Search question or code
                        </span>
                        <input
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            maxlength="100"
                            placeholder="Search question text or competency code (e.g. PC-01)…"
                            class="ui-field-control mt-1.5"
                        >
                    </label>

                    <label class="block lg:col-span-3">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                            PhLE subject
                        </span>
                        <select name="domain_id" class="ui-field-control mt-1.5">
                            <option value="">All PhLE subjects</option>
                            @foreach ($domains as $domain)
                                <option value="{{ $domain->domain_id }}" @selected($filters['domain_id'] === $domain->domain_id)>
                                    {{ $domain->domain_number }}. {{ $domain->domain_name }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block lg:col-span-2">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                            Status
                        </span>
                        <select name="status" class="ui-field-control mt-1.5">
                            <option value="">All statuses</option>
                            @foreach ($statusLabels as $key => $label)
                                <option value="{{ $key }}" @selected($filters['status'] === $key)>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </label>

                    <label class="block lg:col-span-2">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                            Cognitive level
                        </span>
                        <select name="cognitive_level" class="ui-field-control mt-1.5">
                            <option value="">All levels</option>
                            @foreach (\App\Models\Question::COGNITIVE_LEVELS as $level)
                                <option value="{{ $level }}" @selected($filters['cognitive_level'] === $level)>
                                    {{ ucfirst($level) }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                </div>

                <div class="mt-4 flex flex-wrap items-center justify-between gap-3 border-t border-line pt-3.5">
                    <p class="text-xs text-ink-muted">
                        Adaptive practice pool only—kept separate from official Research Forms A &amp; B.
                    </p>

                    <div class="rx-admin-actions flex flex-wrap items-center gap-2">
                        @if ($hasFilters)
                            <a
                                href="{{ route($routePrefix.'.index') }}"
                                class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line-strong bg-surface px-4 text-sm font-bold text-ink transition-[transform,background-color] duration-150 ease-out hover:bg-surface-2 active:scale-[0.97] motion-reduce:transition-none"
                            >
                                Reset
                            </a>
                        @endif

                        <button
                            type="submit"
                            class="btn-press inline-flex min-h-11 items-center justify-center rounded-xl bg-primary px-5 text-sm font-black text-white transition-[transform,background-color] duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                        >
                            Apply filters
                        </button>
                    </div>
                </div>
            </form>

            {{-- Active filter chips --}}
            @if ($filterChips !== [])
                <div class="flex flex-wrap items-center gap-2" aria-label="Active filters">
                    @foreach ($filterChips as $chip)
                        <a
                            href="{{ $chip['url'] }}"
                            class="inline-flex min-h-9 items-center gap-1.5 rounded-full border border-primary/30 bg-primary-tint px-3 py-1 text-xs font-bold text-primary-ink transition-[transform,opacity] duration-150 ease-out hover:opacity-85 active:scale-[0.97] motion-reduce:transition-none"
                        >
                            <span>{{ $chip['label'] }}</span>
                            <span aria-hidden="true" class="text-sm leading-none">&times;</span>
                            <span class="sr-only">Remove filter</span>
                        </a>
                    @endforeach

                    <a
                        href="{{ route($routePrefix.'.index') }}"
                        class="inline-flex min-h-9 items-center px-2 text-xs font-bold text-ink-muted underline underline-offset-4 hover:text-ink"
                    >
                        Clear all
                    </a>
                </div>
            @endif

            {{-- Results section --}}
            <section id="practice-results" class="scroll-mt-32 space-y-3" aria-label="Practice question results">
                <div class="flex flex-wrap items-center justify-between gap-2 px-1">
                    <h2 class="font-display text-base font-extrabold text-ink">
                        {{ $selectedDomain ? $selectedDomain->domain_number.'. '.$selectedDomain->domain_name : 'Practice question bank' }}
                    </h2>

                    <p class="text-xs font-bold tabular-nums text-ink-muted">
                        @if ($questions->total() > 0)
                            Showing {{ number_format($questions->firstItem()) }}–{{ number_format($questions->lastItem()) }}
                            of {{ number_format($questions->total()) }}
                            {{ str('question')->plural($questions->total()) }}
                        @else
                            0 questions
                        @endif
                    </p>
                </div>

                <div class="overflow-hidden rounded-3xl border border-line bg-surface">
                    @if ($questions->hasPages())
                        <div class="border-b border-line bg-surface-2/35">
                            <x-admin.pager :paginator="$questions->fragment('practice-results')" label="Practice questions top" />
                        </div>
                    @endif

                    <ul class="divide-y divide-line">
                        @forelse ($questions as $question)
                            @php
                                $isFrozen = $question->contentIsFrozen();
                            @endphp

                            <li class="flex flex-col gap-3.5 p-4 transition-colors duration-150 hover:bg-surface-2/40 sm:flex-row sm:items-center sm:justify-between sm:px-6 sm:py-5">
                                <div class="min-w-0 flex-1 space-y-2">
                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-ink-muted">
                                        @if ($question->competency?->domain)
                                            <span class="inline-flex items-center gap-1.5 font-bold text-ink">
                                                <span class="inline-flex h-5 w-5 items-center justify-center rounded-md bg-surface-2 text-[11px] font-extrabold tabular-nums text-ink-muted">
                                                    {{ $question->competency->domain->domain_number }}
                                                </span>
                                                <span>{{ $question->competency->domain->domain_name }}</span>
                                            </span>
                                        @endif

                                        @if ($question->competency?->competency_code)
                                            <span aria-hidden="true">&middot;</span>
                                            <span class="font-mono font-bold text-ink-muted">{{ $question->competency->competency_code }}</span>
                                        @endif

                                        @if (filled($question->cognitive_level))
                                            <span aria-hidden="true">&middot;</span>
                                            <span>{{ ucfirst($question->cognitive_level) }}</span>
                                        @endif
                                    </div>

                                    <h3 class="line-clamp-2 break-words text-sm font-bold leading-relaxed text-ink sm:text-base">
                                        {{ \Illuminate\Support\Str::limit($question->question_text, 200) }}
                                    </h3>

                                    <div class="flex flex-wrap items-center gap-2">
                                        <x-ui.badge :variant="$question->is_active ? 'success' : 'neutral'">
                                            {{ $question->is_active ? 'Active in practice pool' : 'Inactive' }}
                                        </x-ui.badge>

                                        @if ($isFrozen)
                                            <x-ui.badge variant="info">
                                                Content locked
                                            </x-ui.badge>
                                        @endif
                                    </div>
                                </div>

                                <a
                                    href="{{ route($routePrefix.'.show', $question) }}"
                                    class="inline-flex min-h-11 shrink-0 items-center justify-center rounded-xl border border-line-strong bg-surface px-4 text-sm font-bold text-ink transition-[transform,background-color,border-color] duration-150 ease-out hover:bg-surface-2 active:scale-[0.97] motion-reduce:transition-none"
                                >
                                    View question
                                </a>
                            </li>
                        @empty
                            <li class="px-6 py-10 text-center text-sm">
                                <p class="font-display text-base font-extrabold text-ink">
                                    {{ $hasFilters ? 'No practice questions match these filters.' : 'No practice questions yet.' }}
                                </p>
                                <p class="mt-1 text-ink-muted">
                                    {{ $hasFilters
                                        ? 'Try clearing one of your filters or searching with a different keyword.'
                                        : 'Add a single question or bulk-import an Excel workbook to start building the adaptive practice pool.' }}
                                </p>

                                <div class="mt-4 flex flex-wrap justify-center gap-2">
                                    @if ($hasFilters)
                                        <a
                                            href="{{ route($routePrefix.'.index') }}"
                                            class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line-strong bg-surface px-4 text-sm font-bold text-ink hover:bg-surface-2"
                                        >
                                            Clear all filters
                                        </a>
                                    @else
                                        <a
                                            href="{{ route($routePrefix.'.imports.create') }}"
                                            class="inline-flex min-h-11 items-center justify-center rounded-xl border border-line-strong bg-surface px-4 text-sm font-bold text-ink hover:bg-surface-2"
                                        >
                                            Import Excel / CSV
                                        </a>
                                        <a
                                            href="{{ route($routePrefix.'.create') }}"
                                            class="btn-press inline-flex min-h-11 items-center justify-center rounded-xl bg-primary px-4 text-sm font-black text-white"
                                        >
                                            Add practice question
                                        </a>
                                    @endif
                                </div>
                            </li>
                        @endforelse
                    </ul>

                    @if ($questions->hasPages())
                        <div class="border-t border-line bg-surface-2/35">
                            <x-admin.pager :paginator="$questions->fragment('practice-results')" label="Practice questions" />
                        </div>
                    @endif
                </div>
            </section>
        </div>
    </div>
</x-app-layout>
