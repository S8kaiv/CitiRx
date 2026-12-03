@php
    $wilcoxon = $analysis['wilcoxon'];
    $hasData = $analysis['n_pairs'] > 0 && $wilcoxon['n'] > 0;
    $isSig = $hasData && $wilcoxon['p_value'] < 0.05;
@endphp

<section class="admin-panel flex flex-col justify-between">
    <div>
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h3 class="font-display text-lg font-extrabold text-ink">
                    {{ $title }}
                </h3>
                @if (! empty($subtitle))
                    <p class="mt-1 text-xs text-ink-muted">{{ $subtitle }}</p>
                @endif
            </div>

            <x-ui.badge :variant="! $hasData ? 'warning' : ($isSig ? 'success' : 'neutral')" class="shrink-0">
                {{ ! $hasData ? 'Insufficient pairs' : ($isSig ? 'Significant (p < 0.05)' : 'Not significant') }}
            </x-ui.badge>
        </div>

        <dl class="mt-4 grid grid-cols-2 gap-2.5 sm:grid-cols-3">
            @foreach ([
                'Paired students' => number_format($analysis['n_pairs']),
                'Nonzero pairs' => number_format($wilcoxon['n']),
                'Zero differences' => number_format($wilcoxon['zero_differences']),
                'W statistic' => number_format($wilcoxon['w_statistic'], 2),
                'z-score' => $wilcoxon['z'] === null
                    ? '—'
                    : number_format($wilcoxon['z'], 4),
                'Two-sided p' => $wilcoxon['p_value'] < 0.000001
                    ? '<0.000001'
                    : number_format($wilcoxon['p_value'], 6),
            ] as $label => $value)
                <div class="rounded-xl border border-line bg-surface-2 px-3 py-3 text-center">
                    <dt class="text-[11px] font-bold uppercase tracking-wider text-ink-muted">
                        {{ $label }}
                    </dt>
                    <dd class="rx-admin-stat-value mt-1 font-mono text-lg font-bold tabular-nums text-ink">
                        {{ $value }}
                    </dd>
                </div>
            @endforeach
        </dl>
    </div>

    <div class="mt-4 space-y-3">
        <p class="text-xs font-medium text-ink-muted">
            Method: <strong class="text-ink">{{ $wilcoxon['method'] }}</strong> (two-sided).
            W+ = <span class="font-mono text-ink">{{ number_format($wilcoxon['w_plus'], 2) }}</span>,
            W&minus; = <span class="font-mono text-ink">{{ number_format($wilcoxon['w_minus'], 2) }}</span>.
        </p>

        @if (str_starts_with($wilcoxon['method'], 'normal approximation') && $wilcoxon['n'] < 20)
            <x-ui.alert variant="warning" class="text-xs">
                This is a small tied sample using an approximation.
                Cross-check the final p-value with R or SPSS and
                report that validation in the methodology.
            </x-ui.alert>
        @endif
    </div>
</section>
