<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <x-ui.page-header title="{{ __('Board Readiness') }}" />

            <a
                href="{{ route('dashboard') }}"
                class="inline-flex min-h-[44px] items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-4 py-2 font-display text-xs font-bold text-slate-700 shadow-sm transition-colors duration-150 ease-out hover:border-primary/30 hover:text-primary active:scale-[0.97] motion-reduce:transition-none"
            >
                <span aria-hidden="true">←</span>
                <span>Dashboard</span>
            </a>
        </div>
    </x-slot>

    @php
        $band = $breakdown['band'] ?? 'developing';
        $totalReadiness = (float) ($breakdown['total'] ?? 0);

        $bandConfig = match ($band) {
            'board_ready' => [
                'label' => 'Board Ready',
                'bg' => 'bg-strong-tint',
                'text' => 'text-strong-ink',
                'border' => 'border-[#22C55E]/40',
                'stroke' => '#22C55E',
            ],
            'approaching' => [
                'label' => 'Approaching Readiness',
                'bg' => 'bg-clinical-tint',
                'text' => 'text-clinical-ink',
                'border' => 'border-[#0EA5A4]/40',
                'stroke' => '#0EA5A4',
            ],
            'developing' => [
                'label' => 'Developing',
                'bg' => 'bg-gold-tint',
                'text' => 'text-gold-ink',
                'border' => 'border-[#F5A623]/40',
                'stroke' => '#F5A623',
            ],
            default => [
                'label' => 'Needs Focus',
                'bg' => 'bg-weak-tint',
                'text' => 'text-weak-ink',
                'border' => 'border-[#F0524F]/40',
                'stroke' => '#F0524F',
            ],
        };

        // Donut Chart Geometry (160px container, radius 64)
        $radius = 64;
        $circumference = 2 * M_PI * $radius;
        $readinessPct = max(0, min(100, $totalReadiness));
        $ringOffset = $circumference * (1 - $readinessPct / 100);

        $boardReadyThreshold = 75.0;
        $pointsNeeded = max(0, $boardReadyThreshold - $totalReadiness);

        $domains = collect($breakdown['domains'] ?? []);
        $weakestDomain = $domains->sortBy('mastery')->first();
        $strongDomainsCount = $domains->filter(fn ($d) => (($d['mastery'] ?? 0) * 100) >= $boardReadyThreshold)->count();
        $focusDomainsCount = $domains->filter(fn ($d) => (($d['mastery'] ?? 0) * 100) < $boardReadyThreshold)->count();

        $primaryPracticeUrl = $weakestDomain && ! empty($weakestDomain['domain_id'])
            ? route('practice.intro', ['domain_filter_id' => $weakestDomain['domain_id']])
            : route('practice.intro');
    @endphp

    <div class="pt-6 pb-16 font-sans text-slate-900 antialiased">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-12">

                {{-- LEFT RAIL: STICKY READINESS SCORE & NEXT STEP --}}
                <aside class="order-1 space-y-4 lg:sticky lg:top-24 lg:order-2 lg:col-span-4">

                    {{-- Readiness Dial Card --}}
                    <section
                        aria-label="Estimated Board Readiness"
                        class="rounded-3xl border-2 border-b-4 border-primary/30 bg-white p-6 shadow-sm"
                    >
                        <div class="flex flex-col items-center text-center">
                            <span class="inline-flex items-center rounded-full bg-white px-3 py-1 font-display text-xs font-bold text-primary shadow-sm ring-1 ring-primary/20">
                                Estimated Readiness
                            </span>

                            <div
                                class="relative my-4"
                                style="width: 160px; height: 160px;"
                                x-data="readinessRing(@js($readinessPct), @js(round($circumference, 2)))"
                            >
                                <svg
                                    style="width: 160px; height: 160px;"
                                    class="-rotate-90 transform"
                                    viewBox="0 0 160 160"
                                    aria-hidden="true"
                                >
                                    <circle
                                        cx="80"
                                        cy="80"
                                        r="{{ $radius }}"
                                        fill="none"
                                        stroke="rgb(var(--color-line-strong))"
                                        stroke-width="14"
                                    />
                                    <circle
                                        x-ref="ring"
                                        cx="80"
                                        cy="80"
                                        r="{{ $radius }}"
                                        fill="none"
                                        stroke="{{ $bandConfig['stroke'] }}"
                                        stroke-width="14"
                                        stroke-linecap="round"
                                        stroke-dasharray="{{ round($circumference, 2) }}"
                                        stroke-dashoffset="{{ round($ringOffset, 2) }}"
                                    />
                                </svg>

                                <div class="absolute inset-0 flex flex-col items-center justify-center px-4">
                                    <span class="font-display text-4xl font-extrabold leading-none tabular-nums text-slate-900">
                                        <span x-text="displayScore">{{ number_format($readinessPct, 1) }}</span>
                                    </span>
                                    <span class="mt-1.5 font-display text-[10px] font-bold uppercase tracking-wider text-muted-ink">
                                        Out of 100
                                    </span>
                                </div>
                            </div>

                            <span class="inline-flex items-center rounded-full border px-3.5 py-1 font-display text-xs font-bold shadow-sm {{ $bandConfig['bg'] }} {{ $bandConfig['text'] }} {{ $bandConfig['border'] }}">
                                {{ $bandConfig['label'] }}
                            </span>
                        </div>

                        {{-- Compact 3-Stat Strip --}}
                        <div class="mt-5 grid grid-cols-3 gap-2 border-t border-slate-100 pt-4 text-center">
                            <div class="rounded-xl border border-slate-200/80 bg-white px-2 py-2.5">
                                <span class="block font-display text-[10px] font-bold uppercase tracking-wider text-muted-ink">
                                    Target
                                </span>
                                <span class="mt-0.5 block font-display text-sm font-extrabold tabular-nums text-slate-900">
                                    {{ number_format($boardReadyThreshold, 0) }}%
                                </span>
                            </div>

                            <div class="rounded-xl border border-slate-200/80 bg-white px-2 py-2.5">
                                <span class="block font-display text-[10px] font-bold uppercase tracking-wider text-muted-ink">
                                    Gap
                                </span>
                                <span class="mt-0.5 block font-display text-sm font-extrabold tabular-nums {{ $pointsNeeded > 0 ? 'text-weak-ink' : 'text-strong-ink' }}">
                                    {{ $pointsNeeded > 0 ? '+' . number_format($pointsNeeded, 1) . '%' : 'Met' }}
                                </span>
                            </div>

                            <div class="rounded-xl border border-slate-200/80 bg-white px-2 py-2.5">
                                <span class="block font-display text-[10px] font-bold uppercase tracking-wider text-muted-ink">
                                    Ready
                                </span>
                                <span class="mt-0.5 block font-display text-sm font-extrabold tabular-nums text-slate-900">
                                    {{ $strongDomainsCount }}/{{ $domains->count() }}
                                </span>
                            </div>
                        </div>

                        <p class="mt-3 text-center text-xs leading-relaxed text-muted-ink">
                            @if ($pointsNeeded > 0)
                                Gain <strong class="text-slate-900">+{{ number_format($pointsNeeded, 1) }}%</strong> more to reach the Board Ready goal.
                            @else
                                You have reached the CitiRx Board Ready goal. Keep practicing to stay sharp.
                            @endif
                        </p>
                    </section>

                    {{-- Best Next Step Card --}}
                    <section
                        aria-label="Best next step"
                        class="rounded-3xl border-2 border-b-4 border-slate-200 bg-white p-5 shadow-sm"
                    >
                        <span class="font-display text-[10px] font-bold uppercase tracking-wider text-primary">
                            Best Next Step
                        </span>

                        @if ($weakestDomain)
                            <h2 class="mt-1 font-display text-base font-extrabold leading-snug text-slate-900">
                                Focus on {{ $weakestDomain['domain_name'] }}
                            </h2>
                            <p class="mt-1.5 text-xs leading-relaxed text-muted-ink">
                                Currently your lowest subject at
                                <strong class="tabular-nums text-slate-900">{{ number_format(($weakestDomain['mastery'] ?? 0) * 100, 1) }}%</strong>.
                                Practicing here raises your overall readiness fastest.
                            </p>
                        @else
                            <h2 class="mt-1 font-display text-base font-extrabold text-slate-900">
                                Keep Building Momentum
                            </h2>
                            <p class="mt-1.5 text-xs leading-relaxed text-muted-ink">
                                Start a short adaptive practice set to update your subject scores.
                            </p>
                        @endif

                        <div class="mt-4 flex flex-col gap-2.5">
                            <a
                                href="{{ $primaryPracticeUrl }}"
                                style="--lip: rgb(var(--color-primary-lip));"
                                class="btn-press inline-flex min-h-[44px] w-full items-center justify-center rounded-xl bg-primary px-5 py-2.5 text-center font-display text-sm font-bold text-white shadow-sm transition-transform duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none"
                            >
                                {{ $weakestDomain ? 'Practice This Subject' : 'Start Adaptive Practice' }}
                            </a>

                            <a
                                href="{{ route('pearls.index') }}"
                                class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl border border-slate-200 bg-white px-5 py-2.5 text-center font-display text-xs font-bold text-slate-700 transition-colors duration-150 ease-out hover:border-primary/30 hover:text-primary active:scale-[0.97] motion-reduce:transition-none"
                            >
                                Browse Micro Pearls
                            </a>
                        </div>
                    </section>

                    {{-- Collapsible Score Explanation --}}
                    <details class="group rounded-2xl border border-slate-200 bg-white px-4 py-3 text-xs text-muted-ink shadow-sm">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-2 font-display font-bold text-slate-700 select-none">
                            <span>How is this score calculated?</span>
                            <span
                                aria-hidden="true"
                                class="transition-transform duration-150 ease-out group-open:rotate-180 motion-reduce:transition-none"
                            >
                                ▾
                            </span>
                        </summary>
                        <p class="mt-2.5 border-t border-slate-100 pt-2.5 leading-relaxed">
                            Each subject score is weighted using the official PRC exam blueprint:
                            <span class="font-medium text-slate-700">(Subject Mastery × Exam Weight) ÷ Total Weight × 100</span>,
                            plus up to <span class="font-medium text-slate-700">+5%</span> for consistent practice over the last 7 days.
                            Readiness levels guide your daily study focus and are not official PRC licensure results.
                        </p>
                    </details>
                </aside>

                {{-- RIGHT WORKSPACE: STUDY PLAN + 6 PHLE SUBJECTS --}}
                <div class="order-2 min-w-0 space-y-6 lg:order-1 lg:col-span-8">

                    {{-- 1. Personalized Study Plan --}}
                    <x-study-plan :recommendation="$studyRecommendation" />

                    {{-- 2. Subject Breakdown with Filter Tabs --}}
                    <section
                        aria-labelledby="subjects-heading"
                        x-data="{ filter: 'all' }"
                        class="space-y-4"
                    >
                        <div class="flex flex-col gap-3">
                            <div>
                                <h2 id="subjects-heading" class="font-display text-lg font-extrabold text-slate-900">
                                    Your {{ $domains->count() }} PhLE Subjects
                                </h2>
                                <p class="text-xs font-medium text-muted-ink">
                                    Open any subject to check individual topics or jump straight into practice.
                                </p>
                            </div>

                            {{-- Filter Pills --}}
                            <div
                                role="tablist"
                                aria-label="Filter subjects"
                                class="inline-flex flex-wrap items-center gap-1.5"
                            >
                                <button
                                    type="button"
                                    role="tab"
                                    :aria-selected="filter === 'all'"
                                    @click="filter = 'all'"
                                    :class="filter === 'all'
                                        ? 'border-primary/40 bg-primary-tint text-primary'
                                        : 'border-slate-200 bg-white text-muted-ink hover:text-slate-900'"
                                    class="min-h-[36px] rounded-full border px-3 py-1 font-display text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none whitespace-nowrap"
                                >
                                    All ({{ $domains->count() }})
                                </button>

                                <button
                                    type="button"
                                    role="tab"
                                    :aria-selected="filter === 'focus'"
                                    @click="filter = 'focus'"
                                    :class="filter === 'focus'
                                        ? 'border-[#F0524F]/40 bg-weak-tint text-weak-ink'
                                        : 'border-slate-200 bg-white text-muted-ink hover:text-slate-900'"
                                    class="min-h-[36px] rounded-full border px-3 py-1 font-display text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none whitespace-nowrap"
                                >
                                    Needs Focus ({{ $focusDomainsCount }})
                                </button>

                                <button
                                    type="button"
                                    role="tab"
                                    :aria-selected="filter === 'ready'"
                                    @click="filter = 'ready'"
                                    :class="filter === 'ready'
                                        ? 'border-[#22C55E]/40 bg-strong-tint text-strong-ink'
                                        : 'border-slate-200 bg-white text-muted-ink hover:text-slate-900'"
                                    class="min-h-[36px] rounded-full border px-3 py-1 font-display text-xs font-bold transition-colors duration-150 ease-out active:scale-[0.97] motion-reduce:transition-none whitespace-nowrap"
                                >
                                    Board Ready ({{ $strongDomainsCount }})
                                </button>
                            </div>
                        </div>

                        {{-- Empty Filter State --}}
                        <div
                            x-show="(filter === 'focus' && {{ $focusDomainsCount }} === 0) || (filter === 'ready' && {{ $strongDomainsCount }} === 0)"
                            x-cloak
                            class="rounded-2xl border border-slate-200 bg-white p-6 text-center text-xs text-muted-ink shadow-sm"
                        >
                            No subjects match this filter right now.
                        </div>

                        {{-- Single-Column Subject Cards --}}
                        <div class="space-y-3">
                            @foreach ($breakdown['domains'] as $domain)
                                @php
                                    $domainPct = ($domain['mastery'] ?? 0) * 100;
                                    $isReady = $domainPct >= $boardReadyThreshold;
                                    $statusCategory = $isReady ? 'ready' : 'focus';
                                    $competencies = $domain['competencies'] ?? [];

                                    $barColor = match (true) {
                                        $domainPct >= $boardReadyThreshold => 'bg-strong',
                                        $domainPct >= 50 => 'bg-clinical',
                                        default => 'bg-weak',
                                    };

                                    $badgeColor = match (true) {
                                        $domainPct >= $boardReadyThreshold => 'border-[#22C55E]/40 bg-strong-tint text-strong-ink',
                                        $domainPct >= 50 => 'border-[#0EA5A4]/40 bg-clinical-tint text-clinical-ink',
                                        default => 'border-[#F0524F]/40 bg-weak-tint text-weak-ink',
                                    };

                                    $statusLabel = match (true) {
                                        $domainPct >= $boardReadyThreshold => 'Board Ready',
                                        $domainPct >= 50 => 'In Progress',
                                        default => 'Needs Focus',
                                    };

                                    $domainPracticeUrl = ! empty($domain['domain_id'])
                                        ? route('practice.intro', ['domain_filter_id' => $domain['domain_id']])
                                        : route('practice.intro');
                                @endphp

                                <article
                                    x-show="filter === 'all' || filter === '{{ $statusCategory }}'"
                                    x-data="{ open: false }"
                                    class="rounded-2xl border-2 border-b-4 border-slate-200 bg-white p-5 shadow-sm"
                                >
                                    <div class="flex flex-wrap items-start justify-between gap-3">
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h3 class="font-display text-base font-extrabold leading-snug text-slate-900">
                                                    {{ $domain['domain_name'] }}
                                                </h3>
                                                <span class="rounded-full border px-2 py-0.5 font-display text-[10px] font-bold {{ $badgeColor }}">
                                                    {{ $statusLabel }}
                                                </span>
                                            </div>

                                            <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-ink">
                                                <span>
                                                    Exam weight:
                                                    <strong class="tabular-nums text-slate-700">{{ number_format($domain['weight'] ?? 0, 1) }}%</strong>
                                                </span>
                                                <span aria-hidden="true">·</span>
                                                <span>
                                                    Adds
                                                    <strong class="tabular-nums text-slate-900">+{{ number_format($domain['contribution'] ?? 0, 2) }}%</strong>
                                                    to score
                                                </span>
                                            </div>
                                        </div>

                                        <span class="shrink-0 font-display text-xl font-extrabold tabular-nums text-slate-900">
                                            {{ number_format($domainPct, 1) }}%
                                        </span>
                                    </div>

                                    {{-- Mastery Progress Bar --}}
                                    <div
                                        class="mt-3 h-2.5 w-full overflow-hidden rounded-full bg-slate-100 ring-1 ring-inset ring-slate-200/60"
                                        x-data="{ currentWidth: '0%' }"
                                        x-init="$nextTick(() => { setTimeout(() => currentWidth = '{{ min(100, max(0, round($domainPct, 1))) }}%', 100) })"
                                    >
                                        <div
                                            class="h-full rounded-full {{ $barColor }} transition-[width] duration-700 ease-out motion-reduce:transition-none"
                                            style="width: 0%;"
                                            :style="'width: ' + currentWidth"
                                        ></div>
                                    </div>

                                    {{-- Footer Row: Expand Topics + Practice Link --}}
                                    <div class="mt-3.5 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-3">
                                        @if (count($competencies) > 0)
                                            <button
                                                type="button"
                                                @click="open = !open"
                                                :aria-expanded="open"
                                                class="inline-flex min-h-[36px] items-center gap-1.5 rounded-lg px-2 py-1 font-display text-xs font-bold text-slate-700 transition-colors duration-150 ease-out hover:text-primary active:scale-[0.97] motion-reduce:transition-none"
                                            >
                                                <span>Topics ({{ count($competencies) }})</span>
                                                <span
                                                    aria-hidden="true"
                                                    class="inline-block transition-transform duration-150 ease-out motion-reduce:transition-none"
                                                    :class="open ? 'rotate-180' : ''"
                                                >
                                                    ▾
                                                </span>
                                            </button>
                                        @else
                                            <span class="text-xs text-muted-ink">No topics tracked yet</span>
                                        @endif

                                        <a
                                            href="{{ $domainPracticeUrl }}"
                                            class="inline-flex min-h-[36px] items-center gap-1 rounded-lg px-2.5 py-1 font-display text-xs font-bold text-primary transition-colors duration-150 ease-out hover:bg-primary-tint active:scale-[0.97] motion-reduce:transition-none"
                                        >
                                            <span>Practice subject</span>
                                            <span aria-hidden="true">→</span>
                                        </a>
                                    </div>

                                    {{-- Expandable Topics List --}}
                                    @if (count($competencies) > 0)
                                        <div
                                            x-show="open"
                                            x-cloak
                                            class="mt-3 space-y-2.5 border-t border-slate-100 pt-3"
                                        >
                                            @foreach ($competencies as $competency)
                                                @php
                                                    $compPct = ($competency['mastery'] ?? 0) * 100;
                                                    $compBarColor = match (true) {
                                                        $compPct >= $boardReadyThreshold => 'bg-strong',
                                                        $compPct >= 50 => 'bg-clinical',
                                                        default => 'bg-weak',
                                                    };
                                                @endphp

                                                <div class="space-y-1">
                                                    <div class="flex items-center justify-between gap-3 text-xs">
                                                        <span class="min-w-0 truncate text-slate-700" title="{{ $competency['title'] }}">
                                                            {{ $competency['title'] }}
                                                        </span>
                                                        <span class="shrink-0 font-mono text-[11px] font-bold tabular-nums text-slate-900">
                                                            {{ number_format($compPct, 1) }}%
                                                        </span>
                                                    </div>
                                                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100">
                                                        <div
                                                            class="h-full rounded-full {{ $compBarColor }}"
                                                            style="width: {{ min(100, max(0, round($compPct, 1))) }}%;"
                                                        ></div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </article>
                            @endforeach
                        </div>
                    </section>
                </div>

            </div>
        </div>
    </div>
</x-app-layout>
