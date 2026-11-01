{{--
    Logo TemuKampus: tiket miring dengan dua takik, pin putih, titik signal.
    Digambar dengan kelas Tailwind (bukan hex) supaya lolos tes "no hex in views".
--}}
@props(['size' => 32, 'rotate' => '-rotate-6', 'variant' => 'light'])

@php
    // `variant="invert"` membalik warna untuk dipakai di atas latar Cobalt.
    $plate = $variant === 'invert' ? 'fill-white' : 'fill-cobalt-500';
    $notch = $variant === 'invert' ? 'fill-cobalt-500' : 'fill-white';
@endphp

<svg
    width="{{ $size }}"
    height="{{ $size }}"
    viewBox="0 0 32 32"
    {{ $attributes->merge(['class' => $rotate.' shrink-0']) }}
    aria-hidden="true"
    focusable="false"
>
    <rect x="2" y="7" width="28" height="18" rx="5" class="{{ $plate }}" />
    <circle cx="2" cy="16" r="3" class="{{ $notch }}" />
    <circle cx="30" cy="16" r="3" class="{{ $notch }}" />
    <path d="M16 10.5c-2.2 0-4 1.7-4 3.9 0 3 4 6.6 4 6.6s4-3.6 4-6.6c0-2.2-1.8-3.9-4-3.9z" class="{{ $notch }}" />
    <circle cx="16" cy="14.5" r="1.6" class="fill-signal-500" />
</svg>
