<x-app-layout>
    <x-slot name="header">
        <x-ui.page-header title="Micro Pearls" />
    </x-slot>

    @php
        $selectedDomain = $domains->firstWhere('domain_id', $filters['domain_id']);
        $competencyDomains = $selectedDomain
            ? $domains->where('domain_id', $selectedDomain->domain_id)
            : $domains;

        $searchParameters = $filters['q'] !== '' ? ['q' => $filters['q']] : [];
        $hasFilters = $searchParameters !== []
            || $filters['domain_id'] !== null
            || $filters['competency_id'] !== null;

        $resultsTitle = $searchParameters !== []
            ? 'Search results'
            : ($selectedDomain?->domain_name ?? 'All pearls');

        $total = $pearls->total();
        $allCount = $domainCounts->sum();

        $items = collect([[
            'name' => 'All pearls',
            'url' => route('pearls.index', $searchParameters),
            'count' => number_format($allCount).' '.\Illuminate\Support\Str::plural('pearl', $allCount),
            'selected' => $selectedDomain === null,
        ]])->concat($domains->map(function ($domain) use ($domainCounts, $searchParameters, $selectedDomain) {
            $count = (int) $domainCounts->get($domain->domain_id, 0);

            return [
                'name' => $domain->domain_name,
                'url' => route('pearls.index', $searchParameters + ['domain_id' => $domain->domain_id]),
                'count' => number_format($count).' '.\Illuminate\Support\Str::plural('pearl', $count),
                'selected' => $selectedDomain?->is($domain) ?? false,
            ];
        }));
    @endphp

    <div class="mx-auto max-w-7xl px-4 pb-8 pt-6 sm:px-6 lg:px-8">
        <div class="grid items-start gap-5 lg:grid-cols-[18rem_minmax(0,1fr)] xl:grid-cols-[21.5rem_minmax(0,1fr)]">
            <x-ui.domain-picker
                title="Browse by domain"
                hint="Choose a domain to filter Micro Pearls."
                :items="$items"
                :current="$selectedDomain?->domain_name ?? 'All pearls'"
                icon="pearls"
            />

            <div class="min-w-0 space-y-4">
                <div class="rounded-2xl border border-line bg-surface p-3 shadow-[0_5px_0_rgb(var(--color-line))] sm:p-4">
                    <form method="GET" action="{{ route('pearls.index') }}"
                        role="search" aria-label="Search Micro Pearls" class="space-y-3">
                        @if ($filters['domain_id'] !== null)
                            <input type="hidden" name="domain_id" value="{{ $filters['domain_id'] }}">
                        @endif

                        <div class="flex items-stretch gap-2">
                            <div class="relative min-w-0 flex-1">
                                <label for="pearl-search" class="sr-only">Search Micro Pearls</label>
                                <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2" stroke-linecap="round"
                                    class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-primary-ink">
                                    <circle cx="10.5" cy="10.5" r="6.5" />
                                    <path d="m16 16 4 4" />
                                </svg>
                                <input id="pearl-search" type="search" name="q" value="{{ $filters['q'] }}"
                                    maxlength="100" placeholder="Search topics, keywords, or codes"
                                    class="min-h-11 w-full rounded-xl border border-line-strong bg-surface-2 py-2 pl-9 pr-3 text-sm text-ink placeholder:text-ink-muted focus:border-primary focus:ring-primary">
                            </div>

                            <button type="submit"
                                class="mb-1 min-h-11 shrink-0 rounded-xl border border-line-strong bg-primary-tint px-3 text-sm font-bold text-primary-ink shadow-[0_4px_0_rgb(var(--color-line-strong))] hover:bg-surface-2 active:translate-y-[3px] active:shadow-[0_1px_0_rgb(var(--color-line-strong))] sm:px-4">
                                Search
                            </button>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <label for="pearl-competency" class="sr-only">Competency</label>
                            <select id="pearl-competency" name="competency_id" onchange="this.form.requestSubmit()"
                                class="min-h-11 w-full rounded-xl border border-line-strong bg-surface-2 py-2 pl-3 pr-8 text-sm text-ink focus:border-primary focus:ring-primary sm:w-80">
                                <option value="">All competencies</option>
                                @foreach ($competencyDomains as $domain)
                                    <optgroup label="{{ $domain->domain_name }}">
                                        @foreach ($domain->competencies as $competency)
                                            <option value="{{ $competency->competency_id }}"
                                                @selected($filters['competency_id'] === $competency->competency_id)>
                                                {{ $competency->competency_code }} — {{ $competency->title }}
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>

                            @if ($hasFilters)
                                <a href="{{ route('pearls.index') }}"
                                    class="inline-flex min-h-11 items-center px-2 text-sm font-semibold text-primary-ink hover:underline">
                                    Clear filters
                                </a>
                            @endif
                        </div>
                    </form>
                </div>

                <section aria-labelledby="pearl-results-title"
                    class="overflow-hidden rounded-2xl border border-line bg-surface shadow-[0_5px_0_rgb(var(--color-line))]">
                    <div class="flex items-center justify-between gap-3 px-4 py-3 sm:px-5">
                        <h2 id="pearl-results-title" class="font-display text-sm font-extrabold text-ink">{{ $resultsTitle }}</h2>
                        <p class="shrink-0 text-xs tabular-nums text-ink-muted sm:text-sm">
                            @if ($pearls->hasPages() && $pearls->isNotEmpty())
                                {{ number_format($pearls->firstItem()) }}–{{ number_format($pearls->lastItem()) }} of
                            @endif
                            {{ number_format($total) }} {{ \Illuminate\Support\Str::plural('pearl', $total) }}
                        </p>
                    </div>

                    @if ($pearls->isEmpty())
                        <div class="border-t border-line px-4 py-6 sm:px-5">
                            <p class="font-display text-sm font-bold text-ink">No published pearls found</p>

                            @if ($hasFilters)
                                <p class="mt-1 text-sm text-ink-muted">Try a shorter search or clear your filters.</p>
                            @endif

                            @if ($pearls->currentPage() > 1 && $total > 0)
                                <a href="{{ $pearls->url(1) }}" class="mt-3 inline-block text-sm font-semibold text-primary-ink hover:underline">
                                    Go to the first page
                                </a>
                            @endif
                        </div>
                    @else
                        <ul class="divide-y divide-line border-t border-line">
                            @foreach ($pearls as $pearl)
                                <li>
                                    <a href="{{ route('pearls.show', $pearl) }}"
                                        class="group flex min-h-14 items-center gap-3 px-4 py-3 hover:bg-surface-2 focus-visible:outline focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-primary sm:px-5">
                                        <span class="hidden w-14 shrink-0 rounded-md bg-primary-tint px-1 py-1 text-center text-xs font-bold text-primary-ink sm:inline-block">
                                            {{ $pearl->competency->competency_code }}
                                        </span>

                                        <span class="min-w-0 flex-1">
                                            <span class="block break-words font-display text-sm font-bold leading-snug text-ink">
                                                {{ $pearl->title }}
                                            </span>
                                            <span class="mt-1 block text-xs leading-snug text-ink-muted">
                                                <span class="sm:hidden">{{ $pearl->competency->competency_code }} · </span>
                                                {{ $pearl->competency->title }}
                                                @if ($pearl->is_ai_generated)
                                                    · AI-assisted, human-reviewed
                                                @endif
                                            </span>
                                        </span>

                                        @if ($pearl->estimated_read_seconds > 0)
                                            <span class="shrink-0 text-xs tabular-nums text-ink-muted">
                                                @if ($pearl->estimated_read_seconds < 60)
                                                    {{ $pearl->estimated_read_seconds }} sec
                                                @else
                                                    ~{{ (int) round($pearl->estimated_read_seconds / 60) }} min
                                                @endif
                                            </span>
                                        @endif

                                        <span aria-hidden="true" class="mb-1 shrink-0 rounded-lg border border-primary-ink/25 bg-primary-tint px-2 py-1.5 text-xs font-bold text-primary-ink shadow-[0_4px_0_rgb(var(--color-line-strong))] group-active:translate-y-[3px] group-active:shadow-[0_1px_0_rgb(var(--color-line-strong))] motion-safe:transition-[transform,box-shadow] motion-safe:duration-100">
                                            Read
                                        </span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>

                        @if ($pearls->hasPages())
                            <nav aria-label="Micro Pearls results pages"
                                class="grid grid-cols-3 items-center gap-2 border-t border-line px-4 py-3 text-sm sm:px-5">
                                @if ($pearls->onFirstPage())
                                    <span class="justify-self-start px-2 py-2 text-ink-muted opacity-60" aria-disabled="true">Previous</span>
                                @else
                                    <a href="{{ $pearls->previousPageUrl() }}" rel="prev"
                                        class="mb-1 inline-flex min-h-11 items-center justify-self-start rounded-lg border border-line bg-surface-2 px-2 font-semibold text-ink shadow-[0_4px_0_rgb(var(--color-line-strong))] hover:bg-primary-tint active:translate-y-[3px] active:shadow-[0_1px_0_rgb(var(--color-line-strong))] sm:px-3">
                                        Previous
                                    </a>
                                @endif

                                <span class="text-center text-xs tabular-nums text-ink-muted sm:text-sm">
                                    Page {{ $pearls->currentPage() }} of {{ $pearls->lastPage() }}
                                </span>

                                @if ($pearls->hasMorePages())
                                    <a href="{{ $pearls->nextPageUrl() }}" rel="next"
                                        class="mb-1 inline-flex min-h-11 items-center justify-self-end rounded-lg border border-line bg-surface-2 px-2 font-semibold text-ink shadow-[0_4px_0_rgb(var(--color-line-strong))] hover:bg-primary-tint active:translate-y-[3px] active:shadow-[0_1px_0_rgb(var(--color-line-strong))] sm:px-3">
                                        Next
                                    </a>
                                @else
                                    <span class="justify-self-end px-2 py-2 text-ink-muted opacity-60" aria-disabled="true">Next</span>
                                @endif
                            </nav>
                        @endif
                    @endif
                </section>
            </div>
        </div>
    </div>
</x-app-layout>
