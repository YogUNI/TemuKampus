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
<body class="min-h-dvh bg-surface font-sans text-ink-900 antialiased">

<a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-control focus:bg-ink-900 focus:px-4 focus:py-3 focus:text-sm focus:font-medium focus:text-white">Lewati ke konten</a>

<div class="lg:grid lg:min-h-dvh lg:grid-cols-[560px_minmax(0,1fr)]">

    {{-- Panel merek: kolom Cobalt 560 px berisi janji produk + tiket contoh (desktop). --}}
    <aside class="relative hidden overflow-hidden bg-cobalt-500 px-12 py-10 text-white lg:flex lg:flex-col">
        <a href="{{ url('/') }}" class="flex items-center gap-2" aria-label="TemuKampus — ke beranda">
            <x-brand-mark :size="32" variant="invert" />
            <span class="font-display text-xl font-extrabold tracking-[-0.03em]">Temu<span class="font-medium">Kampus</span></span>
        </a>

        <h2 class="mt-[7.5rem] font-display text-[52px] font-extrabold leading-none tracking-[-0.03em]">
            {{ __('auth.panel.headline') }}
        </h2>

        <p class="mt-4 max-w-[380px] text-lg leading-relaxed text-cobalt-100">
            {{ __('auth.panel.body') }}
        </p>

        {{-- Tiket contoh: hiasan, jadi tidak dibacakan pembaca layar. --}}
        <div class="pointer-events-none absolute bottom-14 left-12 h-[130px] w-[380px] -rotate-3 rounded-[24px] bg-surface px-7 py-[22px] text-ink-900 shadow-[8px_8px_0_0_var(--color-signal-500)]" aria-hidden="true">
            <p class="text-[13px] text-ink-500">{{ __('auth.panel.ticket_label') }}</p>
            <p class="font-display text-[34px] font-extrabold leading-tight tracking-[-0.02em]">TK-7F3KQ9</p>
            <span class="absolute -left-3 top-[59px] h-6 w-6 rounded-full bg-cobalt-500"></span>
            <span class="absolute -right-3 top-[59px] h-6 w-6 rounded-full bg-cobalt-500"></span>
        </div>
    </aside>

    {{-- Kolom formulir --}}
    <main id="konten" class="flex min-h-dvh items-center justify-center px-5 py-10 sm:px-8">
        <div class="w-full @yield('form_width', 'max-w-[420px]')">

            <a href="{{ url('/') }}" class="mb-8 flex min-h-11 items-center gap-2 lg:hidden" aria-label="TemuKampus — ke beranda">
                <x-brand-mark :size="28" />
                <span class="font-display text-lg font-extrabold tracking-[-0.03em]">Temu<span class="font-medium">Kampus</span></span>
            </a>

            @hasSection('title')
                <h1 class="font-display text-[34px] font-extrabold leading-none tracking-[-0.03em]">@yield('title')</h1>
            @endif

            @hasSection('subtitle')
                <p class="mt-2 text-[15px] leading-relaxed text-ink-500">@yield('subtitle')</p>
            @endif

            <div class="mt-6">
                @yield('content')
            </div>
        </div>
    </main>
</div>

@stack('scripts')
</body>
</html>
