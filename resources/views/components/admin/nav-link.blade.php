@props([
    'href',
    'label',
    'icon',
    'active' => false,
    'badge' => null,
])

<a
    href="{{ $href }}"
    @if ($active)
        aria-current="page"
    @endif
    {{ $attributes->class([
        'admin-nav-link group',
        'admin-nav-link-active' => $active,
    ]) }}
>
    <span class="admin-nav-icon-wrap">
        <x-admin.icon
            :name="$icon"
            class="admin-nav-icon h-5 w-5 shrink-0"
        />
    </span>

    <span class="min-w-0 flex-1 truncate">
        {{ $label }}
    </span>

    @if ($badge !== null && (int) $badge > 0)
        <span class="shrink-0 rounded-full bg-warning-tint px-2 py-0.5 text-[11px] font-extrabold tabular-nums text-warning-ink">
            {{ (int) $badge > 99 ? '99+' : (int) $badge }}
        </span>
    @elseif ($active)
        <span
            class="h-2 w-2 shrink-0 rounded-full bg-primary/70"
            aria-hidden="true"
        ></span>
    @endif
</a>
