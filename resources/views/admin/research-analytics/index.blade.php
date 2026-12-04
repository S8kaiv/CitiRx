<x-app-layout surface="admin">
    <x-slot name="header">
        <x-admin.page-header title="Research Analytics">
            <x-slot:actions>
                <x-ui.button variant="ghost" :href="route('admin.research-participants.index')" class="print:hidden">
                    Participant scope
                </x-ui.button>

                <x-ui.button variant="secondary" type="button" onclick="window.print()"
                    class="print:hidden transition-[background-color,border-color,transform] duration-150 ease-out active:scale-[0.98] motion-reduce:transform-none">
                    Print / Save PDF
                </x-ui.button>

                <x-ui.button variant="primary" :href="route('admin.research-analytics.export')"
                    class="print:hidden transition-[background-color,border-color,transform] duration-150 ease-out active:scale-[0.98] motion-reduce:transform-none">
                    Download Excel (.xlsx)
                </x-ui.button>
            </x-slot:actions>
        </x-admin.page-header>
    </x-slot>

    @php
        $primary = $report['primary'];
        $primaryWilcoxon = $primary['wilcoxon'];
        $primaryPairs = $report['funnel']['paired_complete'];
        $sensitivityPairs = $report['funnel']['paired_finalized'];
        $meanDiff = $primary['diff']['mean'];
        $preMean = $primary['pre']['mean'];
        $postMean = $primary['post']['mean'];
        $pValue = $primaryWilcoxon['p_value'];
        $hasPairs = $primaryPairs > 0 && $primaryWilcoxon['n'] > 0;
        $isSignificant = $hasPairs && $pValue < 0.05;

        $significanceLabel = match (true) {
            ! $hasPairs => 'Awaiting paired data',
            $isSignificant => 'Significant (p < 0.05)',
            default => 'Not significant (p ≥ 0.05)',
        };

        $significanceVariant = match (true) {
            ! $hasPairs => 'warning',
            $isSignificant => 'success',
            default => 'neutral',
        };

        $cohortRows = collect($report['cohorts'])->values();
        $cohortYears = $cohortRows->pluck('academic_year')->filter()->unique()->sortDesc()->values();
    @endphp

    <div class="admin-surface py-6 sm:pb-8">
        <div class="mx-auto max-w-7xl space-y-5 px-4 sm:px-6 lg:px-8">

            {{-- TIER 1: Executive Key Findings (Highest Hierarchy) --}}
            <section aria-labelledby="key-findings-heading"
                class="overflow-hidden rounded-2xl border border-primary/25 bg-surface">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-line bg-primary-tint/35 px-5 py-3.5">
                    <h2 id="key-findings-heading" class="font-display text-sm font-extrabold text-ink">
                        Key findings · Primary complete-case analysis
                    </h2>

                    <x-ui.badge :variant="$significanceVariant">
                        {{ $significanceLabel }}
                    </x-ui.badge>
                </div>

                <dl class="grid divide-y divide-line sm:grid-cols-3 sm:divide-x sm:divide-y-0">
                    <div class="p-5">
                        <dt class="text-xs font-bold uppercase tracking-wider text-ink-muted">
                            Average score change
                        </dt>
                        <dd class="mt-1.5 font-display text-3xl font-extrabold tabular-nums {{ match (true) {
                            $meanDiff === null => 'text-ink-muted',
                            $meanDiff > 0 => 'text-success-ink',
                            $meanDiff < 0 => 'text-danger-ink',
                            default => 'text-ink',
                        } }}">
                            @if ($meanDiff === null)
                                —
                            @else
                                {{ $meanDiff > 0 ? '+' : '' }}{{ number_format($meanDiff, 2) }}%
                            @endif
                        </dd>
                        <dd class="mt-1.5 text-xs tabular-nums text-ink-muted">
                            @if ($preMean !== null && $postMean !== null)
                                Pre-test {{ number_format($preMean, 2) }}% &rarr; Post-test {{ number_format($postMean, 2) }}%
                            @else
                                Appears once paired students finish both forms
                            @endif
                        </dd>
                    </div>

                    <div class="p-5">
                        <dt class="text-xs font-bold uppercase tracking-wider text-ink-muted">
                            Wilcoxon p-value
                        </dt>
                        <dd class="mt-1.5 font-display text-3xl font-extrabold tabular-nums text-ink">
                            @if (! $hasPairs)
                                —
                            @else
                                {{ $pValue < 0.000001 ? '<0.000001' : number_format($pValue, 6) }}
                            @endif
                        </dd>
                        <dd class="mt-1.5 text-xs text-ink-muted">
                            Two-sided test across {{ number_format($primaryWilcoxon['n']) }} nonzero {{ str('pair')->plural($primaryWilcoxon['n']) }}
                        </dd>
                    </div>

                    <div class="p-5">
                        <dt class="text-xs font-bold uppercase tracking-wider text-ink-muted">
                            Primary complete pairs
                        </dt>
                        <dd class="mt-1.5 font-display text-3xl font-extrabold tabular-nums text-ink">
                            {{ number_format($primaryPairs) }}
                        </dd>
                        <dd class="mt-1.5 text-xs tabular-nums text-ink-muted">
                            {{ number_format($report['funnel']['pre_completed']) }} eligible pre-tests
                            &middot; {{ number_format($sensitivityPairs) }} finalized pairs
                        </dd>
                    </div>
                </dl>

                <div class="flex flex-wrap items-center justify-between gap-2 border-t border-line bg-surface-2/50 px-5 py-3 text-xs text-ink-muted">
                    <p>
                        Generated <strong class="text-ink">{{ $report['generated_at']->toDayDateTimeString() }}</strong>
                        from <strong class="font-mono text-ink">{{ $report['form_versions']['pre_test'] }}</strong>
                        and <strong class="font-mono text-ink">{{ $report['form_versions']['post_test'] }}</strong>.
                    </p>
                    <p>Aggregate data only · No student identities shown</p>
                </div>
            </section>

            {{-- TIER 2: Primary & Sensitivity Analysis (1-click switcher on screen; both shown in Print/PDF) --}}
            <section aria-labelledby="overall-analysis-heading" x-data="{ analysisMode: 'primary' }" class="space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 id="overall-analysis-heading" class="font-display text-lg font-extrabold text-ink">
                        Overall scores &amp; Wilcoxon test
                    </h2>

                    <div role="tablist" aria-label="Analysis population"
                        class="print:hidden inline-flex flex-wrap gap-1 rounded-2xl border border-line bg-surface p-1">
                        <button
                            type="button"
                            role="tab"
                            x-on:click="analysisMode = 'primary'"
                            x-bind:aria-selected="analysisMode === 'primary' ? 'true' : 'false'"
                            x-bind:class="analysisMode === 'primary'
                                ? 'border-primary/30 bg-primary-tint text-primary-ink'
                                : 'border-transparent text-ink-muted hover:bg-surface-2 hover:text-ink'"
                            class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border px-3.5 text-xs font-bold transition-[background-color,border-color,color,transform] duration-150 ease-out active:scale-[0.98] motion-reduce:transform-none"
                        >
                            <span>Primary · Complete cases</span>
                            <span class="tabular-nums opacity-80">({{ number_format($primaryPairs) }})</span>
                        </button>

                        <button
                            type="button"
                            role="tab"
                            x-on:click="analysisMode = 'sensitivity'"
                            x-bind:aria-selected="analysisMode === 'sensitivity' ? 'true' : 'false'"
                            x-bind:class="analysisMode === 'sensitivity'
                                ? 'border-primary/30 bg-primary-tint text-primary-ink'
                                : 'border-transparent text-ink-muted hover:bg-surface-2 hover:text-ink'"
                            class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border px-3.5 text-xs font-bold transition-[background-color,border-color,color,transform] duration-150 ease-out active:scale-[0.98] motion-reduce:transform-none"
                        >
                            <span>Sensitivity · All finalized pairs</span>
                            <span class="tabular-nums opacity-80">({{ number_format($sensitivityPairs) }})</span>
                        </button>
                    </div>
                </div>

                {{-- Primary panels --}}
                <div x-show="analysisMode === 'primary'" class="grid gap-5 print:!grid xl:grid-cols-2">
                    @include('admin.research-analytics.partials.descriptives', [
                        'title' => 'Overall scores (Primary)',
                        'subtitle' => 'Eligible paired students who answered all 100 post-test items.',
                        'analysis' => $report['primary'],
                    ])

                    @include('admin.research-analytics.partials.wilcoxon', [
                        'title' => 'Wilcoxon signed-rank test (Primary)',
                        'subtitle' => 'Checks whether the Pre-test to Post-test score shift is statistically reliable.',
                        'analysis' => $report['primary'],
                    ])
                </div>

                {{-- Sensitivity panels --}}
                <div x-show="analysisMode === 'sensitivity'" x-cloak class="grid gap-5 print:!grid xl:grid-cols-2">
                    @include('admin.research-analytics.partials.descriptives', [
                        'title' => 'Overall scores (Sensitivity)',
                        'subtitle' => 'Every eligible finalized pair, including attempts with unanswered post-test items.',
                        'analysis' => $report['sensitivity'],
                    ])

                    @include('admin.research-analytics.partials.wilcoxon', [
                        'title' => 'Wilcoxon signed-rank test (Sensitivity)',
                        'subtitle' => 'Checks robustness when incomplete post-test submissions are included.',
                        'analysis' => $report['sensitivity'],
                    ])
                </div>
            </section>

            {{-- TIER 3: Results by PhLE Subject (Cards on mobile, Table on desktop & print) --}}
            <x-admin.panel id="per-domain-analysis-heading" title="Results by PhLE subject"
                description="Primary complete-case comparison across each Pharmacy Licensure Exam domain.">
                {{-- Mobile & Tablet cards --}}
                <ul class="grid gap-3 print:hidden sm:grid-cols-2 lg:hidden">
                    @foreach ($report['primary']['per_domain'] as $row)
                        @php
                            $domainDiff = $row['diff']['mean'];
                        @endphp

                        <li class="flex flex-col justify-between rounded-xl border border-line bg-surface-2/40 p-3.5">
                            <div class="flex items-start justify-between gap-2">
                                <h3 class="text-sm font-bold leading-snug text-ink">
                                    <span class="mr-1 inline-flex h-5 w-5 items-center justify-center rounded-md bg-surface text-xs font-extrabold tabular-nums text-ink-muted">
                                        {{ $row['domain_number'] }}
                                    </span>
                                    {{ $row['domain_name'] }}
                                </h3>

                                <x-ui.badge :variant="$row['significant_at_05'] ? 'success' : 'neutral'" class="shrink-0">
                                    {{ $row['significant_at_05'] ? 'Significant' : 'Not sig.' }}
                                </x-ui.badge>
                            </div>

                            <dl class="mt-3 grid grid-cols-3 gap-2 rounded-lg bg-surface p-2.5 text-center">
                                <div>
                                    <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Pre avg</dt>
                                    <dd class="mt-0.5 font-mono text-sm font-bold tabular-nums text-ink">
                                        {{ $row['pre']['mean'] === null ? '—' : number_format($row['pre']['mean'], 2) }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Post avg</dt>
                                    <dd class="mt-0.5 font-mono text-sm font-bold tabular-nums text-ink">
                                        {{ $row['post']['mean'] === null ? '—' : number_format($row['post']['mean'], 2) }}
                                    </dd>
                                </div>
                                <div>
                                    <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Change</dt>
                                    <dd class="mt-0.5 font-mono text-sm font-extrabold tabular-nums {{ match (true) {
                                        $domainDiff === null => 'text-ink-muted',
                                        $domainDiff > 0 => 'text-success-ink',
                                        $domainDiff < 0 => 'text-danger-ink',
                                        default => 'text-ink',
                                    } }}">
                                        @if ($domainDiff === null)
                                            —
                                        @else
                                            {{ $domainDiff > 0 ? '+' : '' }}{{ number_format($domainDiff, 2) }}
                                        @endif
                                    </dd>
                                </div>
                            </dl>

                            <p class="mt-2.5 flex flex-wrap gap-x-3 gap-y-0.5 text-[11px] tabular-nums text-ink-muted">
                                <span>N = {{ $row['n_pairs'] }}</span>
                                <span>W = {{ number_format($row['wilcoxon']['w_statistic'], 2) }}</span>
                                <span>Adj p = {{ $row['bonferroni_p_value'] < 0.000001 ? '<0.000001' : number_format($row['bonferroni_p_value'], 4) }}</span>
                            </p>
                        </li>
                    @endforeach
                </ul>

                {{-- Desktop & Print table --}}
                <div class="hidden overflow-hidden rounded-xl border border-line print:block lg:block">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-line bg-surface-2 text-left text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                                <th class="px-4 py-2.5">PhLE Subject</th>
                                <th class="px-3 py-2.5 text-right">Pairs</th>
                                <th class="px-3 py-2.5 text-right">Pre avg</th>
                                <th class="px-3 py-2.5 text-right">Post avg</th>
                                <th class="px-3 py-2.5 text-right">Change</th>
                                <th class="px-3 py-2.5 text-right">W</th>
                                <th class="px-3 py-2.5 text-right">Raw p</th>
                                <th class="px-3 py-2.5 text-right">Adj. p</th>
                                <th class="px-4 py-2.5 text-right">Significant</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-line bg-surface">
                            @foreach ($report['primary']['per_domain'] as $row)
                                @php
                                    $domainDiff = $row['diff']['mean'];
                                @endphp

                                <tr class="transition-colors duration-150 hover:bg-surface-2/50">
                                    <td class="px-4 py-2.5 font-bold text-ink">
                                        <span class="mr-1.5 inline-flex h-5 w-5 items-center justify-center rounded-md bg-surface-2 text-xs font-extrabold tabular-nums text-ink-muted">
                                            {{ $row['domain_number'] }}
                                        </span>
                                        {{ $row['domain_name'] }}
                                    </td>
                                    <td class="px-3 py-2.5 text-right tabular-nums text-ink-muted">
                                        {{ $row['n_pairs'] }}
                                    </td>
                                    <td class="px-3 py-2.5 text-right font-mono tabular-nums text-ink">
                                        {{ $row['pre']['mean'] === null ? '—' : number_format($row['pre']['mean'], 2) }}
                                    </td>
                                    <td class="px-3 py-2.5 text-right font-mono tabular-nums text-ink">
                                        {{ $row['post']['mean'] === null ? '—' : number_format($row['post']['mean'], 2) }}
                                    </td>
                                    <td class="px-3 py-2.5 text-right font-mono font-bold tabular-nums {{ match (true) {
                                        $domainDiff === null => 'text-ink-muted',
                                        $domainDiff > 0 => 'text-success-ink',
                                        $domainDiff < 0 => 'text-danger-ink',
                                        default => 'text-ink',
                                    } }}">
                                        @if ($domainDiff === null)
                                            —
                                        @else
                                            {{ $domainDiff > 0 ? '+' : '' }}{{ number_format($domainDiff, 2) }}
                                        @endif
                                    </td>
                                    <td class="px-3 py-2.5 text-right font-mono tabular-nums text-ink-muted">
                                        {{ number_format($row['wilcoxon']['w_statistic'], 2) }}
                                    </td>
                                    <td class="px-3 py-2.5 text-right font-mono tabular-nums text-ink-muted">
                                        {{ $row['wilcoxon']['p_value'] < 0.000001 ? '<0.000001' : number_format($row['wilcoxon']['p_value'], 6) }}
                                    </td>
                                    <td class="px-3 py-2.5 text-right font-mono tabular-nums text-ink">
                                        {{ $row['bonferroni_p_value'] < 0.000001 ? '<0.000001' : number_format($row['bonferroni_p_value'], 6) }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right">
                                        <x-ui.badge :variant="$row['significant_at_05'] ? 'success' : 'neutral'">
                                            {{ $row['significant_at_05'] ? 'Yes' : 'No' }}
                                        </x-ui.badge>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <p class="mt-3 text-xs text-ink-muted">
                    Adjusted p-values use Bonferroni correction (α = .05) to prevent false positives when testing all six subjects together.
                </p>
            </x-admin.panel>

            {{-- TIER 4: Balanced 3-Column Row (Equal-height fixed summary cards) --}}
            <div class="grid gap-5 lg:grid-cols-3">
                {{-- 1. Readiness prediction accuracy --}}
                <x-admin.panel id="readiness-accuracy-heading" title="Readiness accuracy"
                    description="Predicted readiness vs. actual Mock Board score. Lower MAE/RMSE is better."
                    class="flex flex-col">
                    <div class="space-y-3">
                        @foreach ([
                            'primary' => 'Primary complete cases',
                            'sensitivity' => 'All finalized pairs',
                        ] as $key => $label)
                            @php
                                $row = $report['readiness'][$key];
                            @endphp
                            <div class="rounded-xl border border-line bg-surface-2/40 p-3">
                                <div class="flex items-baseline justify-between gap-2">
                                    <h3 class="text-xs font-bold text-ink">{{ $label }}</h3>
                                    <span class="text-[11px] font-bold tabular-nums text-ink-muted">N = {{ $row['n'] }}</span>
                                </div>

                                <dl class="mt-2 grid grid-cols-3 gap-2 rounded-lg bg-surface p-2 text-center">
                                    <div>
                                        <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">MAE</dt>
                                        <dd class="mt-0.5 font-mono text-sm font-bold tabular-nums text-ink">
                                            {{ $row['mae'] === null ? '—' : number_format($row['mae'], 2) }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">RMSE</dt>
                                        <dd class="mt-0.5 font-mono text-sm font-bold tabular-nums text-ink">
                                            {{ $row['rmse'] === null ? '—' : number_format($row['rmse'], 2) }}
                                        </dd>
                                    </div>
                                    <div>
                                        <dt class="text-[10px] font-bold uppercase tracking-wider text-ink-muted">Mean err</dt>
                                        <dd class="mt-0.5 font-mono text-sm font-bold tabular-nums text-ink">
                                            {{ $row['mean_error'] === null ? '—' : number_format($row['mean_error'], 2) }}
                                        </dd>
                                    </div>
                                </dl>
                            </div>
                        @endforeach
                    </div>
                </x-admin.panel>

                {{-- 2. Official participant scope --}}
                <x-admin.panel id="participant-scope-heading" title="Official participant scope"
                    description="Aggregate student counts by study status."
                    class="flex flex-col">
                    <dl class="grid grid-cols-2 gap-2.5">
                        @foreach ($report['eligibility']['participant_status_counts'] as $status => $total)
                            <div class="rounded-xl border border-line bg-surface-2/50 px-3 py-2.5">
                                <dt class="text-[10px] font-bold uppercase leading-tight tracking-wider text-ink-muted">
                                    {{ \App\Models\ResearchParticipant::label($status) }}
                                </dt>
                                <dd class="mt-1 font-display text-xl font-extrabold tabular-nums text-ink">
                                    {{ number_format($total) }}
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </x-admin.panel>

                {{-- 3. Post-test submissions --}}
                <x-admin.panel id="submission-breakdown-heading" title="Post-test submissions"
                    description="How finalized Mock Board attempts ended."
                    class="flex flex-col">
                    <dl class="divide-y divide-line text-sm">
                        @foreach ([
                            'manual_complete' => 'Manual · all answered',
                            'manual_incomplete' => 'Manual · some blank',
                            'expired_complete' => 'Timer expired · complete',
                            'expired_incomplete' => 'Timer expired · blank',
                            'unknown' => 'Missing / legacy',
                        ] as $key => $label)
                            <div class="flex items-baseline justify-between gap-3 py-2.5 first:pt-0 last:pb-0">
                                <dt class="text-ink-muted">{{ $label }}</dt>
                                <dd class="font-mono font-bold tabular-nums text-ink">
                                    {{ number_format($report['breakdown'][$key]) }}
                                </dd>
                            </div>
                        @endforeach
                    </dl>
                </x-admin.panel>
            </div>

            {{-- TIER 5: Full-Width Paginated Cohort Summaries (All rows included in Print/PDF) --}}
            <x-admin.panel id="cohort-summaries-heading" title="Cohort summaries"
                description="Participation and average score change per batch.">
                <div
                    x-data="{
                        rows: @js($cohortRows),
                        query: '',
                        year: '',
                        nonEmptyOnly: false,
                        page: 1,
                        perPage: 10,
                        get filtered() {
                            const q = this.query.trim().toLowerCase();
                            return this.rows.filter((r) => {
                                if (this.year !== '' && r.academic_year !== this.year) return false;
                                if (this.nonEmptyOnly && r.enrolled_students === 0 && r.paired_complete === 0) return false;
                                if (q === '') return true;
                                return (r.cohort_name || '').toLowerCase().includes(q)
                                    || (r.academic_year || '').toLowerCase().includes(q);
                            });
                        },
                        get totalPages() {
                            return Math.max(1, Math.ceil(this.filtered.length / this.perPage));
                        },
                        get paged() {
                            const start = (this.page - 1) * this.perPage;
                            return this.filtered.slice(start, start + this.perPage);
                        },
                        get rangeLabel() {
                            if (this.filtered.length === 0) return '0 cohorts';
                            const start = (this.page - 1) * this.perPage + 1;
                            const end = Math.min(this.page * this.perPage, this.filtered.length);
                            return `Showing ${start}–${end} of ${this.filtered.length} cohorts`;
                        },
                        formatChange(val) {
                            if (val === null || val === undefined) return '—';
                            const num = Number(val);
                            return (num > 0 ? '+' : '') + num.toFixed(2) + '%';
                        },
                        changeTone(val) {
                            if (val === null || val === undefined) return 'text-ink-muted';
                            const num = Number(val);
                            if (num > 0) return 'text-success-ink';
                            if (num < 0) return 'text-danger-ink';
                            return 'text-ink';
                        }
                    }"
                    class="space-y-4 print:hidden"
                >
                    @if ($cohortRows->isNotEmpty())
                        <div class="flex flex-wrap items-center gap-2.5">
                            <label for="analytics-cohort-search" class="sr-only">Search cohorts</label>
                            <input
                                id="analytics-cohort-search"
                                type="search"
                                x-model="query"
                                x-on:input="page = 1"
                                placeholder="Search cohort or academic year…"
                                class="ui-field-control min-h-11 w-full sm:w-72"
                            >

                            @if ($cohortYears->count() > 1)
                                <label for="analytics-cohort-year" class="sr-only">Academic year</label>
                                <select
                                    id="analytics-cohort-year"
                                    x-model="year"
                                    x-on:change="page = 1"
                                    class="ui-field-control min-h-11 w-full sm:w-52"
                                >
                                    <option value="">All academic years</option>
                                    @foreach ($cohortYears as $yr)
                                        <option value="{{ $yr }}">{{ $yr }}</option>
                                    @endforeach
                                </select>
                            @endif

                            <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-line bg-surface-2/50 px-3 text-xs font-bold text-ink transition-colors duration-150 hover:border-primary/40 has-[:checked]:border-primary has-[:checked]:bg-primary-tint has-[:checked]:text-primary-ink">
                                <input type="checkbox" x-model="nonEmptyOnly" x-on:change="page = 1" class="rounded border-line">
                                <span>Hide empty cohorts</span>
                            </label>

                            <p class="ml-auto text-xs font-bold tabular-nums text-ink-muted" x-text="rangeLabel"></p>
                        </div>
                    @endif

                    <template x-if="filtered.length === 0">
                        <div class="rounded-xl border border-line bg-surface-2/40 p-6 text-center text-sm text-ink-muted">
                            <p class="font-bold text-ink">No matching cohorts</p>
                            <p class="mt-1">Try clearing the search or turning off “Hide empty cohorts”.</p>
                            <button
                                type="button"
                                x-show="query !== '' || year !== '' || nonEmptyOnly"
                                x-on:click="query = ''; year = ''; nonEmptyOnly = false; page = 1"
                                class="mt-3 inline-flex min-h-10 items-center rounded-xl border border-line bg-surface px-3.5 text-xs font-bold text-ink hover:bg-surface-2"
                            >
                                Reset filters
                            </button>
                        </div>
                    </template>

                    {{-- Mobile cards --}}
                    <ul class="space-y-2.5 md:hidden" x-show="filtered.length > 0">
                        <template x-for="cohort in paged" :key="cohort.cohort_id || (cohort.cohort_name + '-' + cohort.academic_year)">
                            <li class="rounded-xl border border-line bg-surface-2/40 p-3.5">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-bold text-ink" x-text="cohort.cohort_name"></p>
                                        <p class="text-xs text-ink-muted" x-text="cohort.academic_year"></p>
                                    </div>
                                    <span class="shrink-0 font-mono text-sm font-extrabold tabular-nums"
                                        :class="changeTone(cohort.mean_change_complete)"
                                        x-text="formatChange(cohort.mean_change_complete)"></span>
                                </div>

                                <dl class="mt-2.5 grid grid-cols-4 gap-2 rounded-lg bg-surface p-2 text-center text-xs tabular-nums">
                                    <div>
                                        <dt class="text-[10px] font-bold uppercase text-ink-muted">Enrolled</dt>
                                        <dd class="font-bold text-ink" x-text="cohort.enrolled_students"></dd>
                                    </div>
                                    <div>
                                        <dt class="text-[10px] font-bold uppercase text-ink-muted">Pre</dt>
                                        <dd class="font-bold text-ink" x-text="cohort.pre_completed"></dd>
                                    </div>
                                    <div>
                                        <dt class="text-[10px] font-bold uppercase text-ink-muted">Post</dt>
                                        <dd class="font-bold text-ink" x-text="cohort.post_finalized"></dd>
                                    </div>
                                    <div>
                                        <dt class="text-[10px] font-bold uppercase text-ink-muted">Pairs</dt>
                                        <dd class="font-extrabold text-primary-ink" x-text="cohort.paired_complete"></dd>
                                    </div>
                                </dl>
                            </li>
                        </template>
                    </ul>

                    {{-- Desktop table --}}
                    <div class="hidden overflow-hidden rounded-xl border border-line md:block" x-show="filtered.length > 0">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="border-b border-line bg-surface-2 text-left text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                                    <th class="px-4 py-2.5">Cohort</th>
                                    <th class="px-3 py-2.5 text-right">Enrolled</th>
                                    <th class="px-3 py-2.5 text-right">Pre-test</th>
                                    <th class="px-3 py-2.5 text-right">Post-test</th>
                                    <th class="px-3 py-2.5 text-right">Paired</th>
                                    <th class="px-3 py-2.5 text-right">Complete pairs</th>
                                    <th class="px-4 py-2.5 text-right">Avg change</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line bg-surface">
                                <template x-for="cohort in paged" :key="cohort.cohort_id || (cohort.cohort_name + '-' + cohort.academic_year)">
                                    <tr class="transition-colors duration-150 hover:bg-surface-2/50">
                                        <td class="px-4 py-2.5 font-bold text-ink">
                                            <span x-text="cohort.cohort_name"></span>
                                            <span class="block text-xs font-normal text-ink-muted" x-text="cohort.academic_year"></span>
                                        </td>
                                        <td class="px-3 py-2.5 text-right tabular-nums text-ink" x-text="cohort.enrolled_students"></td>
                                        <td class="px-3 py-2.5 text-right tabular-nums text-ink-muted" x-text="cohort.pre_completed"></td>
                                        <td class="px-3 py-2.5 text-right tabular-nums text-ink-muted" x-text="cohort.post_finalized"></td>
                                        <td class="px-3 py-2.5 text-right tabular-nums text-ink-muted" x-text="cohort.paired_finalized"></td>
                                        <td class="px-3 py-2.5 text-right font-bold tabular-nums text-ink" x-text="cohort.paired_complete"></td>
                                        <td class="px-4 py-2.5 text-right font-mono font-bold tabular-nums"
                                            :class="changeTone(cohort.mean_change_complete)"
                                            x-text="formatChange(cohort.mean_change_complete)"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination controls --}}
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1" x-show="totalPages > 1">
                        <p class="text-xs font-medium tabular-nums text-ink-muted">
                            Page <span class="font-bold text-ink" x-text="page"></span>
                            of <span class="font-bold text-ink" x-text="totalPages"></span>
                        </p>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                x-on:click="page = Math.max(1, page - 1)"
                                x-bind:disabled="page <= 1"
                                class="inline-flex min-h-10 items-center rounded-xl border border-line bg-surface px-3.5 text-xs font-bold text-ink transition-[background-color,transform] duration-150 ease-out hover:bg-surface-2 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-45 motion-reduce:transform-none"
                            >
                                Previous
                            </button>

                            <button
                                type="button"
                                x-on:click="page = Math.min(totalPages, page + 1)"
                                x-bind:disabled="page >= totalPages"
                                class="inline-flex min-h-10 items-center rounded-xl border border-line bg-surface px-3.5 text-xs font-bold text-ink transition-[background-color,transform] duration-150 ease-out hover:bg-surface-2 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-45 motion-reduce:transform-none"
                            >
                                Next
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Print-only complete cohort table (shows every cohort in PDF/Print) --}}
                <div class="hidden overflow-hidden rounded-xl border border-line print:block">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-line bg-surface-2 text-left text-xs font-extrabold uppercase tracking-wider text-ink-muted">
                                <th class="px-4 py-2.5">Cohort</th>
                                <th class="px-3 py-2.5 text-right">Enrolled</th>
                                <th class="px-3 py-2.5 text-right">Pre-test</th>
                                <th class="px-3 py-2.5 text-right">Post-test</th>
                                <th class="px-3 py-2.5 text-right">Paired</th>
                                <th class="px-3 py-2.5 text-right">Complete pairs</th>
                                <th class="px-4 py-2.5 text-right">Avg change</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-line bg-surface">
                            @forelse ($cohortRows as $cohort)
                                @php
                                    $chg = $cohort['mean_change_complete'];
                                @endphp
                                <tr>
                                    <td class="px-4 py-2 font-bold text-ink">
                                        {{ $cohort['cohort_name'] }}
                                        <span class="block text-xs font-normal text-ink-muted">{{ $cohort['academic_year'] }}</span>
                                    </td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $cohort['enrolled_students'] }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $cohort['pre_completed'] }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $cohort['post_finalized'] }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ $cohort['paired_finalized'] }}</td>
                                    <td class="px-3 py-2 text-right font-bold tabular-nums">{{ $cohort['paired_complete'] }}</td>
                                    <td class="px-4 py-2 text-right font-mono font-bold tabular-nums">
                                        @if ($chg === null)
                                            —
                                        @else
                                            {{ $chg > 0 ? '+' : '' }}{{ number_format($chg, 2) }}%
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-4 py-4 text-center text-ink-muted">No cohorts recorded.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-admin.panel>

            {{-- TIER 6: Reference Disclosures --}}
            <div class="space-y-3">
                <x-admin.disclosure title="Sample funnel & exclusion counts">
                    <div class="p-4 sm:p-5">
                        <dl class="grid gap-x-6 gap-y-1 text-sm sm:grid-cols-2">
                            @foreach ([
                                'pre_candidates' => 'All completed pre-test candidates',
                                'post_candidates' => 'All finalized post-test candidates',
                                'pre_completed' => 'Eligible pre-test participants',
                                'post_finalized' => 'Eligible post-test participants',
                                'paired_finalized' => 'Eligible chronological pairs',
                                'paired_complete' => 'Primary complete-case pairs',
                                'pre_only' => 'Eligible pre-test only',
                                'post_only' => 'Eligible post-test only',
                                'excluded_pre_missing_version' => 'Excluded pre-tests: missing version',
                                'excluded_pre_wrong_version' => 'Excluded pre-tests: wrong version',
                                'excluded_post_missing_version' => 'Excluded post-tests: missing version',
                                'excluded_post_wrong_version' => 'Excluded post-tests: wrong version',
                                'excluded_pre_integrity' => 'Excluded pre-tests: integrity failure',
                                'excluded_post_integrity' => 'Excluded post-tests: integrity failure',
                                'excluded_duplicate_pre' => 'Excluded duplicate pre-tests',
                                'excluded_duplicate_post' => 'Excluded duplicate post-tests',
                                'excluded_invalid_chronology' => 'Excluded: invalid chronology',
                                'excluded_pre_participant_scope' => 'Excluded pre-tests: participant scope',
                                'excluded_post_participant_scope' => 'Excluded post-tests: participant scope',
                            ] as $key => $label)
                                @php
                                    $val = $report['funnel'][$key];
                                    $isExclusion = str_starts_with($key, 'excluded_');
                                @endphp
                                <div class="flex items-baseline justify-between gap-3 border-b border-line/70 py-1.5">
                                    <dt class="{{ $key === 'paired_complete' ? 'font-bold text-ink' : 'text-ink-muted' }}">
                                        {{ $label }}
                                    </dt>
                                    <dd class="shrink-0 font-mono font-bold tabular-nums {{ $isExclusion && $val > 0 ? 'text-warning-ink' : ($val === 0 ? 'text-ink-muted' : 'text-ink') }}">
                                        {{ number_format($val) }}
                                    </dd>
                                </div>
                            @endforeach
                        </dl>
                    </div>
                </x-admin.disclosure>

                <x-admin.disclosure title="How scores are calculated & thesis guardrails">
                    <div class="grid gap-4 p-4 sm:p-5 lg:grid-cols-2">
                        <div class="space-y-2 rounded-xl border border-line bg-surface-2/50 p-4 text-sm text-ink-muted">
                            <h3 class="font-display text-sm font-extrabold text-ink">
                                Primary vs. Sensitivity definitions
                            </h3>
                            <p>
                                <strong class="text-ink">Primary:</strong> eligible paired students who answered all 100 post-test items.
                            </p>
                            <p>
                                <strong class="text-ink">Sensitivity:</strong> every eligible finalized pair, including attempts with existing unanswered response rows.
                            </p>
                            <p>
                                Unanswered post-test rows count as incorrect using the fixed 100-item denominator. Sessions with missing response rows, mismatched questions, invalid form versions, or other integrity failures are excluded.
                            </p>
                        </div>

                        <div class="space-y-2 rounded-xl border border-line bg-surface-2/50 p-4 text-sm text-ink-muted">
                            <h3 class="font-display text-sm font-extrabold text-ink">
                                Interpretation guardrails
                            </h3>
                            <ul class="list-disc space-y-1.5 pl-5">
                                <li>Wilcoxon N excludes zero pre/post differences.</li>
                                <li>Small untied samples use the exact distribution; tied samples use the documented normal approximation.</li>
                                <li>Final thesis values must be cross-checked in R or SPSS.</li>
                                <li>Placeholder-form results are for software verification only.</li>
                            </ul>
                        </div>
                    </div>
                </x-admin.disclosure>
            </div>

        </div>
    </div>
</x-app-layout>
