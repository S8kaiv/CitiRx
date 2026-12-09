<x-app-layout>
    @php
        $summary = $analysis['summary'];
        $exportParams = array_filter([
            'source' => $filters['source'],
            'cohort_id' => $isFaculty ? null : $filters['cohort_id'],
            'domain_id' => $filters['domain_id'],
            'status' => $filters['status'] !== 'all' ? $filters['status'] : null,
            'sort' => $filters['sort'],
        ], fn ($v) => $v !== null && $v !== '');
    @endphp

    <x-slot name="header">
        @if ($isFaculty)
            <x-faculty.page-header title="Item Analysis">
                @if (! $unassignedFaculty)
                    <x-slot:actions>
                        <x-ui.button variant="secondary" :href="route('faculty.item-analysis.export', $exportParams)">
                            Export Item Analysis (.xlsx)
                        </x-ui.button>
                    </x-slot:actions>
                @endif
            </x-faculty.page-header>
        @else
            <x-ui.page-header title="Item Analysis">
                <x-slot:actions>
                    <x-ui.button variant="secondary" :href="route('dean.item-analysis.export', $exportParams)">
                        Export Item Analysis (.xlsx)
                    </x-ui.button>
                </x-slot:actions>
            </x-ui.page-header>
        @endif
    </x-slot>

    <div class="mx-auto max-w-7xl space-y-6 px-4 py-6 sm:px-6 lg:px-8">
        @if ($unassignedFaculty)
            <x-ui.card class="py-10 text-center">
                <p class="font-display text-base font-extrabold text-ink">No cohort assigned yet</p>
                <p class="mt-1 text-sm text-ink-muted">Once an administrator assigns you to a cohort, item-level analytics for your students will appear here.</p>
            </x-ui.card>
        @else
            {{-- Source Tabs --}}
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="inline-flex flex-wrap gap-1.5 rounded-2xl border border-line bg-surface p-1.5" role="tablist" aria-label="Assessment source">
                    @foreach ($sources as $key => $label)
                        <a
                            href="{{ route($routePrefix.'.item-analysis.index', array_filter(['source' => $key, 'cohort_id' => $isFaculty ? null : $filters['cohort_id']])) }}"
                            role="tab"
                            aria-selected="{{ $filters['source'] === $key ? 'true' : 'false' }}"
                            class="inline-flex min-h-[38px] items-center rounded-xl px-3.5 py-1.5 font-display text-xs font-bold transition-colors duration-150 ease-out {{ $filters['source'] === $key ? 'bg-primary-strong text-white shadow-2xs' : 'text-ink-muted hover:text-ink' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>

                <p class="text-xs font-semibold text-ink-muted">
                    Scope: <strong class="text-ink">{{ $analysis['scope_label'] }}</strong>
                    &middot; <span class="tabular-nums">{{ number_format($analysis['session_count']) }}</span> completed {{ \Illuminate\Support\Str::plural('session', $analysis['session_count']) }}
                </p>
            </div>

            {{-- KPI Strip --}}
            <dl class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-2xl border border-line bg-surface p-4 shadow-2xs">
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">Items Analyzed</dt>
                    <dd class="mt-1 font-display text-2xl font-extrabold tabular-nums text-ink">{{ number_format($summary['total_items']) }}</dd>
                    <p class="mt-0.5 text-xs text-ink-muted">Avg accuracy: <strong class="tabular-nums text-ink">{{ $summary['avg_p'] !== null ? $summary['avg_p'].'%' : '—' }}</strong></p>
                </div>

                <div class="rounded-2xl border border-line bg-surface p-4 shadow-2xs">
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-success-ink">Optimal (30–80%)</dt>
                    <dd class="mt-1 font-display text-2xl font-extrabold tabular-nums text-success-ink">{{ number_format($summary['optimal']) }}</dd>
                    <p class="mt-0.5 text-xs text-ink-muted">Ideal PhLE difficulty</p>
                </div>

                <div class="rounded-2xl border border-line bg-surface p-4 shadow-2xs">
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-danger-ink">Flagged / Review</dt>
                    <dd class="mt-1 font-display text-2xl font-extrabold tabular-nums text-danger-ink">{{ number_format($summary['flagged']) }}</dd>
                    <p class="mt-0.5 text-xs text-ink-muted">Hard, weak D, or miskey risk</p>
                </div>

                <div class="rounded-2xl border border-line bg-surface p-4 shadow-2xs">
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">Difficult / Easy</dt>
                    <dd class="mt-1 font-display text-2xl font-extrabold tabular-nums text-ink">
                        {{ number_format($summary['difficult']) }} <span class="text-sm font-semibold text-ink-muted">/ {{ number_format($summary['easy']) }}</span>
                    </dd>
                    <p class="mt-0.5 text-xs text-ink-muted">&lt;30% hard &middot; &gt;80% easy</p>
                </div>
            </dl>

            {{-- Filters Bar --}}
            <x-ui.card>
                <form method="GET" action="{{ route($routePrefix.'.item-analysis.index') }}" class="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">
                    <input type="hidden" name="source" value="{{ $filters['source'] }}">

                    @if (! $isFaculty)
                        <div>
                            <label for="ia-cohort" class="mb-1 block text-xs font-bold text-ink">Cohort</label>
                            <select id="ia-cohort" name="cohort_id" onchange="this.form.submit()" class="ui-field-control">
                                <option value="">All cohorts</option>
                                @foreach ($cohorts as $cohort)
                                    <option value="{{ $cohort->cohort_id }}" @selected($filters['cohort_id'] === $cohort->cohort_id)>
                                        {{ $cohort->cohort_name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div>
                        <label for="ia-domain" class="mb-1 block text-xs font-bold text-ink">PhLE Subject</label>
                        <select id="ia-domain" name="domain_id" onchange="this.form.submit()" class="ui-field-control">
                            <option value="">All 6 subjects</option>
                            @foreach ($domains as $domain)
                                <option value="{{ $domain->domain_id }}" @selected((int) $filters['domain_id'] === (int) $domain->domain_id)>
                                    {{ $domain->domain_number }}. {{ $domain->domain_name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="ia-status" class="mb-1 block text-xs font-bold text-ink">Status</label>
                        <select id="ia-status" name="status" onchange="this.form.submit()" class="ui-field-control">
                            <option value="all" @selected($filters['status'] === 'all')>All items</option>
                            <option value="flagged" @selected($filters['status'] === 'flagged')>Flagged / Needs review</option>
                            <option value="difficult" @selected($filters['status'] === 'difficult')>Difficult (&lt;30%)</option>
                            <option value="optimal" @selected($filters['status'] === 'optimal')>Optimal (30–80%)</option>
                            <option value="easy" @selected($filters['status'] === 'easy')>Easy (&gt;80%)</option>
                        </select>
                    </div>

                    <div>
                        <label for="ia-sort" class="mb-1 block text-xs font-bold text-ink">Sort by</label>
                        <select id="ia-sort" name="sort" onchange="this.form.submit()" class="ui-field-control">
                            <option value="hardest" @selected($filters['sort'] === 'hardest')>Hardest first (lowest p)</option>
                            <option value="lowest_d" @selected($filters['sort'] === 'lowest_d')>Lowest discrimination (D)</option>
                            <option value="most_attempted" @selected($filters['sort'] === 'most_attempted')>Most attempted</option>
                            <option value="position" @selected($filters['sort'] === 'position')>Item number</option>
                        </select>
                    </div>

                    <div class="flex items-end gap-2">
                        <x-ui.button type="submit" variant="secondary" class="w-full justify-center">Apply</x-ui.button>
                    </div>
                </form>

                <details class="mt-4 border-t border-line pt-3 text-xs text-ink-muted">
                    <summary class="cursor-pointer font-bold text-ink select-none">How to read Difficulty (p) &amp; Discrimination (D) ▾</summary>
                    <p class="mt-2 leading-relaxed">
                        <strong class="text-ink">Difficulty (p)</strong> is the share of students who answered correctly (<strong>30%–80%</strong> is optimal).
                        <strong class="text-ink">Discrimination (D)</strong> compares the top 27% vs. bottom 27% of exam scorers (<strong>≥ 0.30</strong> strong, <strong>&lt; 0.00</strong> flagged for possible miskey or ambiguity; requires ≥10 completed exams).
                    </p>
                </details>
            </x-ui.card>

            {{-- Item Cards --}}
            @if ($items->isEmpty())
                <x-ui.card class="py-12 text-center">
                    <p class="font-display text-base font-extrabold text-ink">No item data matches these filters yet</p>
                    <p class="mt-1 text-sm text-ink-muted">Once students complete {{ $analysis['source_label'] }} sessions, item difficulty and distractor patterns will appear here.</p>
                </x-ui.card>
            @else
                <div class="space-y-4">
                    @foreach ($items as $item)
                        @php
                            $diffVariant = match ($item['difficulty_key']) {
                                'optimal' => 'success',
                                'difficult' => 'danger',
                                default => 'warning',
                            };
                            $discVariant = match ($item['disc_key']) {
                                'strong' => 'success',
                                'flagged' => 'danger',
                                'weak' => 'warning',
                                default => 'neutral',
                            };
                        @endphp

                        <x-ui.card class="space-y-4" x-data="{ showRationale: false }">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div class="min-w-0 flex-1 space-y-1">
                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                        @if ($item['form_position'])
                                            <span class="rounded-lg bg-surface-2 px-2 py-0.5 font-mono font-bold text-ink">Item #{{ $item['form_position'] }}</span>
                                        @endif
                                        <span class="font-bold text-primary-ink">{{ $item['domain_name'] }}</span>
                                        <span class="text-ink-muted">&middot; {{ $item['competency_title'] }}</span>
                                    </div>
                                    <h3 class="font-display text-sm font-extrabold leading-relaxed text-ink sm:text-base">
                                        {{ $item['question_text'] }}
                                    </h3>
                                </div>

                                <div class="flex shrink-0 flex-wrap items-center gap-2">
                                    <x-ui.badge :variant="$diffVariant">
                                        p = {{ number_format($item['p'], 2) }} ({{ $item['correct_pct'] }}%) · {{ $item['difficulty_label'] }}
                                    </x-ui.badge>
                                    <x-ui.badge :variant="$discVariant">
                                        D = {{ $item['d'] !== null ? number_format($item['d'], 2) : '—' }} · {{ $item['disc_label'] }}
                                    </x-ui.badge>
                                </div>
                            </div>

                            @if (! empty($item['flags']))
                                <div class="rounded-xl border border-danger-strong/30 bg-danger-tint/40 px-3.5 py-2.5 text-xs font-semibold text-danger-ink">
                                    {{ implode(' · ', $item['flags']) }}
                                </div>
                            @endif

                            {{-- A / B / C / D Distractor Bars --}}
                            <div class="grid gap-2 sm:grid-cols-2">
                                @foreach ($item['choices'] as $choice)
                                    <div class="rounded-xl border p-3 {{ $choice['is_correct'] ? 'border-success-strong/40 bg-success-tint/30' : ($choice['over_attractive'] ? 'border-danger-strong/40 bg-danger-tint/30' : 'border-line bg-surface-2/40') }}">
                                        <div class="flex items-start justify-between gap-2 text-xs">
                                            <span class="min-w-0 flex-1 text-ink">
                                                <strong class="font-mono">{{ $choice['letter'] }}.</strong>
                                                {{ $choice['text'] }}
                                                @if ($choice['is_correct'])
                                                    <span class="ml-1 font-bold text-success-ink">(Correct)</span>
                                                @elseif ($choice['over_attractive'])
                                                    <span class="ml-1 font-bold text-danger-ink">(Common trap)</span>
                                                @elseif ($choice['non_functioning'])
                                                    <span class="ml-1 font-semibold text-ink-muted">(Rarely picked)</span>
                                                @endif
                                            </span>
                                            <span class="shrink-0 font-mono font-bold tabular-nums text-ink">
                                                {{ $choice['pct'] }}% <span class="font-normal text-ink-muted">({{ $choice['count'] }})</span>
                                            </span>
                                        </div>
                                        <div class="mt-2 h-1.5 overflow-hidden rounded-full bg-surface-2">
                                            <div
                                                class="h-full rounded-full {{ $choice['is_correct'] ? 'bg-success-strong' : ($choice['over_attractive'] ? 'bg-danger-strong' : 'bg-line-strong') }}"
                                                style="width: {{ min(100, max(0, $choice['pct'])) }}%"
                                            ></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line pt-3 text-xs text-ink-muted">
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                                    <span><strong class="tabular-nums text-ink">{{ $item['attempts'] }}</strong> attempts</span>
                                    @if ($item['unanswered_count'] > 0)
                                        <span>&middot; <strong class="tabular-nums text-ink">{{ $item['unanswered_count'] }}</strong> unanswered</span>
                                    @endif
                                    @if ($item['avg_seconds'] !== null)
                                        <span>&middot; Avg time: <strong class="tabular-nums text-ink">{{ $item['avg_seconds'] }}s</strong></span>
                                    @endif
                                </div>

                                @if (filled($item['rationale']))
                                    <button
                                        type="button"
                                        @click="showRationale = !showRationale"
                                        class="font-bold text-primary-ink hover:underline"
                                    >
                                        <span x-text="showRationale ? 'Hide rationale ▴' : 'View rationale ▾'">View rationale ▾</span>
                                    </button>
                                @endif
                            </div>

                            @if (filled($item['rationale']))
                                <div x-show="showRationale" x-cloak class="rounded-xl border border-line bg-surface-2/60 p-3.5 text-xs leading-relaxed text-ink">
                                    <strong class="block font-display text-[11px] uppercase tracking-wider text-ink-muted">Rationale</strong>
                                    <p class="mt-1">{{ $item['rationale'] }}</p>
                                </div>
                            @endif
                        </x-ui.card>
                    @endforeach
                </div>

                <div>{{ $items->links() }}</div>
            @endif
        @endif
    </div>
</x-app-layout>
