{{--
    Maskot TemuKampus: kucing oranye duduk memegang tiket berperforasi.
    Dekoratif murni (aria-hidden); bukan ikon UI, jadi tidak lewat <x-icon>.
    Warna selalu lewat token tema (var(--color-*)) — tanpa nilai hex di view.
    Props :class (ukuran posisi), :float (bob animasi, default true).
--}}
@props([
    'class' => 'w-28',
    'float' => true,
])

<span
    {{ $attributes->merge(['class' => 'inline-block '.$class]) }}
    aria-hidden="true"
    @if ($float) style="animation: cat-bob 3.6s ease-in-out infinite;" @endif
>
    <svg viewBox="0 0 240 230" fill="none" class="h-auto w-full">
        {{-- Ekor melengkung ke atas --}}
        <path
            d="M58 150 C 28 152 10 130 18 104 C 26 78 52 78 58 94"
            stroke="var(--color-signal-600)" stroke-width="15" stroke-linecap="round"
            class="cat-tail"
        />

        {{-- Kaki belakang --}}
        <ellipse cx="80" cy="196" rx="21" ry="13" fill="var(--color-signal-600)" />
        <ellipse cx="152" cy="196" rx="21" ry="13" fill="var(--color-signal-600)" />

        {{-- Badan + perut --}}
        <ellipse cx="118" cy="152" rx="62" ry="46" fill="var(--color-signal-500)" />
        <ellipse cx="118" cy="166" rx="40" ry="30" fill="var(--color-amber-100)" />

        {{-- Cakar di atas tiket: kiri diam, kanan berada di grup `cat-arm-r` (lambaian). --}}
        <ellipse cx="86" cy="140" rx="13" ry="24" fill="var(--color-signal-500)" transform="rotate(18 86 140)" />

        {{-- Tiket cobalt dengan takik & barcode --}}
        <g transform="rotate(-7 118 152)">
            <rect x="54" y="130" width="128" height="46" rx="9" fill="var(--color-cobalt-500)" stroke="var(--color-ink-900)" stroke-width="2" />
            <path d="M112 130 v46" stroke="var(--color-surface)" stroke-width="2" stroke-dasharray="3 5" />
            <rect x="70" y="122" width="26" height="14" rx="4" fill="var(--color-signal-500)" stroke="var(--color-ink-900)" stroke-width="1.5" transform="rotate(-3 83 129)" />
            <text x="82" y="164" font-family="var(--font-display)" font-size="15" font-weight="800" fill="var(--color-surface)" text-anchor="middle" letter-spacing="1">TIKET</text>
            <g fill="var(--color-surface)">
                <rect x="124" y="142" width="3" height="23" opacity="0.95" />
                <rect x="131" y="142" width="1.5" height="23" opacity="0.6" />
                <rect x="137" y="142" width="2.5" height="23" opacity="0.85" />
                <rect x="143" y="142" width="1.5" height="23" opacity="0.6" />
                <rect x="148" y="142" width="3" height="23" opacity="0.9" />
                <rect x="155" y="142" width="1.5" height="23" opacity="0.6" />
            </g>
            <circle cx="97" cy="176" r="7" fill="var(--color-surface)" stroke="var(--color-ink-900)" stroke-width="1.5" />
        </g>

        {{-- Bola cakar menutup tepi tiket: tangan kiri diam, kanan bisa lambai (`cat-arm-r`). --}}
        <circle cx="88" cy="172" r="11" fill="var(--color-signal-500)" stroke="var(--color-signal-700)" stroke-width="2" />
        <g class="cat-arm-r">
            <ellipse cx="150" cy="140" rx="13" ry="24" fill="var(--color-signal-500)" transform="rotate(-18 150 140)" />
            <circle cx="144" cy="172" r="11" fill="var(--color-signal-500)" stroke="var(--color-signal-700)" stroke-width="2" />
        </g>

        {{-- Kepala: seluruh wajah satu grup agar bisa menoleh; telinga kedut per sisi. --}}
        <g class="cat-head">
            <circle cx="118" cy="82" r="46" fill="var(--color-signal-500)" />
            <path class="cat-ear-l" d="M82 48 L64 6 L106 35 Z" fill="var(--color-signal-500)" />
            <path class="cat-ear-l" d="M86 44 L72 16 L100 35 Z" fill="var(--color-signal-100)" />
            <path class="cat-ear-r" d="M154 48 L172 6 L130 35 Z" fill="var(--color-signal-500)" />
            <path class="cat-ear-r" d="M150 44 L164 16 L136 35 Z" fill="var(--color-signal-100)" />

            {{-- Belang dahi --}}
            <path d="M104 38 q6 11 0 20" stroke="var(--color-signal-700)" stroke-width="6" stroke-linecap="round" />
            <path d="M118 34 q5 11 0 21" stroke="var(--color-signal-700)" stroke-width="6" stroke-linecap="round" />
            <path d="M132 38 q-6 11 0 20" stroke="var(--color-signal-700)" stroke-width="6" stroke-linecap="round" />

            {{-- Mata (blink: semua mata dalam satu grup) --}}
            <g class="cat-eyes">
                <circle cx="101" cy="80" r="7" fill="var(--color-ink-900)" />
                <circle cx="135" cy="80" r="7" fill="var(--color-ink-900)" />
                <circle cx="103.5" cy="77.5" r="2.4" fill="var(--color-surface)" />
                <circle cx="137.5" cy="77.5" r="2.4" fill="var(--color-surface)" />
            </g>

            {{-- Pipi --}}
            <circle cx="84" cy="92" r="8" fill="var(--color-signal-100)" opacity="0.95" />
            <circle cx="152" cy="92" r="8" fill="var(--color-signal-100)" opacity="0.95" />

            {{-- Kumis --}}
            <path d="M78 88 l-24 -5 M78 96 l-24 5" stroke="var(--color-ink-600)" stroke-width="2.5" stroke-linecap="round" />
            <path d="M158 88 l24 -5 M158 96 l24 5" stroke="var(--color-ink-600)" stroke-width="2.5" stroke-linecap="round" />

            {{-- Hidung tetap + mulut bicara (grup: diam mengecil, `cat-speak` membuka-menutup) --}}
            <path d="M116 96 l2 5 2 -5 -4 0 Z" fill="var(--color-ink-900)" />
            <g class="cat-mouth">
                <path d="M106 107 q12 10 24 0" stroke="var(--color-ink-900)" stroke-width="3.5" stroke-linecap="round" fill="none" />
                <ellipse cx="118" cy="119" rx="8" ry="7" fill="var(--color-ink-900)" />
                <ellipse cx="118" cy="121" rx="4.5" ry="3.2" fill="var(--color-signal-100)" />
            </g>
        </g>
    </svg>
</span>