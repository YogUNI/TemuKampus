@php
    /*
     * Layout panel untuk panitia (admin) dan superadmin. Sidebar di desktop,
     * drawer di mobile (docs/04-DESIGN.md §5).
     */
    $user = auth()->user();
    $isSuperadmin = $user?->role === \App\Enums\Role::Superadmin;
    $pendingApplicationsCount = $isSuperadmin
        ? \App\Models\OrganizerApplication::query()->where('status', \App\Enums\ApplicationStatus::Pending)->count()
        : 0;

    $items = $isSuperadmin
        ? [
            ['label' => 'Ringkasan', 'href' => url('/admin'), 'icon' => 'gauge', 'active' => request()->is('admin')],
            ['label' => 'Pengajuan penyelenggara', 'href' => url('/admin/pengajuan'), 'icon' => 'inbox', 'active' => request()->is('admin/pengajuan*'), 'badge' => $pendingApplicationsCount ?: null],
            ['label' => 'Moderasi acara', 'href' => url('/admin/acara'), 'icon' => 'shield-check', 'active' => request()->is('admin/acara*')],
            ['label' => 'Pengguna', 'href' => url('/admin/pengguna'), 'icon' => 'users', 'active' => request()->is('admin/pengguna*')],
            ['label' => 'Organisasi', 'href' => url('/admin/organisasi'), 'icon' => 'building', 'active' => request()->is('admin/organisasi*')],
            ['label' => 'Master data', 'href' => url('/admin/master/fakultas'), 'icon' => 'database', 'active' => request()->is('admin/master*')],
            ['label' => 'Log moderasi', 'href' => url('/admin/log'), 'icon' => 'clipboard-check', 'active' => request()->is('admin/log*')],
        ]
        : [
            ['label' => 'Ringkasan', 'href' => url('/panitia'), 'icon' => 'gauge', 'active' => request()->is('panitia')],
            ['label' => 'Acara saya', 'href' => url('/panitia/acara'), 'icon' => 'calendar', 'active' => request()->is('panitia/acara') || (request()->is('panitia/acara/*') && ! request()->is('panitia/acara/buat'))],
            ['label' => 'Buat acara', 'href' => url('/panitia/acara/buat'), 'icon' => 'plus', 'active' => request()->is('panitia/acara/buat')],
            ['label' => 'Verifikasi pembayaran', 'href' => url('/panitia/verifikasi'), 'icon' => 'clipboard-check', 'active' => request()->is('panitia/verifikasi*')],
        ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') — @endif Panel TemuKampus</title>
    <meta name="robots" content="noindex">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-dvh bg-paper font-sans text-ink-900 antialiased">

<a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-control focus:bg-ink-900 focus:px-4 focus:py-3 focus:text-sm focus:font-medium focus:text-white">Lewati ke konten</a>

<div x-data="{ drawer: false }" x-on:keydown.escape.window="drawer = false">

    {{-- Topbar mobile --}}
    <div class="flex h-16 items-center gap-2 border-b border-ink-200 bg-surface px-4 lg:hidden">
        <button
            type="button"
            x-on:click="drawer = true"
            aria-controls="panel-drawer"
            aria-label="Buka menu panel"
            class="inline-flex h-11 w-11 items-center justify-center rounded-control text-ink-700 hover:bg-ink-100"
        >
            <x-icon name="menu" />
        </button>

        <a href="{{ url('/') }}" class="flex min-h-11 items-center gap-2" aria-label="TemuKampus — ke beranda">
            <span class="flex h-8 w-8 items-center justify-center rounded-[9px] bg-cobalt-500 text-white">
                <x-icon name="ticket" :size="18" />
            </span>
            <span class="font-display text-base font-semibold tracking-tight">TemuKampus</span>
        </a>

        <a href="{{ url('/') }}" class="ml-auto inline-flex min-h-11 items-center px-2 text-sm font-medium text-ink-600 hover:text-cobalt-600">Lihat situs</a>
    </div>

    <div class="mx-auto flex w-full max-w-[1440px]">

        {{-- Sidebar desktop --}}
        <aside class="hidden w-64 shrink-0 border-r border-ink-200 bg-surface lg:block">
            <div class="sticky top-0 flex h-dvh flex-col p-4">
                <a href="{{ url('/') }}" class="flex items-center gap-2 px-2 py-1" aria-label="TemuKampus — ke beranda">
                    <span class="flex h-9 w-9 items-center justify-center rounded-[10px] bg-cobalt-500 text-white shadow-sticker">
                        <x-icon name="ticket" :size="20" />
                    </span>
                    <span class="font-display text-lg font-semibold tracking-tight">TemuKampus</span>
                </a>

                <p class="mt-4 px-2 text-xs font-medium text-ink-500">
                    {{ $isSuperadmin ? 'Superadmin' : 'Panitia' }}
                </p>

                @if (! $isSuperadmin)
                    @include('layouts.partials.org-switcher', ['user' => $user, 'idPrefix' => 'desktop'])
                @endif

                <div class="mt-2">
                    @include('layouts.partials.panel-nav', ['items' => $items])
                </div>

                <div class="mt-auto border-t border-ink-200 pt-3">
                    <p class="truncate px-2 text-sm font-medium">{{ $user?->name }}</p>
                    <p class="truncate px-2 text-xs text-ink-500">{{ $user?->email }}</p>

                    <form method="post" action="{{ url('/logout') }}" class="mt-2">
                        @csrf
                        <button type="submit" class="flex min-h-11 w-full items-center gap-2 rounded-control px-2 text-sm text-ink-700 hover:bg-ink-100">
                            <x-icon name="log-out" :size="18" class="text-ink-500" /> Keluar
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Drawer mobile --}}
        <div id="panel-drawer" x-show="drawer" x-cloak class="fixed inset-0 z-50 lg:hidden">
            <div class="absolute inset-0 bg-ink-900/40" x-on:click="drawer = false" aria-hidden="true"></div>

            <aside
                class="absolute inset-y-0 left-0 flex w-72 max-w-[85%] flex-col bg-surface p-4 shadow-float"
                role="dialog"
                aria-modal="true"
                aria-label="Menu panel"
            >
                <div class="flex items-center justify-between">
                    <a href="{{ url('/') }}" class="flex items-center gap-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-[9px] bg-cobalt-500 text-white">
                            <x-icon name="ticket" :size="18" />
                        </span>
                        <span class="font-display text-base font-semibold tracking-tight">TemuKampus</span>
                    </a>

                    <button
                        type="button"
                        x-on:click="drawer = false"
                        aria-label="Tutup menu"
                        class="inline-flex h-11 w-11 items-center justify-center rounded-control text-ink-700 hover:bg-ink-100"
                    >
                        <x-icon name="x" />
                    </button>
                </div>

                @if (! $isSuperadmin)
                    @include('layouts.partials.org-switcher', ['user' => $user, 'idPrefix' => 'mobile'])
                @endif

                <div class="mt-4">
                    @include('layouts.partials.panel-nav', ['items' => $items])
                </div>

                <form method="post" action="{{ url('/logout') }}" class="mt-auto border-t border-ink-200 pt-3">
                    @csrf
                    <button type="submit" class="flex min-h-11 w-full items-center gap-2 rounded-control px-2 text-sm text-ink-700 hover:bg-ink-100">
                        <x-icon name="log-out" :size="18" class="text-ink-500" /> Keluar
                    </button>
                </form>
            </aside>
        </div>

        {{-- Konten --}}
        <div class="min-w-0 flex-1">
            <header class="hidden items-center gap-4 border-b border-ink-200 bg-surface px-8 py-3 lg:flex">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-ink-500">@yield('context', $isSuperadmin ? 'Superadmin' : ($user?->activeOrganization()?->name ?? 'Panitia'))</p>
                    <h1 class="truncate font-display text-lg font-semibold">@yield('title', 'Panel')</h1>
                </div>

                <div class="ml-auto flex items-center gap-2">
                    <span class="flex h-9 w-9 items-center justify-center rounded-full bg-ink-900 text-xs font-semibold uppercase text-white">
                        {{ mb_substr((string) $user?->name, 0, 2) }}
                    </span>
                </div>
            </header>

            @if ($user && ! $user->hasVerifiedEmail())
                <aside aria-label="Peringatan verifikasi email" class="border-b border-amber-300 bg-amber-100 px-4 py-2.5 text-xs sm:text-sm text-amber-900 sm:px-6 lg:px-8">
                    <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1">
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
                <div role="status" class="border-b border-mint-500 bg-mint-100 px-4 py-2.5 text-xs sm:text-sm text-mint-700 sm:px-6 lg:px-8">
                    <div class="flex items-center gap-2">
                        <x-icon name="check" :size="16" class="shrink-0" />
                        <span>{{ __('auth.verify.success') }}</span>
                    </div>
                </div>
            @endif

            <main id="konten" class="px-4 py-6 sm:px-6 lg:px-8">
                @yield('content')
            </main>
        </div>
    </div>
</div>

@php
    $flashes = collect([
        'success' => session('success') ?? session('status'),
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
