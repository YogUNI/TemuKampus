@props(['href', 'icon', 'active' => false])

@php
    /*
     * Item tab bar bawah (mobile, hanya untuk pengguna login). Tinggi ≥ 56 px
     * agar nyaman disentuh; status aktif ditandai `aria-current` + warna.
     */
    $classes = 'flex min-h-16 flex-col items-center justify-center gap-1 px-1 py-2 text-[11px] font-semibold '
        .($active ? 'text-cobalt-600' : 'text-ink-500 hover:text-ink-700');
@endphp

<a
    href="{{ $href }}"
    @if ($active) aria-current="page" @endif
    {{ $attributes->merge(['class' => $classes]) }}
>
    <x-icon :name="$icon" :size="22" />
    <span>{{ $slot }}</span>
</a>
