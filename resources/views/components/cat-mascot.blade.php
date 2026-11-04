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
    <svg viewBox="0 0 260 260" fill="none" class="h-auto w-full">
        <defs>
            {{-- Fur texture grain for realism --}}
            <radialGradient id="cat-fur-sheen" cx="40%" cy="35%" r="60%">
                <stop offset="0%" stop-color="var(--color-signal-400)" stop-opacity="0.35"/>
                <stop offset="100%" stop-color="var(--color-signal-600)" stop-opacity="0"/>
            </radialGradient>
            <radialGradient id="cat-cheek-glow" cx="50%" cy="50%" r="50%">
                <stop offset="0%" stop-color="var(--color-signal-200)" stop-opacity="0.9"/>
                <stop offset="100%" stop-color="var(--color-signal-200)" stop-opacity="0"/>
            </radialGradient>
            <radialGradient id="cat-belly-grad" cx="50%" cy="40%" r="55%">
                <stop offset="0%" stop-color="var(--color-amber-100)"/>
                <stop offset="100%" stop-color="var(--color-signal-100)" stop-opacity="0.6"/>
            </radialGradient>
            <radialGradient id="cat-eye-shine" cx="35%" cy="30%" r="45%">
                <stop offset="0%" stop-color="var(--color-ink-700)"/>
                <stop offset="100%" stop-color="var(--color-ink-900)"/>
            </radialGradient>
        </defs>

        {{-- === Ekor: melengkung organik, sway pelan === --}}
        <g class="cat-tail">
            <path
                d="M62 165 C 30 168 8 142 14 112 C 20 82 42 72 56 84 C 64 91 60 108 58 120"
                stroke="var(--color-signal-500)" stroke-width="14" stroke-linecap="round" fill="none"
            />
            <path
                d="M14 112 C 9 100 12 86 22 80"
                stroke="var(--color-signal-600)" stroke-width="5" stroke-linecap="round" fill="none" opacity="0.4"
            />
        </g>

        {{-- === Kaki belakang: bentuk organik === --}}
        <ellipse cx="85" cy="214" rx="22" ry="12" fill="var(--color-signal-500)" />
        <ellipse cx="85" cy="216" rx="14" ry="6" fill="var(--color-signal-600)" opacity="0.25"/>
        <ellipse cx="160" cy="214" rx="22" ry="12" fill="var(--color-signal-500)" />
        <ellipse cx="160" cy="216" rx="14" ry="6" fill="var(--color-signal-600)" opacity="0.25"/>

        {{-- Telapak kaki kecil --}}
        <circle cx="78" cy="220" r="3.5" fill="var(--color-signal-300)" opacity="0.6"/>
        <circle cx="85" cy="222" r="3.5" fill="var(--color-signal-300)" opacity="0.6"/>
        <circle cx="92" cy="220" r="3.5" fill="var(--color-signal-300)" opacity="0.6"/>
        <circle cx="153" cy="220" r="3.5" fill="var(--color-signal-300)" opacity="0.6"/>
        <circle cx="160" cy="222" r="3.5" fill="var(--color-signal-300)" opacity="0.6"/>
        <circle cx="167" cy="220" r="3.5" fill="var(--color-signal-300)" opacity="0.6"/>

        {{-- === Badan: bentuk lebih bulat, lucu === --}}
        <ellipse cx="124" cy="168" rx="66" ry="50" fill="var(--color-signal-500)" />
        <ellipse cx="124" cy="168" rx="66" ry="50" fill="url(#cat-fur-sheen)" />

        {{-- Perut: gradien halus --}}
        <ellipse cx="124" cy="180" rx="42" ry="32" fill="url(#cat-belly-grad)" />

        {{-- === Tangan kiri (diam, memeluk tiket) === --}}
        <path
            d="M88 148 C 82 136 76 152 80 166 C 83 176 90 180 94 174 L 96 156 Z"
            fill="var(--color-signal-500)"
        />

        {{-- === Tiket cobalt: di depan badan === --}}
        <g transform="rotate(-5 124 168)">
            <rect x="62" y="148" width="124" height="44" rx="10" fill="var(--color-cobalt-500)" stroke="var(--color-ink-900)" stroke-width="2" />
            {{-- Perforasi --}}
            <line x1="116" y1="148" x2="116" y2="192" stroke="var(--color-surface)" stroke-width="1.5" stroke-dasharray="3 4" />
            {{-- Tab kecil atas --}}
            <rect x="74" y="140" width="24" height="12" rx="4" fill="var(--color-signal-500)" stroke="var(--color-ink-900)" stroke-width="1.5" transform="rotate(-2 86 146)" />
            {{-- Teks TIKET --}}
            <text x="88" y="178" font-family="var(--font-display)" font-size="14" font-weight="800" fill="var(--color-surface)" text-anchor="middle" letter-spacing="1.2">TIKET</text>
            {{-- Barcode --}}
            <g fill="var(--color-surface)" opacity="0.85">
                <rect x="128" y="156" width="2.5" height="22" rx="0.5" />
                <rect x="134" y="156" width="1.5" height="22" rx="0.5" opacity="0.55" />
                <rect x="139" y="156" width="2.5" height="22" rx="0.5" />
                <rect x="145" y="156" width="1.5" height="22" rx="0.5" opacity="0.55" />
                <rect x="150" y="156" width="2.5" height="22" rx="0.5" />
                <rect x="156" y="156" width="1.5" height="22" rx="0.5" opacity="0.55" />
                <rect x="161" y="156" width="2.5" height="22" rx="0.5" />
                <rect x="167" y="156" width="1" height="22" rx="0.5" opacity="0.4" />
            </g>
            {{-- Lubang perforasi --}}
            <circle cx="100" cy="192" r="6" fill="var(--color-surface)" stroke="var(--color-ink-900)" stroke-width="1.5" />
        </g>

        {{-- Cakar kiri menutup tiket --}}
        <circle cx="92" cy="186" r="10" fill="var(--color-signal-500)" />
        <circle cx="87" cy="183" r="3.2" fill="var(--color-signal-300)" opacity="0.5"/>
        <circle cx="92" cy="180" r="3.2" fill="var(--color-signal-300)" opacity="0.5"/>
        <circle cx="97" cy="183" r="3.2" fill="var(--color-signal-300)" opacity="0.5"/>

        {{-- === Tangan kanan (lambai saat bicara) === --}}
        <g class="cat-arm-r">
            <path
                d="M156 148 C 164 134 170 150 166 166 C 163 176 156 180 152 174 L 150 156 Z"
                fill="var(--color-signal-500)"
            />
            <circle cx="152" cy="186" r="10" fill="var(--color-signal-500)" />
            <circle cx="147" cy="183" r="3.2" fill="var(--color-signal-300)" opacity="0.5"/>
            <circle cx="152" cy="180" r="3.2" fill="var(--color-signal-300)" opacity="0.5"/>
            <circle cx="157" cy="183" r="3.2" fill="var(--color-signal-300)" opacity="0.5"/>
        </g>

        {{-- === Kepala: satu grup supaya bisa menoleh === --}}
        <g class="cat-head">
            {{-- Shadow leher --}}
            <ellipse cx="124" cy="118" rx="38" ry="10" fill="var(--color-signal-600)" opacity="0.15"/>

            {{-- Kepala utama: agak lonjong lucu --}}
            <ellipse cx="124" cy="88" rx="50" ry="46" fill="var(--color-signal-500)" />
            <ellipse cx="124" cy="88" rx="50" ry="46" fill="url(#cat-fur-sheen)" />

            {{-- === Telinga: segitiga rounded, lebih hidup === --}}
            <g class="cat-ear-l">
                <path d="M84 52 C 80 28 66 8 60 4 C 54 0 50 12 56 30 C 60 42 72 52 84 52 Z" fill="var(--color-signal-500)" />
                <path d="M80 50 C 78 34 68 18 64 14 C 62 12 58 18 62 32 C 64 40 72 50 80 50 Z" fill="var(--color-signal-200)" opacity="0.7"/>
            </g>
            <g class="cat-ear-r">
                <path d="M164 52 C 168 28 182 8 188 4 C 194 0 198 12 192 30 C 188 42 176 52 164 52 Z" fill="var(--color-signal-500)" />
                <path d="M168 50 C 170 34 180 18 184 14 C 186 12 190 18 186 32 C 184 40 176 50 168 50 Z" fill="var(--color-signal-200)" opacity="0.7"/>
            </g>

            {{-- Belang dahi: garis organik --}}
            <path d="M108 42 C 112 50 112 58 110 64" stroke="var(--color-signal-700)" stroke-width="5" stroke-linecap="round" fill="none" opacity="0.5"/>
            <path d="M124 38 C 127 48 127 56 125 64" stroke="var(--color-signal-700)" stroke-width="5.5" stroke-linecap="round" fill="none" opacity="0.55"/>
            <path d="M140 42 C 136 50 136 58 138 64" stroke="var(--color-signal-700)" stroke-width="5" stroke-linecap="round" fill="none" opacity="0.5"/>

            {{-- === Mata: oval besar dengan highlight === --}}
            <g class="cat-eyes">
                {{-- Mata kiri --}}
                <ellipse cx="105" cy="84" rx="9" ry="10" fill="url(#cat-eye-shine)" />
                <ellipse cx="107" cy="82" rx="3" ry="3.5" fill="var(--color-surface)" opacity="0.95"/>
                <circle cx="103" cy="88" r="1.5" fill="var(--color-surface)" opacity="0.4"/>
                {{-- Mata kanan --}}
                <ellipse cx="143" cy="84" rx="9" ry="10" fill="url(#cat-eye-shine)" />
                <ellipse cx="145" cy="82" rx="3" ry="3.5" fill="var(--color-surface)" opacity="0.95"/>
                <circle cx="141" cy="88" r="1.5" fill="var(--color-surface)" opacity="0.4"/>
            </g>

            {{-- Pipi: glow halus --}}
            <ellipse cx="84" cy="98" rx="12" ry="9" fill="url(#cat-cheek-glow)" />
            <ellipse cx="164" cy="98" rx="12" ry="9" fill="url(#cat-cheek-glow)" />

            {{-- === Kumis: 3 sisi, agak melengkung === --}}
            <g stroke="var(--color-ink-500)" stroke-width="2" stroke-linecap="round" fill="none" opacity="0.65">
                <path d="M82 88 C 66 84 50 82 40 84" />
                <path d="M80 96 C 64 96 48 98 38 102" />
                <path d="M78 104 C 66 108 54 114 46 120" />
                <path d="M166 88 C 182 84 198 82 208 84" />
                <path d="M168 96 C 184 96 200 98 210 102" />
                <path d="M170 104 C 182 108 194 114 202 120" />
            </g>

            {{-- === Hidung: segitiga kecil rounded === --}}
            <path d="M120 98 C 122 96 126 96 128 98 L 126 104 C 125 106 123 106 122 104 Z" fill="var(--color-ink-800)" />

            {{-- === Mulut: animasi buka-tutup saat bicara === --}}
            <g class="cat-mouth">
                {{-- Garis senyum --}}
                <path d="M114 110 C 118 116 124 118 130 116 C 132 115 134 112 134 110" stroke="var(--color-ink-800)" stroke-width="2.5" stroke-linecap="round" fill="none" />
                {{-- Bukaan mulut (scale saat bicara) --}}
                <ellipse cx="124" cy="118" rx="7" ry="5.5" fill="var(--color-ink-800)" />
                {{-- Lidah kecil --}}
                <ellipse cx="124" cy="120" rx="4" ry="2.8" fill="var(--color-signal-200)" />
            </g>
        </g>
    </svg>
</span>
