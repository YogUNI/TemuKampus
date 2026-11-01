@props(['href' => null, 'active' => false])

@php
    /*
     * Chip filter presisi arah visual:
     * Tinggi 40px, border 1.5px ink-900, teks tebal 14px.
     */
    $classes = 'inline-flex h-10 items-center justify-center rounded-full border-[1.5px] border-ink-900 px-4 text-sm font-semibold whitespace-nowrap transition-colors duration-150 '
        .($active
            ? 'bg-ink-900 text-white'
            : 'bg-white text-ink-900 hover:bg-ink-100');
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
