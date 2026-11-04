{{-- "Cara kerja": animated product demo dengan cursor klik, zoom, dan transisi halaman. --}}
<section class="mx-auto w-full max-w-[1200px] px-4 py-6 sm:px-6 lg:px-8" aria-labelledby="judul-cara-kerja"
    x-data="howDemo()"
    x-intersect:enter="start()"
    x-intersect:leave="stop()"
>
    <div
        class="relative overflow-hidden rounded-[28px] border-[1.5px] border-ink-900 bg-ink-900 px-5 py-8 sm:px-10 sm:py-11"
        data-reveal="0"
    >
        <span class="pointer-events-none absolute -right-16 -top-16 h-[190px] w-[190px] rounded-full bg-signal-500/90" aria-hidden="true"></span>

        <div class="relative">
            <h2 id="judul-cara-kerja" class="font-display text-2xl font-extrabold tracking-[-0.02em] text-white sm:text-[32px]">
                Daftar acara, tiga langkah
            </h2>
            <p class="mt-2 max-w-[52ch] text-[15px] leading-relaxed text-white/60">
                Tidak ada grup WhatsApp yang harus dicari, tidak ada formulir yang harus ditanyakan ke kakak tingkat.
            </p>

            <div class="mt-8 grid items-start gap-8 lg:grid-cols-[1.15fr_1fr] lg:gap-10">

                {{-- ====== KIRI: Browser mockup ====== --}}
                <div class="overflow-hidden rounded-[16px] border border-white/10 bg-ink-800 shadow-xl">
                    {{-- Chrome bar --}}
                    <div class="flex items-center gap-2 border-b border-white/10 px-4 py-2.5">
                        <span class="h-[10px] w-[10px] rounded-full bg-danger-500/80"></span>
                        <span class="h-[10px] w-[10px] rounded-full bg-amber-100/60"></span>
                        <span class="h-[10px] w-[10px] rounded-full bg-mint-500/60"></span>
                        <span class="ml-3 flex-1 rounded-md bg-ink-700 px-3 py-1 text-[10px] text-white/40"
                            x-text="step === 0 ? 'temukampus.test' : step === 1 ? 'temukampus.test/e/seminar-ai' : 'temukampus.test/tiket'"
                        >temukampus.test</span>
                    </div>

                    {{-- Content area --}}
                    <div class="relative aspect-[4/3] overflow-hidden bg-paper sm:aspect-video">

                        {{-- ═══ Scene 1: Browse Catalog ═══ --}}
                        <div
                            class="absolute inset-0 overflow-hidden"
                            x-show="step === 0"
                            x-transition:enter="transition duration-500 ease-out"
                            x-transition:enter-start="opacity-0"
                            x-transition:enter-end="opacity-100"
                            x-transition:leave="transition duration-300 ease-in"
                            x-transition:leave-start="opacity-100 scale-100"
                            x-transition:leave-end="opacity-0 scale-110"
                        >
                            {{-- Zoomable viewport --}}
                            <div class="h-full w-full origin-center" :style="step === 0 ? 'animation: scene1-camera 6s cubic-bezier(.16,1,.3,1) forwards' : ''">
                                {{-- Mini nav bar --}}
                                <div class="flex items-center justify-between border-b border-ink-100 px-3 py-1.5 sm:px-4 sm:py-2">
                                    <div class="flex items-center gap-1.5">
                                        <span class="flex h-4 w-4 items-center justify-center rounded-[4px] bg-cobalt-500 sm:h-5 sm:w-5"><span class="text-[6px] font-extrabold text-white sm:text-[7px]">TK</span></span>
                                        <span class="font-display text-[8px] font-extrabold text-ink-900 sm:text-[10px]">TemuKampus</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="hidden rounded-md border border-ink-200 px-2 py-0.5 text-[7px] text-ink-400 sm:inline">Cari acara...</span>
                                        <span class="h-4 w-4 rounded-full bg-ink-900 sm:h-5 sm:w-5"><span class="flex h-full w-full items-center justify-center text-[6px] font-bold text-white">PE</span></span>
                                    </div>
                                </div>
                                {{-- Hero text --}}
                                <div class="px-3 pt-2 sm:px-4 sm:pt-3">
                                    <div class="h-2 w-28 rounded bg-ink-800 sm:h-2.5 sm:w-36"></div>
                                    <div class="mt-1 h-1.5 w-40 rounded bg-ink-200 sm:w-52"></div>
                                </div>
                                {{-- Search bar --}}
                                <div class="mx-3 mt-2 flex items-center gap-1.5 rounded-[8px] border-[1.5px] border-ink-200 px-2 py-1.5 sm:mx-4 sm:mt-3 sm:py-2">
                                    <svg class="h-2.5 w-2.5 text-ink-400 sm:h-3 sm:w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="7"/><path d="m21 21-4.3-4.3"/></svg>
                                    <div class="h-1.5 rounded bg-ink-200 sm:h-2" :style="step === 0 ? 'animation: demo-type 6s ease-in-out forwards' : 'width: 0'"></div>
                                </div>
                                {{-- Filter pills --}}
                                <div class="mx-3 mt-2 flex gap-1 sm:mx-4 sm:gap-1.5">
                                    <span class="rounded-full border border-ink-200 px-2 py-0.5 text-[7px] font-semibold text-ink-600 sm:text-[8px]">Gratis</span>
                                    <span
                                        class="rounded-full border px-2 py-0.5 text-[7px] font-semibold transition-all duration-300 sm:text-[8px]"
                                        :style="step === 0 ? 'animation: demo-pill-click 6s ease-in-out forwards' : ''"
                                    >Seminar</span>
                                    <span class="rounded-full border border-ink-200 px-2 py-0.5 text-[7px] font-semibold text-ink-600 sm:text-[8px]">Ber-SKP</span>
                                    <span class="hidden rounded-full border border-ink-200 px-2 py-0.5 text-[7px] font-semibold text-ink-600 sm:inline sm:text-[8px]">Workshop</span>
                                </div>
                                {{-- Event cards --}}
                                <div class="mx-3 mt-2.5 grid grid-cols-3 gap-1.5 sm:mx-4 sm:mt-3 sm:gap-2">
                                    @foreach ([['bg-cobalt-100', 'HT'], ['bg-signal-500', 'UF'], ['bg-cobalt-500', 'WC']] as $ci => $card)
                                        <div
                                            class="overflow-hidden rounded-[6px] border transition-all duration-300 sm:rounded-[8px]"
                                            :style="step === 0 ? 'animation: demo-card{{ $ci }} 6s cubic-bezier(.16,1,.3,1) forwards' : ''"
                                        >
                                            <div class="relative aspect-[4/5] {{ $card[0] }} flex items-center justify-center">
                                                <span class="font-display text-lg font-extrabold text-white/80 sm:text-xl">{{ $card[1] }}</span>
                                            </div>
                                            <div class="space-y-0.5 p-1.5 sm:p-2">
                                                <div class="h-1.5 w-3/4 rounded bg-ink-200"></div>
                                                <div class="h-1 w-1/2 rounded bg-ink-100"></div>
                                                <div class="mt-1 h-1 w-2/3 rounded bg-ink-100"></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            {{-- Cursor + click ripple --}}
                            <svg class="pointer-events-none absolute z-20 h-5 w-5 drop-shadow-lg sm:h-6 sm:w-6" :style="step === 0 ? 'animation: cursor1 6s cubic-bezier(.4,0,.2,1) forwards' : 'opacity:0'" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M5.5 3.2l12.2 8.3-5.5 1.2-3 5.7z" fill="white" stroke="var(--color-ink-900)" stroke-width="1.8" stroke-linejoin="round"/>
                            </svg>
                            <span class="pointer-events-none absolute z-10 h-6 w-6 rounded-full border-2 border-cobalt-500" :style="step === 0 ? 'animation: click1a 6s ease-out forwards' : 'opacity:0'" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute z-10 h-6 w-6 rounded-full border-2 border-cobalt-500" :style="step === 0 ? 'animation: click1b 6s ease-out forwards' : 'opacity:0'" aria-hidden="true"></span>
                        </div>

                        {{-- ═══ Scene 2: Register ═══ --}}
                        <div
                            class="absolute inset-0 overflow-hidden"
                            x-show="step === 1"
                            x-transition:enter="transition duration-500 ease-out"
                            x-transition:enter-start="opacity-0 scale-95"
                            x-transition:enter-end="opacity-100 scale-100"
                            x-transition:leave="transition duration-300 ease-in"
                            x-transition:leave-start="opacity-100 scale-100"
                            x-transition:leave-end="opacity-0 scale-105"
                        >
                            <div class="h-full w-full origin-center" :style="step === 1 ? 'animation: scene2-camera 6s cubic-bezier(.16,1,.3,1) forwards' : ''">
                                {{-- Mini nav --}}
                                <div class="flex items-center justify-between border-b border-ink-100 px-3 py-1.5 sm:px-4 sm:py-2">
                                    <div class="flex items-center gap-1.5">
                                        <span class="flex h-4 w-4 items-center justify-center rounded-[4px] bg-cobalt-500 sm:h-5 sm:w-5"><span class="text-[6px] font-extrabold text-white sm:text-[7px]">TK</span></span>
                                        <span class="font-display text-[8px] font-extrabold text-ink-900 sm:text-[10px]">TemuKampus</span>
                                    </div>
                                    <span class="h-4 w-4 rounded-full bg-ink-900 sm:h-5 sm:w-5"></span>
                                </div>
                                {{-- Event header --}}
                                <div class="flex gap-2 border-b border-ink-100 px-3 py-2 sm:gap-3 sm:px-4 sm:py-3">
                                    <div class="h-10 w-8 shrink-0 rounded-[4px] bg-signal-500 sm:h-14 sm:w-11 sm:rounded-[6px]"></div>
                                    <div class="min-w-0">
                                        <div class="h-2 w-28 rounded bg-ink-800 sm:h-2.5 sm:w-40"></div>
                                        <div class="mt-1 h-1.5 w-20 rounded bg-ink-200 sm:w-28"></div>
                                        <div class="mt-1 flex items-center gap-1">
                                            <span class="h-1 w-1 rounded-full bg-mint-500"></span>
                                            <span class="h-1 w-12 rounded bg-mint-100 sm:w-16"></span>
                                        </div>
                                    </div>
                                </div>
                                {{-- Form --}}
                                <div class="px-3 pt-2 sm:px-4 sm:pt-3">
                                    <div class="font-display text-[9px] font-extrabold text-ink-900 sm:text-[11px]">Pendaftaran</div>
                                    <div class="mt-2 space-y-1.5 sm:space-y-2">
                                        <div>
                                            <div class="text-[6px] font-semibold text-ink-500 sm:text-[7px]">Nama lengkap</div>
                                            <div class="mt-0.5 overflow-hidden rounded-[5px] border border-ink-200 px-1.5 py-1 sm:rounded-md sm:px-2 sm:py-1.5">
                                                <div class="h-1.5 rounded bg-ink-100 sm:h-2" :style="step === 1 ? 'animation: demo-type 6s ease-in-out forwards' : 'width: 0'"></div>
                                            </div>
                                        </div>
                                        <div>
                                            <div class="text-[6px] font-semibold text-ink-500 sm:text-[7px]">Bukti transfer</div>
                                            <div
                                                class="mt-0.5 flex items-center justify-center rounded-[5px] border-[1.5px] border-dashed py-2 transition-all duration-300 sm:rounded-md sm:py-3"
                                                :style="step === 1 ? 'animation: demo-upload-zone 6s ease-in-out forwards' : ''"
                                            >
                                                <div class="flex items-center gap-1">
                                                    <svg class="h-2.5 w-2.5 text-ink-400 sm:h-3 sm:w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M17 8l-5-5-5 5M12 3v12"/></svg>
                                                    <span class="text-[7px] text-ink-400 sm:text-[8px]" x-text="step === 1 ? uploadText : 'Unggah file'">Unggah file</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    {{-- Submit --}}
                                    <div
                                        class="mt-2 rounded-[6px] py-1.5 text-center text-[8px] font-bold transition-all duration-300 sm:mt-3 sm:rounded-[8px] sm:py-2 sm:text-[9px]"
                                        :style="step === 1 ? 'animation: demo-submit-btn 6s ease-in-out forwards' : ''"
                                    >Daftar Sekarang</div>
                                </div>
                            </div>

                            {{-- Cursor + click ripples --}}
                            <svg class="pointer-events-none absolute z-20 h-5 w-5 drop-shadow-lg sm:h-6 sm:w-6" :style="step === 1 ? 'animation: cursor2 6s cubic-bezier(.4,0,.2,1) forwards' : 'opacity:0'" viewBox="0 0 24 24" aria-hidden="true">
                                <path d="M5.5 3.2l12.2 8.3-5.5 1.2-3 5.7z" fill="white" stroke="var(--color-ink-900)" stroke-width="1.8" stroke-linejoin="round"/>
                            </svg>
                            <span class="pointer-events-none absolute z-10 h-6 w-6 rounded-full border-2 border-cobalt-500" :style="step === 1 ? 'animation: click2a 6s ease-out forwards' : 'opacity:0'" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute z-10 h-6 w-6 rounded-full border-2 border-cobalt-500" :style="step === 1 ? 'animation: click2b 6s ease-out forwards' : 'opacity:0'" aria-hidden="true"></span>
                        </div>

                        {{-- ═══ Scene 3: Tiket ═══ --}}
                        <div
                            class="absolute inset-0 flex items-center justify-center overflow-hidden bg-paper"
                            x-show="step === 2"
                            x-transition:enter="transition duration-500 ease-out"
                            x-transition:enter-start="opacity-0 scale-90"
                            x-transition:enter-end="opacity-100 scale-100"
                            x-transition:leave="transition duration-300 ease-in"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0 scale-95"
                        >
                            <div class="w-full max-w-[55%] sm:max-w-[45%]" :style="step === 2 ? 'animation: demo-ticket-enter 6s cubic-bezier(.16,1,.3,1) forwards' : 'opacity:0'">
                                <div class="rounded-[10px] border-[1.5px] border-ink-900 bg-surface shadow-sticker sm:rounded-[14px]">
                                    {{-- Ticket top --}}
                                    <div class="border-b border-dashed border-ink-200 px-3 pb-2.5 pt-3 text-center sm:px-4 sm:pb-3 sm:pt-4">
                                        <div class="font-display text-[9px] font-extrabold tracking-widest text-cobalt-500 sm:text-[11px]">TIKET MASUK</div>
                                        <div class="mt-1 text-[7px] text-ink-500 sm:text-[8px]">Seminar AI & Machine Learning</div>
                                    </div>
                                    {{-- QR --}}
                                    <div class="flex justify-center py-2.5 sm:py-3" :style="step === 2 ? 'animation: demo-qr-in 6s cubic-bezier(.16,1,.3,1) forwards' : 'opacity:0'">
                                        <div class="grid h-14 w-14 grid-cols-7 grid-rows-7 gap-px overflow-hidden rounded-md border border-ink-200 p-0.5 sm:h-[72px] sm:w-[72px] sm:rounded-lg">
                                            @for ($q = 0; $q < 49; $q++)
                                                <span class="{{ collect(['bg-ink-800','bg-ink-100','bg-ink-800','bg-ink-100'])->random() }}"></span>
                                            @endfor
                                        </div>
                                    </div>
                                    {{-- Info --}}
                                    <div class="border-t border-dashed border-ink-200 px-3 py-2 sm:px-4 sm:py-2.5">
                                        <div class="flex items-center justify-between">
                                            <div>
                                                <div class="text-[6px] text-ink-400 sm:text-[7px]">Peserta</div>
                                                <div class="text-[8px] font-bold text-ink-900 sm:text-[10px]">Yoga Gustira</div>
                                            </div>
                                            <div class="text-right">
                                                <div class="text-[6px] text-ink-400 sm:text-[7px]">Kode</div>
                                                <div class="font-mono text-[8px] font-bold text-ink-900 sm:text-[10px]">TK-7F3KQ9</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                {{-- Badge --}}
                                <div class="mt-2 flex justify-center sm:mt-3" :style="step === 2 ? 'animation: demo-badge-bounce 6s cubic-bezier(.34,1.56,.64,1) forwards' : 'opacity:0'">
                                    <span class="flex items-center gap-1 rounded-full border-[1.5px] border-mint-500 bg-mint-100 px-2.5 py-1 shadow-sm sm:px-3">
                                        <svg class="h-3 w-3 text-mint-700 sm:h-3.5 sm:w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"><path d="M20 6L9 17l-5-5"/></svg>
                                        <span class="text-[8px] font-bold text-mint-700 sm:text-[10px]">Terkonfirmasi</span>
                                    </span>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>

                {{-- ====== KANAN: Step list ====== --}}
                <ol class="flex flex-col gap-1">
                    @foreach ([
                        ['Temukan acaranya', 'Saring katalog berdasarkan kategori, harga, format, atau kecocokan dengan program studimu.'],
                        ['Daftar & unggah bukti', 'Isi formulir sekali, unggah bukti transfer kalau berbayar. Panitia memverifikasi maksimal 1×24 jam.'],
                        ['Tunjukkan tiketnya', 'Tiket dengan kode unik masuk ke akunmu. Tunjukkan kodenya di meja registrasi saat hari-H.'],
                    ] as $idx => $s)
                        <li
                            class="group cursor-pointer rounded-[14px] p-3 transition-colors duration-200 sm:p-4"
                            :class="step === {{ $idx }} ? 'bg-white/[0.07]' : 'hover:bg-white/[0.03]'"
                            @click="goTo({{ $idx }})"
                        >
                            <div class="flex items-start gap-3">
                                <span
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[10px] font-display text-sm font-extrabold tabular transition-all duration-300"
                                    :class="step === {{ $idx }} ? 'bg-cobalt-500 text-white scale-110' : 'bg-ink-700 text-white/40 scale-100'"
                                >{{ $idx + 1 }}</span>
                                <div class="min-w-0">
                                    <h3
                                        class="font-display text-[15px] font-extrabold leading-tight tracking-[-0.01em] transition-colors duration-200 sm:text-[17px]"
                                        :class="step === {{ $idx }} ? 'text-white' : 'text-white/40'"
                                    >{{ $s[0] }}</h3>
                                    <p
                                        class="mt-1 text-[13px] leading-relaxed text-white/50"
                                        x-show="step === {{ $idx }}"
                                        x-collapse
                                    >{{ $s[1] }}</p>
                                </div>
                            </div>
                            {{-- Progress bar --}}
                            <div
                                class="mt-2.5 ml-11 h-[3px] overflow-hidden rounded-full bg-white/10"
                                x-show="step === {{ $idx }}"
                                x-transition
                            >
                                <div
                                    class="h-full rounded-full bg-cobalt-500"
                                    :style="step === {{ $idx }} && running ? 'animation: demo-progress 6s linear forwards' : 'width: 0'"
                                ></div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>
</section>
