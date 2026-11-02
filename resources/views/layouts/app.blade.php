@php
    /*
     * Tautan navigasi memakai nama route bila sudah ada, `url()` selama halaman
     * tujuannya belum dibangun (route map: docs/02-ARCHITECTURE.md §10).
     */
    $user = auth()->user();
    $isSuperadmin = $user?->role === \App\Enums\Role::Superadmin;
    $isAdmin = $isSuperadmin || $user?->role === \App\Enums\Role::Admin;
    $onCatalog = request()->is('acara', 'acara/*', 'e/*');
    $onOrganizations = request()->is('organisasi', 'organisasi/*', 'o/*');
    $onTickets = request()->is('tiket', 'tiket/*');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('full-title')@yield('full-title')@else @hasSection('title')@yield('title') — @endif TemuKampus @endif</title>
    @hasSection('robots')
        <meta name="robots" content="@yield('robots')">
    @endif
    <meta name="description" content="@yield('description', 'Temukan acara kampus Universitas Mercu Buana: seminar, workshop, lomba, dan rekrutmen kepanitiaan. Lihat jadwal, cek syarat, daftar sekali jalan.')">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="TemuKampus">
    <meta property="og:title" content="@yield('og-title', 'TemuKampus — Event kampus UMB')">
    <meta property="og:description" content="@yield('description', 'Temukan acara kampus Universitas Mercu Buana: seminar, workshop, lomba, dan rekrutmen kepanitiaan.')">
    <meta name="theme-color" content="{{ config('temukampus.brand_color') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')

    @if (request()->is('/'))
        {{--
            Splash hanya tampil sekali per sesi. Keputusan diambil sebelum paint
            supaya tidak ada kedipan konten (tanpa menunggu Alpine/JS bundle).
        --}}
    @endif
    <script>
        document.documentElement.classList.add('has-js');
        try {
            if (window.sessionStorage.getItem('tk_splash') === '1') {
                document.documentElement.classList.add('splash-done');
            }
        } catch (error) {
            /* sessionStorage diblokir: splash tampil, tidak fatal */
        }
    </script>
</head>
<body class="flex min-h-dvh flex-col bg-paper font-sans text-ink-900 antialiased {{ $user ? 'pb-[calc(3.5rem+env(safe-area-inset-bottom))] md:pb-0' : '' }}">

<a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-control focus:bg-ink-900 focus:px-4 focus:py-3 focus:text-sm focus:font-medium focus:text-white">Lewati ke konten</a>

@if (request()->is('/'))
    {{-- Splash "tiket tercetak": kartu tiket putih tercetak di atas kobalt, lalu
         layar terbelah. Murni CSS, sekali per sesi (lihat scripts di app.js). --}}
    <div class="splash" data-splash aria-hidden="true">
        <span class="splash__panel splash__panel--top"></span>
        <span class="splash__panel splash__panel--bottom"></span>

        <span class="splash__stage">
            <span class="splash__card">
                <span class="splash__head">
                    <x-brand-mark :size="34" rotate="rotate-0" class="splash__mark" />
                    <span class="splash__wordmark">Temu<span>Kampus</span></span>
                </span>

                <span class="splash__perf"></span>

                <span class="splash__stub">
                    <span class="splash__label">Kode tiket</span>
                    <span class="splash__code">TK-7F3KQ9</span>
                </span>

                <span class="splash__stamp">Siap</span>
            </span>
        </span>
    </div>
@endif

