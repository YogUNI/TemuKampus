@php
    /*
     * Tautan navigasi memakai nama route bila sudah ada, `url()` selama halaman
     * tujuannya belum dibangun (route map: docs/02-ARCHITECTURE.md §10).
     */
    $user = auth()->user();
    $isSuperadmin = $user?->role === \App\Enums\Role::Superadmin;
    $isAdmin = $isSuperadmin || $user?->role === \App\Enums\Role::Admin;
    $onCatalog = request()->is('acara', 'acara/*', 'e/*');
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
</head>
<body class="flex min-h-dvh flex-col bg-paper font-sans text-ink-900 antialiased pb-[calc(5rem+env(safe-area-inset-bottom))] md:pb-0">

<a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-control focus:bg-ink-900 focus:px-4 focus:py-3 focus:text-sm focus:font-medium focus:text-white">Lewati ke konten</a>

<header class="sticky top-0 z-40 border-b-[1.5px] border-ink-200 bg-white/95 backdrop-blur-sm">
    <div class="mx-auto flex h-[72px] w-full max-w-[1200px] items-center gap-4 px-4 sm:px-6 lg:px-8">

        {{-- Logo Brand TemuKampus (Arah Visual: Tiket miring dengan titik signal) --}}
        <a href="{{ url('/') }}" class="group flex min-h-11 items-center gap-2.5 py-1 pr-2" aria-label="TemuKampus — ke beranda">
            <svg width="32" height="32" viewBox="0 0 32 32" aria-hidden="true" class="-rotate-6 shrink-0 transition-transform group-hover:rotate-0">
                <rect x="2" y="7" width="28" height="18" rx="5" fill="#2447F5"></rect>
                <circle cx="2" cy="16" r="3" fill="#F4F6FB"></circle>
                <circle cx="30" cy="16" r="3" fill="#F4F6FB"></circle>
                <path d="M16 10.5c-2.2 0-4 1.7-4 3.9 0 3 4 6.6 4 6.6s4-3.6 4-6.6c0-2.2-1.8-3.9-4-3.9z" fill="#fff"></path>
                <circle cx="16" cy="14.5" r="1.6" fill="#FF7A2F"></circle>
            </svg>
            <div class="font-display text-xl font-extrabold tracking-[-0.03em] text-ink-900">Temu<span class="font-medium text-ink-700">Kampus</span></div>
        </a>

        {{-- Navigasi Desktop --}}
        <nav class="ml-6 hidden items-center gap-7 md:flex" aria-label="Navigasi utama">
            <a href="{{ url('/acara') }}" class="text-[15px] font-semibold transition-colors {{ $onCatalog ? 'text-cobalt-500' : 'text-ink-900 hover:text-cobalt-500' }}">Acara</a>
            @auth
                <a href="{{ url('/tiket') }}" class="text-[15px] font-semibold transition-colors {{ $onTickets ? 'text-cobalt-500' : 'text-ink-900 hover:text-cobalt-500' }}">Tiket saya</a>
            @endauth
            @if ($isAdmin)
                <a href="{{ url($isSuperadmin ? '/admin' : '/panitia') }}" class="text-[15px] font-semibold transition-colors {{ request()->is('panitia', 'panitia/*', 'admin', 'admin/*') ? 'text-cobalt-500' : 'text-ink-900 hover:text-cobalt-500' }}">Panel</a>
            @endif
        </nav>

        {{-- Baris Kanan: Form Cari & Masuk/Akun --}}
        <div class="ml-auto flex items-center gap-2 sm:gap-3">
            <form method="get" action="{{ url('/acara') }}" role="search" class="hidden sm:block">
                <label for="cari-header" class="sr-only">Cari acara</label>
                <div class="relative">
                    <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink-400">
                        <x-icon name="search" :size="18" />
                    </span>
                    <input
                        id="cari-header"
                        name="q"
                        type="search"
                        value="{{ request('q') }}"
                        placeholder="Cari acara atau topik"
                        class="h-11 w-44 rounded-control border-[1.5px] border-ink-200 bg-surface pl-10 pr-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-cobalt-500 focus:outline-none lg:w-60"
                    >
                </div>
            </form>

            @guest
                <a href="{{ url('/login') }}" class="inline-flex h-11 items-center justify-center rounded-control border-[1.5px] border-ink-900 bg-white px-4.5 text-sm font-semibold text-ink-900 hover:bg-ink-100 transition-colors">
                    Masuk
                </a>
                <a href="{{ url('/register') }}" class="inline-flex h-11 items-center justify-center rounded-control bg-cobalt-500 px-4.5 text-sm font-bold text-white shadow-sticker hover:bg-cobalt-600 transition-transform active:scale-95">
                    Daftar
                </a>
            @else
                <div class="relative" x-data="{ open: false }" x-on:keydown.escape.window="open = false" x-on:click.outside="open = false">
                    <button
                        type="button"
                        x-on:click="open = ! open"
                        x-bind:aria-expanded="open ? 'true' : 'false'"
                        aria-haspopup="menu"
                        class="flex h-11 items-center gap-2 rounded-control border-[1.5px] border-ink-200 bg-surface pl-1.5 pr-2.5 text-sm font-medium hover:border-ink-300"
                    >
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-ink-900 text-xs font-semibold uppercase text-white">
                            {{ mb_substr($user->name, 0, 2) }}
                        </span>
                        <span class="hidden max-w-[9rem] truncate sm:inline font-sans font-semibold">{{ $user->name }}</span>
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
            <a href="{{ url('/tentang') }}" class="inline-flex min-h-11 items-center px-1 hover:text-cobalt-600">Tentang</a>
            <a href="{{ url('/panduan-penyelenggara') }}" class="inline-flex min-h-11 items-center px-1 hover:text-cobalt-600">Panduan panitia</a>
            <a href="{{ url('/privasi') }}" class="inline-flex min-h-11 items-center px-1 hover:text-cobalt-600">Privasi</a>
            <a href="{{ url('/syarat') }}" class="inline-flex min-h-11 items-center px-1 hover:text-cobalt-600">Syarat penggunaan</a>
        </nav>
    </div>

    <div class="border-t border-ink-200/70 py-4">
        <p class="mx-auto w-full max-w-[1200px] px-4 text-xs text-ink-500 sm:px-6 lg:px-8">
            <span class="block">&copy; {{ date('Y') }} TemuKampus</span>
            <span class="mt-1 block">Proyek Pemrograman Web Enterprise, Universitas Mercu Buana</span>
        </p>
    </div>
