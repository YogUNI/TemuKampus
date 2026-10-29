<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') — @endif TemuKampus</title>
    <meta name="theme-color" content="{{ config('temukampus.brand_color') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-dvh bg-paper font-sans text-ink-900 antialiased">

<a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-control focus:bg-ink-900 focus:px-4 focus:py-3 focus:text-sm focus:font-medium focus:text-white">Lewati ke konten</a>

<main id="konten" class="mx-auto grid min-h-dvh w-full max-w-[1100px] items-center gap-8 px-4 py-10 sm:px-6 lg:grid-cols-[minmax(0,1fr)_minmax(0,26rem)] lg:gap-16 lg:px-8">

    {{-- Panel merek (desktop) --}}
    <section class="hidden lg:block" aria-hidden="true">
        <div class="relative overflow-hidden rounded-ticket bg-ink-900 p-10 text-white shadow-sticker-signal">
            <div class="flex items-center gap-2">
                <span class="flex h-9 w-9 items-center justify-center rounded-[10px] bg-cobalt-500 text-white">
                    <x-icon name="ticket" :size="20" />
                </span>
                <span class="font-display text-lg font-semibold tracking-tight">TemuKampus</span>
            </div>

            <h2 class="mt-8 font-display text-3xl leading-tight">
                Satu tempat untuk<br>semua acara kampus.
            </h2>

            <ul class="mt-8 space-y-3 text-sm text-ink-100">
                <li class="flex items-start gap-2">
                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-signal-500 text-ink-900" aria-hidden="true"><x-icon name="check" :size="12" /></span>
                    Jadwal dan syarat peserta jelas, tanpa tanya-tanya di grup.
                </li>
                <li class="flex items-start gap-2">
                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-signal-500 text-ink-900" aria-hidden="true"><x-icon name="check" :size="12" /></span>
                    Daftar sekali, tiket langsung di tangan.
                </li>
                <li class="flex items-start gap-2">
                    <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-signal-500 text-ink-900" aria-hidden="true"><x-icon name="check" :size="12" /></span>
                    Pembayaran diperiksa panitia, statusnya transparan.
                </li>
            </ul>

            {{-- Motif takik tiket --}}
            <div class="pointer-events-none absolute -right-6 top-1/2 h-24 w-24 -translate-y-1/2 rounded-full bg-paper" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -left-3 bottom-10 h-6 w-6 rounded-full bg-paper" aria-hidden="true"></div>
        </div>
    </section>

    {{-- Formulir --}}
    <section class="w-full">
        <a href="{{ url('/') }}" class="mb-6 flex min-h-11 items-center gap-2 lg:hidden" aria-label="TemuKampus — ke beranda">
            <span class="flex h-9 w-9 items-center justify-center rounded-[10px] bg-cobalt-500 text-white shadow-sticker">
                <x-icon name="ticket" :size="20" />
            </span>
            <span class="font-display text-lg font-semibold tracking-tight">TemuKampus</span>
        </a>

        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-float sm:p-8">
            @hasSection('title')
                <h1 class="font-display text-2xl font-semibold tracking-tight">@yield('title')</h1>
            @endif

            @hasSection('subtitle')
                <p class="mt-2 text-sm leading-relaxed text-ink-600">@yield('subtitle')</p>
            @endif

            <div class="mt-6">
                @yield('content')
            </div>
        </div>

        <p class="mt-6 text-center text-sm">
            <a href="{{ url('/') }}" class="inline-flex min-h-11 items-center gap-1.5 text-ink-600 hover:text-cobalt-600">
                <x-icon name="arrow-left" :size="16" /> Kembali ke beranda
            </a>
        </p>
    </section>
</main>

@stack('scripts')
</body>
</html>
