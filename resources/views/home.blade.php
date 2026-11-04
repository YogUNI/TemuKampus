@extends('layouts.app')

@section('full-title', 'TemuKampus — Event kampus UMB')

@section('content')
    <section class="mx-auto w-full max-w-[1200px] px-4 pb-2 pt-6 sm:px-6 sm:pt-10 lg:px-8 lg:pt-12">
        <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_540px] lg:items-center lg:gap-10">

            <div data-reveal="0">
                <h1 class="font-display text-[36px] font-extrabold leading-[1.02] tracking-[-0.03em] sm:text-5xl sm:leading-[1.05] lg:text-[68px] lg:leading-[.98] lg:tracking-[-0.035em]">
                    Event kampus UMB, tanpa cari-cari di grup WA.
                </h1>

                <p class="mt-3 max-w-[460px] text-base leading-relaxed text-ink-500 sm:mt-5 sm:text-[19px]">
                    Lihat jadwal, cek syarat, daftar sekali jalan. Poster, harga, SKP, dan siapa yang boleh ikut, semuanya jelas sebelum kamu daftar.
                </p>

                {{-- Kolom cari berbentuk tiket bertakik (referensi Beranda desktop: 72 px) --}}
                <form
                    method="get"
                    action="{{ url('/acara') }}"
                    role="search"
                    class="ticket-shape mt-6 flex h-16 w-full max-w-[560px] items-center gap-2 rounded-[24px] border-[1.5px] border-ink-900 bg-surface pl-5 pr-2.5 drop-shadow-[4px_4px_0_var(--color-ink-900)] sm:mt-7 sm:h-[72px] sm:pl-6"
                >
                    <label for="cari-beranda" class="sr-only">Cari acara</label>
                    <span class="pointer-events-none text-ink-500">
                        <x-icon name="search" :size="20" />
                    </span>
                    <input
                        id="cari-beranda"
                        name="q"
                        type="search"
                        placeholder="Cari event, organisasi, topik"
                        class="h-full min-w-0 flex-1 border-0 bg-transparent text-base text-ink-900 placeholder:text-ink-500 focus:outline-none"
                    >
                    <button
                        type="submit"
                        class="inline-flex h-11 shrink-0 items-center justify-center rounded-[10px] bg-cobalt-500 px-5 text-[15px] font-bold text-white transition-colors duration-150 hover:bg-cobalt-600 sm:h-12"
                    >Cari</button>
                </form>

                @if ($chips !== [])
                    <div class="mt-5 flex flex-wrap gap-2 sm:mt-6">
                        @foreach ($chips as $chip)
                            <x-chip :href="$chip['href']" :active="$chip['active']">{{ $chip['label'] }}</x-chip>
                        @endforeach
                    </div>
                @endif

                @php
                    $statLabels = [
                        'events' => 'acara bisa didaftar',
                        'organizations' => 'organisasi aktif',
                        'registrations' => 'pendaftaran tercatat',
                    ];
                @endphp

                {{-- Angka ringkas: angka menghitung naik saat masuk viewport, tanpa JS tetap terbaca. --}}
                {{-- Angka ringkas ala potongan tiket: hitung naik saat masuk viewport, tanpa JS tetap terbaca. --}}
                <dl class="mt-6 grid grid-cols-3 gap-2.5 sm:mt-7 sm:gap-3 lg:max-w-[560px]" data-reveal="200">
                    @foreach ($stats as $key => $value)
                        @php($highlighted = $loop->first)
                        <div class="relative {{ $highlighted ? 'z-10' : '' }}">
                            <span class="pointer-events-none absolute -top-1.5 left-2 h-3 w-3 rounded-full border-[1.5px] border-ink-300 bg-paper" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute -top-1.5 right-2 h-3 w-3 rounded-full border-[1.5px] border-ink-300 bg-paper" aria-hidden="true"></span>
                            <div class="rounded-[16px] border-[1.5px] border-ink-900 px-3 pb-2.5 pt-3 shadow-sticker-press {{ $highlighted ? 'bg-cobalt-500 text-white' : 'bg-surface text-ink-900' }}">
                                <dd class="font-display text-[19px] font-extrabold leading-none tracking-[-0.03em] tabular-nums sm:text-[26px] {{ $highlighted ? 'text-white' : 'text-ink-900' }}" data-count-to="{{ $value }}">
                                    {{ number_format($value, 0, ',', '.') }}
                                </dd>
                                <dt class="mt-1.5 text-[10px] font-semibold leading-snug sm:text-[11px] {{ $highlighted ? 'text-white/80' : 'text-ink-500' }}">
                                    {{ $statLabels[$key] }}
                                </dt>
                            </div>
                        </div>
                    @endforeach
                </dl>
            </div>

            {{--
                HTML section publik sudah dirender di controller lalu di-cache 60 detik
                (F-15). Aman memakai {!! !!} karena isinya keluaran view kami sendiri dan
                seluruh teks di dalamnya sudah di-escape oleh Blade.
            --}}
            {!! $heroHtml !!}
        </div>
    </section>

    @include('home.sections.marquee', ['organizations' => $organizationNames])

    {!! $upcomingHtml !!}

    {!! $categoriesHtml !!}

    {!! $latestHtml !!}

    <div class="mx-auto w-full max-w-[1200px] px-4 sm:px-6 lg:px-8" aria-hidden="true">
        <div class="perforation"></div>
    </div>

    {{-- "Cocok untuk kamu": hanya akun UMB dengan prodi dikenal, tidak di-cache --}}
    @if ($forYou->isNotEmpty())
        <section class="mx-auto w-full max-w-[1200px] px-4 py-8 sm:px-6 lg:px-8" aria-labelledby="judul-cocok">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <h2 id="judul-cocok" class="font-display text-2xl font-extrabold tracking-[-0.02em] sm:text-[30px]">Cocok untuk kamu</h2>
                    <p class="mt-1 text-sm text-ink-500 sm:text-[15px]">Sesuai program studi dan angkatanmu.</p>
                </div>
                <a href="{{ url('/acara?cocok=1') }}" class="inline-flex min-h-11 items-center text-[15px] font-semibold text-cobalt-600 underline decoration-cobalt-500/40 underline-offset-4 hover:text-cobalt-700">
                    Lihat semua
                </a>
            </div>

            <ul class="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($forYou as $event)
                    <li>
                        <x-event-card :event="$event" />
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {!! $skpHtml !!}

    @include('home.sections.how')

    @include('home.sections.organizer-cta')
@endsection
