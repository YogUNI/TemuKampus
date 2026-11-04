{{-- "Cara kerja": animated product demo menunjukkan 3 langkah mendaftar event. --}}
<section class="mx-auto w-full max-w-[1200px] px-4 py-6 sm:px-6 lg:px-8" aria-labelledby="judul-cara-kerja"
    x-data="howDemo()"
    x-intersect:enter="start()"
    x-intersect:leave="stop()"
>
    <div
        class="relative overflow-hidden rounded-[28px] border-[1.5px] border-ink-900 bg-ink-900 px-5 py-8 sm:px-10 sm:py-11"
        data-reveal="0"
    >
        {{-- Aksen geometris --}}
        <span class="pointer-events-none absolute -right-16 -top-16 h-[190px] w-[190px] rounded-full bg-signal-500/90" aria-hidden="true"></span>

        <div class="relative">
            {{-- Header --}}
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
                        <span class="ml-3 flex-1 rounded-md bg-ink-700 px-3 py-1 text-[10px] text-white/40">temukampus.test</span>
                    </div>

                    {{-- Content area --}}
                    <div class="relative aspect-[4/3] overflow-hidden bg-paper sm:aspect-video">

                        {{-- === Scene 1: Browse Catalog === --}}
                        <div
                            class="absolute inset-0 flex flex-col p-4 sm:p-5"
                            x-show="step === 0"
                            x-transition:enter="transition duration-300 ease-out"
                            x-transition:enter-start="opacity-0 translate-x-4"
                            x-transition:enter-end="opacity-100 translate-x-0"
                            x-transition:leave="transition duration-200 ease-in"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0 -translate-x-4"
                        >
                            {{-- Search bar --}}
                            <div class="flex items-center gap-2 rounded-[10px] border border-ink-200 bg-surface px-3 py-2">
                                <x-icon name="search" class="h-3.5 w-3.5 text-ink-400" />
                                <div class="demo-type h-2.5 w-28 rounded bg-ink-200" :style="step === 0 ? 'animation: demo-type 5s ease-in-out forwards' : 'animation: none'"></div>
                            </div>
                            {{-- Filter pills --}}
                            <div class="mt-3 flex flex-wrap gap-1.5">
                                <span class="rounded-full border border-ink-200 px-2.5 py-1 text-[9px] font-semibold text-ink-600">Gratis</span>
                                <span
                                    class="rounded-full border px-2.5 py-1 text-[9px] font-semibold transition-colors duration-300"
                                    :class="step === 0 ? 'demo-pill-active border-cobalt-500 bg-cobalt-500 text-white' : 'border-ink-200 text-ink-600'"
                                    :style="step === 0 ? 'animation: demo-pill-flash 5s ease-in-out forwards' : 'animation: none'"
                                >Seminar</span>
                                <span class="rounded-full border border-ink-200 px-2.5 py-1 text-[9px] font-semibold text-ink-600">Ber-SKP</span>
                            </div>
                            {{-- Event cards --}}
                            <div class="mt-3 grid flex-1 grid-cols-3 gap-2 sm:gap-2.5">
                                @foreach (['cobalt', 'signal', 'cobalt'] as $i => $color)
                                    <div
                                        class="flex flex-col overflow-hidden rounded-[8px] border transition-all duration-300"
                                        :class="step === 0 && {{ $i }} === 1 ? 'border-cobalt-500 shadow-lg scale-[1.03]' : 'border-ink-200'"
                                        :style="step === 0 ? 'animation: demo-card-pop-{{ $i }} 5s ease-in-out forwards' : 'animation: none'"
                                    >
                                        <div class="aspect-[3/2] bg-{{ $color }}-{{ $i === 1 ? '500' : '100' }}"></div>
                                        <div class="flex flex-1 flex-col gap-1 p-1.5 sm:p-2">
                                            <div class="h-1.5 w-3/4 rounded bg-ink-200"></div>
                                            <div class="h-1.5 w-1/2 rounded bg-ink-100"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            {{-- Cursor --}}
                            <svg
                                class="pointer-events-none absolute h-5 w-5 drop-shadow-md"
                                :style="step === 0 ? 'animation: demo-cursor-browse 5s cubic-bezier(.4,0,.2,1) forwards' : 'opacity:0'"
                                viewBox="0 0 24 24" aria-hidden="true"
                            >
                                <path d="M5.5 3.2l12.2 8.3-5.5 1.2-3 5.7z" fill="white" stroke="var(--color-ink-900)" stroke-width="1.8" stroke-linejoin="round"/>
                            </svg>
                        </div>

                        {{-- === Scene 2: Daftar & Upload === --}}
                        <div
                            class="absolute inset-0 flex flex-col p-4 sm:p-5"
                            x-show="step === 1"
                            x-transition:enter="transition duration-300 ease-out"
                            x-transition:enter-start="opacity-0 translate-x-4"
                            x-transition:enter-end="opacity-100 translate-x-0"
                            x-transition:leave="transition duration-200 ease-in"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0 -translate-x-4"
                        >
                            <p class="font-display text-[11px] font-extrabold text-ink-900 sm:text-xs">Pendaftaran Event</p>
                            {{-- Form fields --}}
                            <div class="mt-2.5 space-y-2">
                                <div>
                                    <div class="mb-0.5 text-[8px] font-semibold text-ink-500">Nama lengkap</div>
                                    <div class="overflow-hidden rounded-md border border-ink-200 bg-surface px-2 py-1.5">
                                        <div class="h-2 w-24 rounded bg-ink-100" :style="step === 1 ? 'animation: demo-type 5s ease-in-out forwards' : 'animation: none'"></div>
                                    </div>
                                </div>
                                <div>
                                    <div class="mb-0.5 text-[8px] font-semibold text-ink-500">Bukti transfer</div>
                                    <div
                                        class="flex items-center justify-center rounded-md border-2 border-dashed py-3 transition-colors duration-300"
                                        :class="step === 1 ? 'demo-upload-zone' : 'border-ink-200'"
                                        :style="step === 1 ? 'animation: demo-upload-flash 5s ease-in-out forwards' : 'animation: none'"
                                    >
                                        <div class="flex items-center gap-1.5">
                                            <x-icon name="upload" class="h-3 w-3 text-ink-400" />
                                            <span class="text-[8px] text-ink-400"
                                                :style="step === 1 ? 'animation: demo-upload-text 5s ease-in-out forwards' : ''"
                                                x-text="step === 1 ? uploadText : 'Unggah file'"
                                            >Unggah file</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            {{-- Submit button --}}
                            <div
                                class="mt-auto rounded-[8px] py-2 text-center text-[9px] font-bold transition-all duration-300"
                                :class="step === 1 ? 'demo-submit' : 'bg-ink-200 text-ink-500'"
                                :style="step === 1 ? 'animation: demo-submit-pop 5s ease-in-out forwards' : 'animation: none'"
                            >
                                Daftar Sekarang
                            </div>
                            {{-- Cursor --}}
                            <svg
                                class="pointer-events-none absolute h-5 w-5 drop-shadow-md"
                                :style="step === 1 ? 'animation: demo-cursor-register 5s cubic-bezier(.4,0,.2,1) forwards' : 'opacity:0'"
                                viewBox="0 0 24 24" aria-hidden="true"
                            >
                                <path d="M5.5 3.2l12.2 8.3-5.5 1.2-3 5.7z" fill="white" stroke="var(--color-ink-900)" stroke-width="1.8" stroke-linejoin="round"/>
                            </svg>
                        </div>

                        {{-- === Scene 3: Tiket Masuk === --}}
                        <div
                            class="absolute inset-0 flex items-center justify-center p-4 sm:p-5"
                            x-show="step === 2"
                            x-transition:enter="transition duration-300 ease-out"
                            x-transition:enter-start="opacity-0 translate-y-4"
                            x-transition:enter-end="opacity-100 translate-y-0"
                            x-transition:leave="transition duration-200 ease-in"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0 translate-y-4"
                        >
                            <div
                                class="w-full max-w-[200px]"
                                :style="step === 2 ? 'animation: demo-ticket-in 5s ease-out forwards' : 'animation: none; opacity: 0'"
                            >
                                <div class="rounded-[12px] border-[1.5px] border-ink-900 bg-surface p-3 shadow-sticker sm:p-4">
                                    <div class="text-center font-display text-[10px] font-extrabold tracking-wide text-cobalt-500 sm:text-[11px]">TIKET MASUK</div>
                                    {{-- QR grid --}}
                                    <div class="mx-auto mt-2.5 grid h-16 w-16 grid-cols-5 grid-rows-5 gap-px overflow-hidden rounded-md border border-ink-200 sm:h-20 sm:w-20">
                                        @for ($q = 0; $q < 25; $q++)
                                            <span class="bg-ink-{{ rand(0, 1) ? '800' : '100' }}"></span>
                                        @endfor
                                    </div>
                                    <div class="mt-2.5 border-t border-dashed border-ink-200 pt-2 text-center">
                                        <div class="text-[8px] text-ink-500">Peserta</div>
                                        <div class="text-[10px] font-bold text-ink-900">Yoga Gustira</div>
                                    </div>
                                    {{-- Confirmed badge --}}
                                    <div
                                        class="mx-auto mt-2 flex w-fit items-center gap-1 rounded-full bg-mint-100 px-2 py-0.5"
                                        :style="step === 2 ? 'animation: demo-badge-pop 5s ease-out forwards' : 'animation: none; opacity: 0'"
                                    >
                                        <x-icon name="check" class="h-2.5 w-2.5 text-mint-700" />
                                        <span class="text-[8px] font-bold text-mint-700">Terkonfirmasi</span>
                                    </div>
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
                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[10px] font-display text-sm font-extrabold tabular transition-colors duration-200"
                                    :class="step === {{ $idx }} ? 'bg-cobalt-500 text-white' : 'bg-ink-700 text-white/40'"
                                >{{ $idx + 1 }}</span>
                                <div class="min-w-0">
                                    <h3
                                        class="font-display text-[15px] font-extrabold leading-tight tracking-[-0.01em] transition-colors duration-200 sm:text-[17px]"
                                        :class="step === {{ $idx }} ? 'text-white' : 'text-white/40'"
                                    >{{ $s[0] }}</h3>
                                    <p
                                        class="mt-1 text-[13px] leading-relaxed text-white/50 transition-all duration-300"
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
                                    :style="step === {{ $idx }} && running ? 'animation: demo-progress 5s linear forwards' : 'width: 0'"
                                ></div>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>
</section>