<header class="site-header sticky top-0 z-40 border-b-[1.5px] border-ink-200 bg-surface" data-site-header>
    <div class="mx-auto flex h-16 w-full max-w-[1200px] items-center justify-between gap-4 px-4 sm:h-[72px] sm:px-6 lg:px-8">

        <div class="flex min-w-0 items-center gap-6 lg:gap-10">
            <a href="{{ url('/') }}" class="flex items-center gap-2" aria-label="TemuKampus — ke beranda">
                <x-brand-mark :size="32" class="brand-mark" />
                <span class="brand-word font-display text-xl font-extrabold tracking-[-0.03em]">Temu<span class="font-medium">Kampus</span></span>
            </a>

            <nav class="hidden items-center gap-7 md:flex" aria-label="Navigasi utama">
                <x-nav-link href="{{ url('/acara') }}" :active="$onCatalog">Acara</x-nav-link>
                <x-nav-link href="{{ url('/organisasi') }}" :active="$onOrganizations">Organisasi</x-nav-link>
                <x-nav-link href="{{ url('/tiket') }}" :active="$onTickets">Tiket saya</x-nav-link>
                @if ($isAdmin)
                    <x-nav-link href="{{ url($isSuperadmin ? '/admin' : '/panitia') }}" :active="request()->is('panitia', 'panitia/*', 'admin', 'admin/*')">Panel</x-nav-link>
                @endif
            </nav>
        </div>

        <div class="flex shrink-0 items-center gap-2">
            @guest
                <x-button href="{{ url('/login') }}" variant="ghost" size="sm">Masuk</x-button>
                <x-button href="{{ url('/register') }}" size="sm">Daftar</x-button>
            @else
                <div class="relative" x-data="{ open: false }" x-on:keydown.escape.window="open = false" x-on:click.outside="open = false">
                    <button
                        type="button"
                        x-on:click="open = ! open"
                        x-bind:aria-expanded="open ? 'true' : 'false'"
                        aria-haspopup="menu"
                        class="flex h-11 items-center gap-2 rounded-full border-[1.5px] border-ink-200 bg-surface pl-1 pr-2.5 text-sm font-semibold hover:border-ink-400"
                    >
                        <span class="flex h-9 w-9 items-center justify-center rounded-full bg-ink-900 text-xs font-bold uppercase text-white">
                            {{ mb_substr($user->name, 0, 2) }}
                        </span>
                        <span class="hidden max-w-[9rem] truncate sm:inline">{{ $user->name }}</span>
                        <x-icon name="chevron-down" :size="16" class="text-ink-500" />
                    </button>

                    <div
                        x-show="open"
                        x-cloak
                        x-transition.origin.top.right
                        role="menu"
                        class="absolute right-0 z-50 mt-2 w-60 overflow-hidden rounded-control border-[1.5px] border-ink-200 bg-surface p-1 shadow-float"
                    >
                        <p class="truncate px-3 py-2 text-xs text-ink-500">{{ $user->email }}</p>

                        <a role="menuitem" href="{{ url('/tiket') }}" class="flex min-h-11 items-center gap-2 rounded-control px-3 text-sm hover:bg-ink-100">
                            <x-icon name="ticket" :size="18" class="text-ink-500" /> Tiket saya
                        </a>
                        <a role="menuitem" href="{{ url('/profil') }}" class="flex min-h-11 items-center gap-2 rounded-control px-3 text-sm hover:bg-ink-100">
                            <x-icon name="user" :size="18" class="text-ink-500" /> Profil
                        </a>
                        @unless ($isAdmin)
                            <a role="menuitem" href="{{ url('/ajukan-penyelenggara') }}" class="flex min-h-11 items-center gap-2 rounded-control px-3 text-sm hover:bg-ink-100">
                                <x-icon name="building" :size="18" class="text-ink-500" /> Ajukan jadi penyelenggara
                            </a>
                        @endunless
                        @if ($isAdmin)
                            <a role="menuitem" href="{{ url($isSuperadmin ? '/admin' : '/panitia') }}" class="flex min-h-11 items-center gap-2 rounded-control px-3 text-sm hover:bg-ink-100">
                                <x-icon name="gauge" :size="18" class="text-ink-500" /> {{ $isSuperadmin ? 'Dashboard admin' : 'Panel panitia' }}
                            </a>
                        @endif

                        <form method="post" action="{{ url('/logout') }}" class="mt-1 border-t border-ink-200 pt-1">
                            @csrf
                            <button type="submit" role="menuitem" class="flex min-h-11 w-full items-center gap-2 rounded-control px-3 text-sm text-danger-600 hover:bg-danger-100">
                                <x-icon name="log-out" :size="18" /> Keluar
                            </button>
                        </form>
                    </div>
                </div>
            @endguest
        </div>

        {{-- Garis progres gulir: hanya tampil saat kapsul aktif. --}}
        <span class="site-header__progress" aria-hidden="true"><span data-scroll-progress></span></span>
    </div>
</header>

@if ($user && ! $user->hasVerifiedEmail())
    <aside aria-label="Peringatan verifikasi email" class="border-b border-amber-300 bg-amber-100 px-4 py-2.5 text-xs sm:text-sm text-amber-900">
        <div class="mx-auto flex max-w-[1200px] flex-wrap items-center justify-between gap-x-4 gap-y-1 sm:px-2">
            <div class="flex items-center gap-2">
                <x-icon name="info" :size="16" class="shrink-0 text-amber-700" />
                <span>{{ __('auth.verify.banner') }}</span>
            </div>
            <a href="{{ route('verification.notice') }}" class="inline-flex min-h-11 items-center font-medium text-cobalt-700 underline decoration-cobalt-300 underline-offset-2 hover:text-cobalt-800">
                {{ __('auth.verify.banner_action') }} <x-icon name="arrow-right" :size="14" class="ml-1" />
            </a>
        </div>
    </aside>
