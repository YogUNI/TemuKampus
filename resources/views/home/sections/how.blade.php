{{-- "Cara kerja": tiga langkah nyata yang dilalui peserta (F-15, docs/07). --}}
<section class="mx-auto w-full max-w-[1200px] px-4 py-6 sm:px-6 lg:px-8" aria-labelledby="judul-cara-kerja">
    <div
        class="relative overflow-hidden rounded-[28px] border-[1.5px] border-ink-900 bg-ink-900 px-6 py-9 text-white sm:px-10 sm:py-11"
        data-reveal="0"
    >
        {{-- Aksen geometris: lingkaran signal + garis perforasi, bukan gradien. --}}
        <span class="pointer-events-none absolute -right-16 -top-16 h-[190px] w-[190px] rounded-full bg-signal-500/90" aria-hidden="true"></span>
        <span class="pointer-events-none absolute -bottom-10 right-24 h-[90px] w-[90px] rounded-[18px] border-[3px] border-white/20" aria-hidden="true"></span>
        <span class="pointer-events-none absolute -bottom-3 right-5 z-10 rotate-3">
            <x-cat-mascot class="w-[86px]" />
        </span>

        <div class="relative">
            <h2 id="judul-cara-kerja" class="font-display text-2xl font-extrabold tracking-[-0.02em] sm:text-[32px]">
                Daftar acara, tiga langkah
            </h2>
            <p class="mt-2 max-w-[52ch] text-[15px] leading-relaxed text-white/70">
                Tidak ada grup WhatsApp yang harus dicari, tidak ada formulir yang harus ditanyakan ke kakak tingkat.
            </p>

            <ol class="mt-8 grid gap-7 sm:grid-cols-3 sm:gap-6">
                @foreach ([
                    ['Temukan acaranya', 'Saring katalog berdasarkan kategori, harga, format, atau kecocokan dengan program studimu.'],
                    ['Daftar & unggah bukti', 'Isi formulir sekali, unggah bukti transfer kalau berbayar. Panitia memverifikasi maksimal 1×24 jam.'],
                    ['Tunjukkan tiketnya', 'Tiket dengan kode unik masuk ke akunmu. Tunjukkan kodenya di meja registrasi saat hari-H.'],
                ] as $index => $step)
                    <li class="relative">
                        {{-- Garis putus-putus penghubung antar langkah (≥640 px). --}}
                        @if (! $loop->last)
                            <span class="pointer-events-none absolute left-[52px] right-0 top-[22px] hidden border-t-2 border-dashed border-white/25 sm:block" aria-hidden="true"></span>
                        @endif

                        <span class="relative z-10 flex h-11 w-11 items-center justify-center rounded-[13px] bg-cobalt-500 font-display text-[17px] font-extrabold tabular text-white">
                            {{ $index + 1 }}
                        </span>

                        <h3 class="mt-4 font-display text-[19px] font-extrabold leading-tight tracking-[-0.01em]">
                            {{ $step[0] }}
                        </h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-white/70">
                            {{ $step[1] }}
                        </p>
                    </li>
                @endforeach
            </ol>
        </div>
    </div>
</section>
