<section class="admin-panel flex flex-col">
    <div>
        <h3 class="font-display text-lg font-extrabold text-ink">
            {{ $title }}
        </h3>
        @if (! empty($subtitle))
            <p class="mt-1 text-xs text-ink-muted">{{ $subtitle }}</p>
        @endif
    </div>

    <div class="mt-4 overflow-hidden rounded-xl border border-line">
        <table class="w-full text-xs sm:text-sm">
            <thead>
                <tr class="border-b border-line bg-surface-2 text-left text-[11px] font-extrabold uppercase tracking-wider text-ink-muted">
                    <th class="px-2.5 py-2.5 sm:px-4">Statistic</th>
                    <th class="px-2 py-2.5 text-right sm:px-3">Pre</th>
                    <th class="px-2 py-2.5 text-right sm:px-3">Post</th>
                    <th class="px-2.5 py-2.5 text-right sm:px-4">Change</th>
                </tr>
            </thead>

            <tbody class="divide-y divide-line bg-surface">
                @foreach ([
                    'n' => ['label' => 'Students (N)', 'hint' => null],
                    'mean' => ['label' => 'Mean', 'hint' => 'Avg'],
                    'median' => ['label' => 'Median', 'hint' => 'Mid'],
                    'sd' => ['label' => 'Sample SD', 'hint' => 'Spread'],
                    'min' => ['label' => 'Minimum', 'hint' => null],
                    'max' => ['label' => 'Maximum', 'hint' => null],
                ] as $key => $meta)
                    <tr class="transition-colors duration-150 hover:bg-surface-2/50 {{ $key === 'mean' ? 'bg-surface-2/30' : '' }}">
                        <td class="px-2.5 py-2.5 sm:px-4">
                            <span class="font-bold text-ink">{{ $meta['label'] }}</span>
                            @if ($meta['hint'])
                                <span class="ml-1 hidden text-xs text-ink-muted sm:inline">{{ $meta['hint'] }}</span>
                            @endif
                        </td>

                        @foreach (['pre', 'post', 'diff'] as $group)
                            @php
                                $value = $analysis[$group][$key];
                                $isDelta = $group === 'diff' && in_array($key, ['mean', 'median'], true) && $value !== null;
                            @endphp

                            <td class="px-2 py-2.5 text-right font-mono font-semibold tabular-nums last:px-2.5 sm:px-3 sm:last:px-4 {{ match (true) {
                                $value === null => 'text-ink-muted',
                                $isDelta && $value > 0 => 'font-extrabold text-success-ink',
                                $isDelta && $value < 0 => 'font-extrabold text-danger-ink',
                                default => 'text-ink',
                            } }}">
                                @if ($value === null)
                                    —
                                @elseif ($key === 'n')
                                    {{ number_format($value) }}
                                @elseif ($isDelta)
                                    {{ $value > 0 ? '+' : '' }}{{ number_format($value, 2) }}
                                @else
                                    {{ number_format($value, 2) }}
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</section>
