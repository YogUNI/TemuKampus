{{--
    Logo TemuKampus: tiket miring dengan dua takik, pin putih, titik signal.
    Digambar dengan kelas Tailwind (bukan hex) supaya lolos tes "no hex in views".
--}}
@props(['size' => 32, 'rotate' => '-rotate-6'])

<svg
    width="{{ $size }}"
    height="{{ $size }}"
    viewBox="0 0 32 32"
    {{ $attributes->merge(['class' => $rotate.' shrink-0']) }}
    aria-hidden="true"
    focusable="false"
>
    <rect x="2" y="7" width="28" height="18" rx="5" class="fill-cobalt-500" />
    <circle cx="2" cy="16" r="3" class="fill-white" />
    <circle cx="30" cy="16" r="3" class="fill-white" />
    <path d="M16 10.5c-2.2 0-4 1.7-4 3.9 0 3 4 6.6 4 6.6s4-3.6 4-6.6c0-2.2-1.8-3.9-4-3.9z" class="fill-white" />
    <circle cx="16" cy="14.5" r="1.6" class="fill-signal-500" />
</svg>
