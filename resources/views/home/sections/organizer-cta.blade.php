{{-- Ajakan untuk pengurus ormawa/UKM: satu-satunya jalur publikasi acara (F-02). --}}
<section class="mx-auto w-full max-w-[1200px] px-4 pb-14 pt-4 sm:px-6 lg:px-8" aria-labelledby="judul-penyelenggara">
    <div
        class="ticket-shape relative overflow-hidden rounded-[26px] border-[1.5px] border-ink-900 bg-signal-500 px-6 py-8 sm:px-10 sm:py-10"
        style="--notch-y: 50%"
        data-reveal="0"
    >
        <div class="flex flex-col items-start justify-between gap-6 sm:flex-row sm:items-center">
            <div class="max-w-[54ch]">
                <h2 id="judul-penyelenggara" class="font-display text-2xl font-extrabold leading-tight tracking-[-0.02em] text-ink-900 sm:text-[30px]">
                    Punya acara kampus? Terbitkan di sini.
                </h2>
                <p class="mt-2 text-[15px] leading-relaxed text-ink-900/80">
                    Ormawa, UKM, dan UKK UMB bisa mengelola acara, memverifikasi pembayaran, dan mengecek kehadiran
                    lewat satu panel. Gratis, cukup satu akun penyelenggara.
                </p>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-4">
                @auth
                    <a
                        href="{{ url('/ajukan-penyelenggara') }}"
                        class="inline-flex h-12 items-center justify-center gap-2 rounded-[12px] border-[1.5px] border-ink-900 bg-ink-900 px-5 text-[15px] font-bold text-white transition-transform duration-150 hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink-900 focus-visible:ring-offset-2 focus-visible:ring-offset-signal-500"
                    >
                        Ajukan organisasi
                        <x-icon name="arrow-right" :size="16" />
                    </a>
                @else
                    <a
                        href="{{ url('/register?peran=penyelenggara') }}"
                        class="inline-flex h-12 items-center justify-center gap-2 rounded-[12px] border-[1.5px] border-ink-900 bg-ink-900 px-5 text-[15px] font-bold text-white transition-transform duration-150 hover:-translate-y-0.5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ink-900 focus-visible:ring-offset-2 focus-visible:ring-offset-signal-500"
                    >
                        Daftar sebagai penyelenggara
                        <x-icon name="arrow-right" :size="16" />
                    </a>
                @endauth

                <a
                    href="{{ url('/acara') }}"
                    class="inline-flex min-h-11 items-center text-[15px] font-semibold text-ink-900 underline decoration-ink-900/40 underline-offset-4 hover:decoration-ink-900"
                >
                    Lihat acara kampus
                </a>
            </div>
        </div>
    </div>
</section>
