@extends('layouts.app')

@section('full-title', 'TemuKampus — Event kampus UMB')

@section('content')
    {{-- Hero Section (Arah Visual: Grid 1fr 540px, Ticket Search Bar bertakik, Fan Cards 3 susun) --}}
    <section class="mx-auto w-full max-w-[1200px] px-4 pt-6 sm:pt-12 pb-10 sm:px-6 lg:px-8">
        <div class="grid grid-cols-1 gap-10 lg:grid-cols-[1fr_540px] lg:items-center lg:gap-10">

            <div class="max-w-xl">
                <h1 class="font-display text-[36px] sm:text-[52px] lg:text-[68px] font-extrabold leading-[1.02] sm:leading-[0.98] tracking-[-0.035em] text-ink-900">
                    Event kampus UMB,<br class="hidden sm:block"> tanpa cari-cari di grup WA.
                </h1>

                <p class="mt-3 sm:mt-5 max-w-[460px] text-base sm:text-[19px] leading-relaxed text-ink-500">
                    Lihat jadwal, cek syarat, daftar sekali jalan. Poster, harga, SKP, dan siapa yang boleh ikut, semuanya jelas sebelum kamu daftar.
                </p>

                {{-- Kolom cari berbentuk tiket bertakik presisi --}}
                <form
                    method="get"
                    action="{{ url('/acara') }}"
                    role="search"
                    class="ticket mt-6 sm:mt-7 flex h-16 sm:h-[72px] w-full max-w-[560px] items-center gap-3 px-3 sm:px-4 pl-6 sm:pl-7"
                    style="--ny: 50%;"
                >
                    <label for="cari-beranda" class="sr-only">Cari event, organisasi, topik</label>
                    <span class="pointer-events-none text-ink-900 shrink-0">
                        <x-icon name="search" :size="20" />
                    </span>
                    <input
                        id="cari-beranda"
                        name="q"
                        type="search"
                        placeholder="Cari event, organisasi, topik"
                        class="h-full flex-1 border-0 bg-transparent text-sm sm:text-base font-sans font-medium text-ink-900 placeholder:text-ink-500 focus:outline-none"
                    >
                    <button
                        type="submit"
                        class="inline-flex h-11 sm:h-12 items-center justify-center rounded-[10px] bg-cobalt-500 px-5 sm:px-6 font-sans text-sm sm:text-base font-bold text-white shadow-none hover:bg-cobalt-600 transition-transform active:scale-95 shrink-0"
                    >
                        Cari
                    </button>
                </form>

                @if ($chips !== [])
                    <div class="mt-5 sm:mt-6 flex flex-wrap gap-2">
                        @foreach ($chips as $chip)
                            <x-chip :href="$chip['href']" :active="$chip['active']">{{ $chip['label'] }}</x-chip>
                        @endforeach
                    </div>
                @endif
            </div>

            {{--
                HTML section publik hero sudah dirender di controller lalu di-cache 60 detik (F-15).
            --}}
            {!! $heroHtml !!}
        </div>
    </section>

    {{-- Section "Segera Berlangsung" --}}
    {!! $upcomingHtml !!}

    {{-- "Cocok untuk kamu": hanya akun UMB dengan prodi dikenal, tidak di-cache --}}
    @if ($forYou->isNotEmpty())
        <section class="mx-auto w-full max-w-[1200px] px-4 py-8 sm:px-6 lg:px-8 pb-14" aria-labelledby="judul-cocok">
            <div class="flex items-baseline justify-between mb-4">
                <div>
                    <h2 id="judul-cocok" class="font-display text-2xl sm:text-[30px] font-extrabold tracking-[-0.02em] text-ink-900">Cocok untuk kamu</h2>
                    <p class="mt-1 text-sm text-ink-500">Sesuai program studi dan angkatanmu.</p>
                </div>
                <a href="{{ url('/acara?cocok=1') }}" class="font-sans text-sm sm:text-[15px] font-semibold text-cobalt-500 underline hover:text-cobalt-600">
                    Lihat semua
                </a>
            </div>

            <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
                @foreach ($forYou as $event)
                    <li>
                        <x-event-card :event="$event" />
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Section "Ber-SKP" --}}
    {!! $skpHtml !!}
@endsection
