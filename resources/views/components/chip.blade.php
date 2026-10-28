@props(['href' => null, 'active' => false])

@php
    /*
     * Chip filter (docs/04-DESIGN.md §7). Sebagai tautan filter memakai
     * aria-current; sebagai tombol toggle memakai aria-pressed.
     */
    $classes = 'inline-flex min-h-11 items-center gap-1.5 rounded-chip border-[1.5px] px-3.5 text-sm font-medium transition-colors duration-150 '
        .($active
            ? 'border-ink-900 bg-ink-900 text-white'
            : 'border-ink-200 bg-surface text-ink-700 hover:border-ink-400');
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