@endif

@if (request('verified') == 1)
    <div role="status" class="border-b border-mint-500 bg-mint-100 px-4 py-2.5 text-xs sm:text-sm text-mint-700">
        <div class="mx-auto flex max-w-[1200px] items-center gap-2 sm:px-2">
            <x-icon name="check" :size="16" class="shrink-0" />
            <span>{{ __('auth.verify.success') }}</span>
        </div>
    </div>
@endif

<main id="konten" class="flex-1">
    @yield('content')
</main>

<footer class="mt-16 border-t border-ink-200 bg-surface">
    <div class="mx-auto flex w-full max-w-[1200px] flex-col gap-8 px-4 py-10 sm:px-6 lg:flex-row lg:justify-between lg:px-8">
        <div class="max-w-sm">
            <div class="flex items-center gap-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-[9px] bg-ink-900 text-white">
                    <x-icon name="ticket" :size="18" />
                </span>
                <span class="font-display text-base font-semibold tracking-tight">TemuKampus</span>
            </div>
            <p class="mt-3 text-sm leading-relaxed text-ink-600">
                Acara kampus Universitas Mercu Buana, tanpa cari-cari di grup WhatsApp.
                Lihat jadwal, cek syarat, daftar sekali jalan.
            </p>
        </div>

        <nav class="flex flex-wrap gap-x-8 gap-y-3 text-sm text-ink-600" aria-label="Tautan kaki halaman">
            <a href="{{ route('pages.about') }}" class="inline-flex min-h-11 items-center px-1 hover:text-cobalt-600">Tentang</a>
            <a href="{{ route('pages.organizer-guide') }}" class="inline-flex min-h-11 items-center px-1 hover:text-cobalt-600">Panduan panitia</a>
            <a href="{{ route('pages.help') }}" class="inline-flex min-h-11 items-center px-1 hover:text-cobalt-600">Bantuan</a>
            <a href="{{ route('pages.privacy') }}" class="inline-flex min-h-11 items-center px-1 hover:text-cobalt-600">Privasi</a>
            <a href="{{ route('pages.terms') }}" class="inline-flex min-h-11 items-center px-1 hover:text-cobalt-600">Syarat penggunaan</a>
        </nav>
    </div>

    <div class="border-t border-ink-200/70 py-4">
        <p class="mx-auto w-full max-w-[1200px] px-4 text-xs text-ink-500 sm:px-6 lg:px-8">
            <span class="block">&copy; {{ date('Y') }} TemuKampus</span>
            <span class="mt-1 block">Proyek Pemrograman Web Enterprise, Universitas Mercu Buana</span>
        </p>
    </div>
</footer>

@auth
    <nav class="fixed inset-x-0 bottom-0 z-30 border-t border-ink-200 bg-surface/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-sm md:hidden" aria-label="Navigasi cepat">
        <div class="mx-auto grid max-w-md grid-cols-4">
            <x-tab-link href="{{ url('/') }}" icon="home" :active="request()->is('/')">Beranda</x-tab-link>
            <x-tab-link href="{{ url('/acara') }}" icon="search" :active="$onCatalog">Cari</x-tab-link>
            <x-tab-link href="{{ url('/tiket') }}" icon="ticket" :active="$onTickets">Tiket</x-tab-link>
            <x-tab-link href="{{ url('/profil') }}" icon="user" :active="request()->is('profil', 'profil/*')">Akun</x-tab-link>
        </div>
    </nav>
@endauth

@php
    $flashes = collect([
        'success' => session('success'),
        'error' => session('error'),
        'info' => session('info'),
    ])->filter(fn ($message) => filled($message));
@endphp

@if ($flashes->isNotEmpty())
    <div class="pointer-events-none fixed inset-x-0 bottom-20 z-50 mx-auto flex w-full max-w-md flex-col gap-2 px-4 sm:inset-x-auto sm:bottom-6 sm:right-6 sm:px-0">
        @foreach ($flashes as $type => $message)
            <x-toast :type="$type">{{ $message }}</x-toast>
        @endforeach
    </div>
@endif

@stack('scripts')
@livewireScripts
</body>
</html>
