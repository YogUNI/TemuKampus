@props(['href' => null, 'active' => false])

@php
    /*
     * Chip filter (docs/04-DESIGN.md §7, referensi Beranda desktop): pil penuh
     * dengan border hitam tegas, bukan abu. Target sentuh tetap ≥ 44 px.
     */
    $classes = 'inline-flex min-h-11 items-center gap-1.5 whitespace-nowrap rounded-full border-[1.5px] px-4 text-sm font-semibold transition-colors duration-150 '
        .($active
            ? 'border-ink-900 bg-ink-900 text-white'
            : 'border-ink-900 bg-surface text-ink-900 hover:bg-ink-100');
@endphp

@if ($href)
    <a href="{{ $href }}" @if ($active) aria-current="true" @endif {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </a>
@else
    <button type="button" aria-pressed="{{ $active ? 'true' : 'false' }}" {{ $attributes->merge(['class' => $classes]) }}>
        {{ $slot }}
    </button>
@endif