</footer>

{{-- Navigasi Mobile Bawah (Arah Visual: Beranda, Cari, Tiket, Akun) --}}
<nav class="fixed inset-x-0 bottom-0 z-40 h-[72px] border-t-[1.5px] border-ink-200 bg-white pb-[env(safe-area-inset-bottom)] md:hidden shadow-[0_-4px_16px_rgba(18,22,43,0.06)]" aria-label="Navigasi cepat">
    <div class="mx-auto grid h-full max-w-md grid-cols-4">
        <a href="{{ url('/') }}" class="flex flex-col items-center justify-center gap-1 text-xs font-semibold {{ request()->is('/') ? 'text-cobalt-500' : 'text-ink-500 hover:text-ink-900' }}">
            <x-icon name="home" :size="20" />
            <span>Beranda</span>
        </a>
        <a href="{{ url('/acara') }}" class="flex flex-col items-center justify-center gap-1 text-xs font-semibold {{ $onCatalog ? 'text-cobalt-500' : 'text-ink-500 hover:text-ink-900' }}">
            <x-icon name="search" :size="20" />
            <span>Cari</span>
        </a>
        <a href="{{ url('/tiket') }}" class="flex flex-col items-center justify-center gap-1 text-xs font-semibold {{ $onTickets ? 'text-cobalt-500' : 'text-ink-500 hover:text-ink-900' }}">
            <x-icon name="ticket" :size="20" />
            <span>Tiket</span>
        </a>
        <a href="{{ url($user ? '/profil' : '/login') }}" class="flex flex-col items-center justify-center gap-1 text-xs font-semibold {{ request()->is('profil', 'profil/*', 'login', 'register') ? 'text-cobalt-500' : 'text-ink-500 hover:text-ink-900' }}">
            <x-icon name="user" :size="20" />
            <span>Akun</span>
        </a>
    </div>
</nav>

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
</body>
</html>
