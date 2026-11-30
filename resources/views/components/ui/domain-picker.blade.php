@props(['title', 'hint', 'items', 'current', 'icon' => 'questions'])

<nav aria-label="{{ $title }}"
    class="rounded-2xl border border-line bg-surface p-4 shadow-[0_4px_0_rgb(var(--color-line))]">
    <h2 class="font-display text-base font-extrabold text-ink">{{ $title }}</h2>
    <p class="mt-1 text-sm text-ink-muted">{{ $hint }}</p>

    <details class="group mt-3 lg:hidden">
        <summary class="flex min-h-11 cursor-pointer list-none items-center justify-between gap-3 rounded-xl border border-line bg-surface-2 px-3 py-2 text-sm font-bold text-ink focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-ink [&::-webkit-details-marker]:hidden">
            {{ $current }}
            <x-admin.icon name="arrow" class="h-4 w-4 shrink-0 rotate-90 group-open:-rotate-90" aria-hidden="true" />
        </summary>

        <ul class="mt-2 space-y-2">
            @foreach ($items as $item)
                <li>
                    <a href="{{ $item['url'] }}"
                        @if ($item['selected']) aria-current="page" @endif
                        @class([
                            'flex min-h-11 items-center justify-between gap-3 rounded-lg px-3 py-2 text-sm focus-visible:outline focus-visible:outline-2 focus-visible:outline-primary-ink',
                            'bg-primary-tint font-bold text-primary-ink' => $item['selected'],
                            'text-ink hover:bg-surface-2' => ! $item['selected'],
                        ])>
                        <span class="min-w-0 break-words">{{ $item['name'] }}</span>
                        <span class="shrink-0 text-xs text-ink-muted">{{ $item['count'] }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </details>

    <ul class="mt-4 hidden space-y-3 lg:block">
        @foreach ($items as $item)
            <li>
                <a href="{{ $item['url'] }}"
                    @if ($item['selected']) aria-current="page" @endif
                    @class([
                        'grid min-h-[3.75rem] grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-3 rounded-xl border px-3 py-2.5 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-ink',
                        'shadow-[0_3px_0_rgb(var(--color-line-strong))] active:translate-y-[2px] active:shadow-[0_1px_0_rgb(var(--color-line-strong))] motion-safe:transition-[transform,box-shadow] motion-safe:duration-100',
                        'border-primary-ink/40 bg-primary-tint text-primary-ink' => $item['selected'],
                        'border-line bg-surface-2 text-ink hover:border-primary-ink/40' => ! $item['selected'],
                    ])>
                    <span aria-hidden="true" class="grid h-8 w-8 place-items-center rounded-lg bg-primary-tint text-primary-ink">
                        <x-admin.icon :name="$icon" class="h-4 w-4" />
                    </span>

                    <span class="min-w-0">
                        <span class="block break-words text-sm font-bold leading-snug">{{ $item['name'] }}</span>
                        <span class="mt-0.5 block text-xs text-ink-muted">{{ $item['count'] }}</span>
                    </span>

                    @if ($item['selected'])
                        <span aria-hidden="true" class="text-sm font-bold">&#10003;</span>
                    @else
                        <x-admin.icon name="arrow" class="h-4 w-4 text-primary-ink" aria-hidden="true" />
                    @endif
                </a>
            </li>
        @endforeach
    </ul>
</nav>
