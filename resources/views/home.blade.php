@extends('layouts.app')

@section('full-title', 'TemuKampus — Event kampus UMB')

@section('content')
    <section class="mx-auto w-full max-w-[1200px] px-4 pb-2 pt-8 sm:px-6 sm:pt-12 lg:px-8">
        <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_21rem] lg:items-start lg:gap-12">

            <div class="max-w-2xl">
                <h1 class="font-display text-3xl leading-[1.1] tracking-tight sm:text-4xl lg:text-[2.75rem]">
                    Event kampus UMB,<br class="hidden sm:block"> tanpa cari-cari di grup WA.
                </h1>

                <p class="mt-4 max-w-xl text-base leading-relaxed text-ink-600">
                    Lihat jadwal, cek syarat, daftar sekali jalan. Tiket dan status pembayaran ada di satu tempat.
                </p>

                {{-- Kolom cari berbentuk tiket bertakik --}}
                <form
                    method="get"
                    action="{{ url('/acara') }}"
                    role="search"
                    class="ticket-shape shadow-ticket mt-7 flex w-full max-w-xl items-center gap-2 rounded-ticket border-[1.5px] border-ink-900 bg-surface p-2"
                >
                    <label for="cari-beranda" class="sr-only">Cari acara</label>
                    <div class="relative min-w-0 flex-1">
                        <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink-400">
                            <x-icon name="search" :size="18" />
                        </span>
                        <input
                            id="cari-beranda"
                            name="q"
                            type="search"
                            placeholder="Cari acara, organisasi, atau topik"
                            class="h-11 w-full border-0 bg-transparent pl-9 pr-2 text-base text-ink-900 placeholder:text-ink-400 focus:outline-none"
                        >
                    </div>
                    <x-button type="submit" class="shrink-0">Cari</x-button>
                </form>

                @if ($chips !== [])
                    <div class="mt-4 flex flex-wrap gap-2">
                        @foreach ($chips as $chip)
                            <x-chip :href="$chip['href']" :active="$chip['active']">{{ $chip['label'] }}</x-chip>
                        @endforeach
                    </div>
                @endif
            </div>

            {{--
                HTML section publik sudah dirender di controller lalu di-cache 60 detik
                (F-15). Aman memakai {!! !!} karena isinya keluaran view kami sendiri dan
                seluruh teks di dalamnya sudah di-escape oleh Blade.
            --}}
            {!! $heroHtml !!}
        </div>
    </section>

    {!! $upcomingHtml !!}

    {{-- "Cocok untuk kamu": hanya akun UMB dengan prodi dikenal, tidak di-cache --}}
    @if ($forYou->isNotEmpty())
        <section class="mx-auto w-full max-w-[1200px] px-4 py-8 sm:px-6 lg:px-8" aria-labelledby="judul-cocok">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <h2 id="judul-cocok" class="font-display text-xl font-semibold tracking-tight">Cocok untuk kamu</h2>
                    <p class="mt-1 text-sm text-ink-500">Sesuai program studi dan angkatanmu.</p>
                </div>
                <a href="{{ url('/acara?cocok=1') }}" class="inline-flex min-h-11 items-center text-sm font-medium text-cobalt-600 hover:text-cobalt-700">
                    Lihat semua
                </a>
            </div>

            <ul class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($forYou as $event)
                    <li>
                        <x-event-card :event="$event" />
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {!! $skpHtml !!}
@endsection
