@extends('layouts.app')

@section('title', 'Tentang TemuKampus')

@section('content')
    <div class="mx-auto w-full max-w-[1200px] px-4 pb-20 pt-8 sm:px-6 lg:px-8">

        {{-- Pembuka --}}
        <header class="max-w-[760px]">
            <h1 class="font-display text-[34px] font-extrabold leading-[1.02] tracking-[-0.03em] sm:text-[52px]">
                Event kampus, satu tempat.
            </h1>
            <p class="mt-4 text-[17px] leading-relaxed text-ink-500 sm:text-[19px]">
                TemuKampus mengumpulkan acara Universitas Mercu Buana yang biasanya tersebar di poster, story Instagram,
                dan grup WhatsApp. Satu katalog, syarat yang jelas, dan tiket yang tersimpan di akunmu.
            </p>
        </header>

        {{-- Masalah dan jawabannya, berpasangan --}}
        <section class="mt-12 grid gap-5 lg:grid-cols-3" aria-labelledby="judul-masalah">
            <h2 id="judul-masalah" class="sr-only">Masalah yang diselesaikan</h2>

            @foreach ([
                ['icon' => 'search', 'title' => 'Informasi berserakan', 'body' => 'Poster acara hilang tenggelam di grup chat. Di sini semua acara punya halaman yang bisa dicari, disaring, dan dibagikan.'],
                ['icon' => 'shield-check', 'title' => 'Syarat tidak jelas', 'body' => 'Siapa yang boleh ikut, berapa harganya, dapat SKP atau tidak, dan sampai kapan pendaftaran dibuka — semuanya tertulis sebelum kamu mendaftar.'],
                ['icon' => 'ticket', 'title' => 'Tiket mudah hilang', 'body' => 'Kode tiket, status verifikasi, dan tautan grup peserta tersimpan di akunmu, bisa dibuka lagi kapan saja dari ponsel.'],
            ] as $item)
                <article class="rounded-[18px] border-[1.5px] border-ink-200 bg-surface p-6">
                    <span class="flex h-11 w-11 items-center justify-center rounded-[12px] border-[1.5px] border-ink-900 bg-paper text-ink-900">
                        <x-icon :name="$item['icon']" :size="19" />
                    </span>
                    <h3 class="mt-4 font-display text-[19px] font-extrabold tracking-[-0.01em] text-ink-900">{{ $item['title'] }}</h3>
                    <p class="mt-1.5 text-[15px] leading-relaxed text-ink-500">{{ $item['body'] }}</p>
                </article>
            @endforeach
        </section>

        {{-- Alur tiga langkah --}}
        <section class="mt-14" aria-labelledby="judul-alur">
            <h2 id="judul-alur" class="font-display text-[26px] font-extrabold tracking-[-0.02em] sm:text-[32px]">
                Dari lihat poster sampai tiket di tangan
            </h2>

            <ol class="mt-6 grid gap-5 sm:grid-cols-3">
                @foreach ([
                    ['Temukan', 'Saring katalog berdasarkan kategori, harga, format, atau kecocokan dengan program studimu.'],
                    ['Daftar', 'Isi formulir sekali. Untuk acara berbayar, unggah bukti transfer; panitia memverifikasi maksimal 1×24 jam.'],
                    ['Datang', 'Tunjukkan kode tiket di meja registrasi. Kehadiran dicatat, poin SKP masuk.'],
                ] as $index => $step)
                    <li class="rounded-[18px] border-[1.5px] border-ink-900 bg-surface p-6">
                        <span class="flex h-9 w-9 items-center justify-center rounded-[10px] bg-cobalt-500 font-display text-[15px] font-extrabold text-white">
                            {{ $index + 1 }}
                        </span>
                        <h3 class="mt-3 font-display text-[18px] font-extrabold tracking-[-0.01em] text-ink-900">{{ $step[0] }}</h3>
                        <p class="mt-1 text-[15px] leading-relaxed text-ink-500">{{ $step[1] }}</p>
                    </li>
                @endforeach
            </ol>
        </section>

        {{-- Untuk siapa --}}
        <section class="mt-14" aria-labelledby="judul-untuk-siapa">
            <h2 id="judul-untuk-siapa" class="font-display text-[26px] font-extrabold tracking-[-0.02em] sm:text-[32px]">
                Untuk siapa
            </h2>

            <div class="mt-6 grid gap-5 sm:grid-cols-3">
                @foreach ([
                    ['icon' => 'graduation-cap', 'title' => 'Mahasiswa', 'body' => 'Cari acara yang cocok dengan prodi dan angkatanmu, lalu simpan tiketnya.'],
                    ['icon' => 'users', 'title' => 'Ormawa, UKM, UKK', 'body' => 'Terbitkan acara, verifikasi pembayaran, dan tandai kehadiran lewat satu panel.'],
                    ['icon' => 'building', 'title' => 'Kampus', 'body' => 'Superadmin memoderasi acara dan organisasi supaya informasi yang tayang tetap bisa dipertanggungjawabkan.'],
                ] as $item)
                    <article class="rounded-[18px] border-[1.5px] border-ink-200 bg-paper p-6">
                        <span class="flex h-10 w-10 items-center justify-center rounded-[11px] border-[1.5px] border-ink-900 bg-surface text-ink-900">
                            <x-icon :name="$item['icon']" :size="18" />
                        </span>
                        <h3 class="mt-3.5 font-display text-[17px] font-extrabold text-ink-900">{{ $item['title'] }}</h3>
                        <p class="mt-1 text-sm leading-relaxed text-ink-500">{{ $item['body'] }}</p>
                    </article>
                @endforeach
            </div>
        </section>

        {{-- Konteks proyek --}}
        <section class="mt-14 rounded-[22px] border-[1.5px] border-ink-900 bg-ink-900 px-6 py-9 text-white sm:px-10" aria-labelledby="judul-proyek">
            <h2 id="judul-proyek" class="font-display text-[24px] font-extrabold tracking-[-0.02em] sm:text-[28px]">
                Tentang proyek ini
            </h2>
            <p class="mt-3 max-w-[68ch] text-[15px] leading-relaxed text-white/70">
                TemuKampus dibangun sebagai proyek mata kuliah Pemrograman Web Enterprise di Universitas Mercu Buana,
                dengan standar kerja produksi: basis data ternormalisasi, otorisasi berbasis kebijakan, unggahan berkas
                yang divalidasi, dan pengujian otomatis untuk setiap aturan bisnis.
            </p>
            <p class="mt-3 max-w-[68ch] text-[15px] leading-relaxed text-white/70">
                Datanya tiruan. Tidak ada data mahasiswa sungguhan di lingkungan demo.
            </p>

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <a
                    href="{{ route('events.index') }}"
                    class="inline-flex h-12 items-center justify-center gap-2 rounded-[12px] border-[1.5px] border-white bg-white px-5 text-[15px] font-bold text-ink-900 transition-transform duration-150 hover:-translate-y-0.5"
                >
                    Jelajahi acara
                    <x-icon name="arrow-right" :size="16" />
                </a>

                <a
                    href="{{ route('pages.help') }}"
                    class="inline-flex min-h-11 items-center text-[15px] font-semibold text-white underline decoration-white/40 underline-offset-4 hover:decoration-white"
                >
                    Ada pertanyaan?
                </a>
            </div>
        </section>
    </div>
@endsection
