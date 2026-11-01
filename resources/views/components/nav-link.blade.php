@props(['href', 'active' => false])

@php
    /*
     * Tautan navigasi desktop (referensi Beranda desktop: nav datar 15 px,
     * jarak 28 px). Status aktif ditandai `aria-current="page"` + warna Cobalt,
     * bukan hanya warna (docs/04-DESIGN.md §11).
     */
    $classes = 'nav-link inline-flex min-h-11 items-center text-[15px] font-semibold transition-colors duration-150 '
        .($active ? 'text-cobalt-600' : 'text-ink-700 hover:text-cobalt-600');
@endphp

<a
    href="{{ $href }}"
    @if ($active) aria-current="page" @endif
    {{ $attributes->merge(['class' => $classes]) }}
>{{ $slot }}</a>
