@props(['href', 'active' => false])

@php
    /*
     * Tautan navigasi desktop. Status aktif memakai `aria-current="page"`
     * (bukan hanya warna) agar terbaca pembaca layar (docs/04-DESIGN.md §11).
     */
    $classes = 'inline-flex min-h-11 items-center rounded-control px-3 text-sm font-medium transition-colors duration-150 '
        .($active
            ? 'bg-ink-900 text-white'
            : 'text-ink-700 hover:bg-ink-100 hover:text-ink-900');
@endphp

<a
    href="{{ $href }}"
    @if ($active) aria-current="page" @endif
    {{ $attributes->merge(['class' => $classes]) }}
>{{ $slot }}</a>
