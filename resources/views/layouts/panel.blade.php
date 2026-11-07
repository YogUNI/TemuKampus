@php
    /*
     * Layout panel untuk panitia (admin) dan superadmin. Sidebar gelap di
     * desktop, drawer di mobile (docs/04-DESIGN.md §5).
     */
    $user = auth()->user();
    $isSuperadmin = $user?->role === \App\Enums\Role::Superadmin;
    $pendingApplicationsCount = $isSuperadmin
        ? \App\Models\OrganizerApplication::query()->where('status', \App\Enums\ApplicationStatus::Pending)->count()
        : 0;

    // Satu query daftar organisasi aktif dipakai untuk switcher DAN org aktif
    // (sebelumnya activeOrganization() menembak query kedua), sementara status
    // owner dibaca dari pivot yang sudah ikut termuat — bukan policy (query lagi).
    $userOrganizations = $isSuperadmin
        ? collect()
        : ($user?->organizations()->where('organizations.status', \App\Enums\OrganizationStatus::Active)->orderBy('organizations.name')->get() ?? collect());

    $activeOrg = null;
    if ($userOrganizations->isNotEmpty()) {
        $activeId = (int) session('active_organization_id');
        $activeOrg = $activeId > 0 ? $userOrganizations->firstWhere('id', $activeId) : null;
        $activeOrg ??= $userOrganizations->first();
    }
    $isOwnerOfActiveOrg = $activeOrg instanceof \App\Models\Organization
        && strtolower((string) ($activeOrg->pivot->role ?? '')) === \App\Enums\OrganizationRole::Owner->value;

    // Badge + tujuan "Verifikasi" dikirim controller yang sudah punya datanya,
    // supaya layout tidak menambah query di setiap halaman panel.
    $pendingVerifications = $panelPendingVerifications ?? ($activeOrg instanceof \App\Models\Organization
        ? \App\Models\Registration::query()->whereIn('event_id', $activeOrg->events()->select('id'))->awaitingVerification()->count()
        : 0);
    $verificationHref = $panelVerificationHref ?? (Route::has('organizer.verification.hub') ? route('organizer.verification.hub') : url('/panitia/verifikasi'));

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
            ['label' => 'Dashboard', 'href' => url('/panitia'), 'icon' => 'gauge', 'active' => request()->is('panitia')],
            ['label' => 'Acara saya', 'href' => url('/panitia/acara'), 'icon' => 'calendar', 'active' => request()->is('panitia/acara') || (request()->is('panitia/acara/*') && ! request()->is('panitia/acara/buat') && ! request()->is('panitia/acara/*/verifikasi*'))],
            ['label' => 'Buat event', 'href' => url('/panitia/acara/buat'), 'icon' => 'plus', 'active' => request()->is('panitia/acara/buat')],
            ['label' => 'Verifikasi', 'href' => $verificationHref, 'icon' => 'clipboard-check', 'active' => request()->is('panitia/verifikasi*') || request()->is('panitia/acara/*/verifikasi*'), 'badge' => $pendingVerifications ?: null],
        ];

        // Menu pengaturan organisasi hanya untuk pengurus yang boleh mengubah profil org.
        if ($activeOrg instanceof \App\Models\Organization && $isOwnerOfActiveOrg) {
            $items[] = ['label' => 'Organisasi', 'href' => route('organizer.organization.edit', $activeOrg), 'icon' => 'building', 'active' => request()->is('panitia/organisasi*')];
        }

    $navClass = 'group flex min-h-11 items-center gap-3 rounded-[11px] px-3 text-[14px] font-semibold transition-colors duration-150';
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

<a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:left-4 focus:top-4 focus:z-50 focus:rounded-[12px] focus:bg-ink-900 focus:px-4 focus:py-3 focus:text-sm focus:font-medium focus:text-white">Lewati ke konten</a>

<div
    x-data="{
        drawer: false,
        sidebarOpen: localStorage.getItem('panel_sidebar_open') !== 'false',
        toggleSidebar() {
            this.sidebarOpen = !this.sidebarOpen;
            localStorage.setItem('panel_sidebar_open', this.sidebarOpen);
        }
    }"
    x-on:keydown.escape.window="drawer = false"
>

    {{-- Topbar mobile --}}
    <div class="sticky top-0 z-30 flex h-16 items-center gap-2 border-b-[1.5px] border-cobalt-700 bg-cobalt-600 px-4 lg:hidden">
        <button
            type="button"
            x-on:click="drawer = true"
            aria-controls="panel-drawer"
            aria-label="Buka menu panel"
            class="inline-flex h-11 w-11 items-center justify-center rounded-[10px] text-white/80 hover:bg-white/10 hover:text-white"
        >
            <x-icon name="menu" />
        </button>

        <a href="{{ url('/') }}" class="flex min-h-11 items-center gap-2" aria-label="TemuKampus — ke beranda">
            <x-brand-mark :size="26" variant="invert" />
            <span class="font-display text-base font-extrabold tracking-[-0.03em] text-white">Temu<span class="font-medium text-white/80">Kampus</span></span>
        </a>

        <a href="{{ url('/') }}" class="ml-auto inline-flex min-h-11 items-center px-2 text-sm font-medium text-white/80 hover:text-white">Lihat situs</a>
    </div>

    <div class="flex w-full min-h-dvh">

        {{-- Sidebar desktop --}}
        <aside
            class="hidden shrink-0 sticky top-0 h-dvh overflow-hidden transition-[width] duration-300 ease-[cubic-bezier(0.4,0,0.2,1)] lg:block"
            :class="sidebarOpen ? 'w-[248px]' : 'w-0'"
            aria-label="Sidebar navigasi"
        >
            <div
                class="w-[248px] h-full flex flex-col bg-cobalt-600 px-3 py-3 text-white transition-transform duration-300 ease-[cubic-bezier(0.4,0,0.2,1)]"
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            >
                <div class="shrink-0">
                    <a href="{{ url('/') }}" class="flex items-center gap-2 px-2 py-0.5" aria-label="TemuKampus — ke beranda">
                        <x-brand-mark :size="28" variant="invert" />
                        <span class="font-display text-[18px] font-extrabold tracking-[-0.03em] text-white">Temu<span class="font-medium text-white/80">Kampus</span></span>
                    </a>

                    {{-- Identitas organisasi aktif + pemilih --}}
                    @if ($isSuperadmin)
                        <div class="mt-3 rounded-[10px] border border-white/20 bg-white/10 px-2.5 py-2">
                            <p class="text-[10px] font-semibold uppercase tracking-[0.08em] text-white/70">Mode</p>
                            <p class="mt-0.5 text-sm font-bold text-white">Superadmin</p>
                        </div>
                    @elseif ($activeOrg)
                        <div class="mt-3 rounded-[10px] border border-white/20 bg-white/10 px-2.5 py-2">
                            <div class="flex items-center gap-2">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] border border-white/30 bg-white font-display text-[11px] font-extrabold text-cobalt-600 shadow-xs" aria-hidden="true">
                                    {{ $activeOrg->initials() }}
                                </span>
                                <div class="min-w-0">
                                    <p class="truncate text-[12px] font-bold leading-tight text-white">{{ $activeOrg->name }}</p>
                                    <p class="truncate text-[10px] text-white/70">{{ $activeOrg->type->label() }}</p>
                                </div>
                            </div>

                            @if ($userOrganizations->count() > 1)
                                <form method="POST" action="{{ route('organizer.switch') }}" class="mt-2">
                                    @csrf
                                    <label for="org-switcher-desktop" class="sr-only">Ganti organisasi aktif</label>
                                    <div class="relative">
                                        <select
                                            id="org-switcher-desktop"
                                            name="organization_id"
                                            onchange="this.form.submit()"
                                            class="block min-h-8 w-full appearance-none rounded-[7px] border border-white/20 bg-cobalt-700/90 py-1 pl-2 pr-6 text-[11px] font-semibold text-white focus:border-white/50 focus:outline-none"
                                        >
                                            @foreach ($userOrganizations as $org)
                                                <option value="{{ $org->id }}" @selected($org->id === $activeOrg->id) class="bg-cobalt-700 text-white">
                                                    {{ $org->name }} ({{ ($org->pivot->role === 'owner' || $org->pivot->role === \App\Enums\OrganizationRole::Owner) ? 'Owner' : 'Staff' }})
                                                </option>
                                            @endforeach
                                        </select>
                                        <span class="pointer-events-none absolute right-2 top-1/2 -translate-y-1/2 text-white/70">
                                            <x-icon name="chevron-down" :size="12" />
                                        </span>
                                    </div>
                                </form>
                            @endif
                        </div>
                    @endif
                </div>

                <nav aria-label="Navigasi panel" class="mt-3 flex-1 flex flex-col gap-0.5 overflow-y-auto pr-0.5">
                    @foreach ($items as $item)
                        <a
                            href="{{ $item['href'] }}"
                            @if ($item['active']) aria-current="page" @endif
                            class="{{ $navClass }} {{ $item['active'] ? 'bg-white text-cobalt-700 shadow-[0_2px_0_0_rgba(0,0,0,0.25)] font-bold' : 'text-white hover:bg-white/15' }}"
                        >
                            <x-icon :name="$item['icon']" :size="16" class="{{ $item['active'] ? 'text-cobalt-700' : 'text-white' }}" />
                            <span class="{{ $item['active'] ? 'text-cobalt-700 font-bold' : 'text-white font-semibold' }}">{{ $item['label'] }}</span>

                            @if (! empty($item['badge']))
                                <span class="ml-auto inline-flex min-w-5 items-center justify-center rounded-full bg-signal-500 px-1.5 py-0.5 text-[10px] font-bold tabular text-ink-900 shadow-xs">
                                    {{ $item['badge'] }}
                                </span>
                            @endif
                        </a>
                    @endforeach
                </nav>

                <div class="shrink-0 space-y-1.5 border-t border-white/20 pt-2 mt-auto">
                    <a href="{{ url('/') }}" class="flex min-h-9 items-center gap-2 rounded-[9px] px-2 text-[12px] font-semibold text-white hover:bg-white/15 transition-colors">
                        <x-icon name="external-link" :size="14" class="text-white" />
                        <span>Lihat situs</span>
                    </a>

                    {{-- Profil Panitia dengan Shape Putih & Font/Icon Biru --}}
                    <div class="flex items-center gap-2 rounded-[12px] bg-white p-2 shadow-[0_2px_0_0_rgba(0,0,0,0.15)]">
                        @if ($user?->avatar_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($user->avatar_path) }}" alt="" class="h-8 w-8 shrink-0 rounded-full border-[1.5px] border-cobalt-500 object-cover">
                        @else
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-cobalt-500 font-display text-[11px] font-extrabold uppercase text-white shadow-xs" aria-hidden="true">
                                {{ mb_substr((string) $user?->name, 0, 2) }}
                            </span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-display text-[12px] font-extrabold leading-tight text-ink-900" title="{{ $user?->name }}">{{ $user?->name }}</p>
                            <p class="truncate text-[10px] font-semibold text-cobalt-600" title="{{ $user?->email }}">{{ $user?->email }}</p>
                        </div>
                    </div>

                    <form method="post" action="{{ url('/logout') }}">
                        @csrf
                        <button type="submit" class="flex min-h-9 w-full items-center gap-2 rounded-[9px] px-2 text-[12px] font-semibold text-white hover:bg-white/15 transition-colors">
                            <x-icon name="log-out" :size="14" class="text-white" />
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        {{-- Drawer mobile --}}
        <div x-show="drawer" x-cloak class="fixed inset-0 z-50 lg:hidden">
            <div class="absolute inset-0 bg-ink-900/60" x-on:click="drawer = false" aria-hidden="true"></div>

            <aside
                class="absolute inset-y-0 left-0 flex w-[268px] max-w-[85%] flex-col bg-cobalt-600 px-3 py-4 text-white"
                role="dialog"
                aria-modal="true"
                aria-label="Menu panel"
            >
                <div class="flex items-center justify-between px-1">
                    <a href="{{ url('/') }}" class="flex items-center gap-2">
                        <x-brand-mark :size="26" variant="invert" />
                        <span class="font-display text-base font-extrabold tracking-[-0.03em] text-white">Temu<span class="font-medium text-white/80">Kampus</span></span>
                    </a>

                    <button
                        type="button"
                        x-on:click="drawer = false"
                        aria-label="Tutup menu"
                        class="inline-flex h-11 w-11 items-center justify-center rounded-[10px] text-white/80 hover:bg-white/10 hover:text-white"
                    >
                        <x-icon name="x" />
                    </button>
                </div>

                @if ($activeOrg)
                    <div class="mt-4 rounded-[12px] border border-white/20 bg-white/10 px-3 py-2.5">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] border border-white/30 bg-white font-display text-[11px] font-extrabold text-cobalt-600 shadow-xs" aria-hidden="true">
                                {{ $activeOrg->initials() }}
                            </span>
                            <div class="min-w-0">
                                <p class="truncate text-[13px] font-bold text-white">{{ $activeOrg->name }}</p>
                                <p class="truncate text-[11px] text-white/70">{{ $activeOrg->type->label() }}</p>
                            </div>
                        </div>

                        @if ($userOrganizations->count() > 1)
                            <form method="POST" action="{{ route('organizer.switch') }}" class="mt-2.5">
                                @csrf
                                <label for="org-switcher-mobile" class="sr-only">Ganti organisasi aktif</label>
                                <select
                                    id="org-switcher-mobile"
                                    name="organization_id"
                                    onchange="this.form.submit()"
                                    class="block min-h-9 w-full rounded-[8px] border border-white/20 bg-cobalt-700/90 px-2 text-[12px] font-semibold text-white focus:border-white/50 focus:outline-none"
                                >
                                    @foreach ($userOrganizations as $org)
                                        <option value="{{ $org->id }}" @selected($org->id === $activeOrg->id) class="bg-cobalt-700 text-white">
                                            {{ $org->name }} ({{ ($org->pivot->role === 'owner' || $org->pivot->role === \App\Enums\OrganizationRole::Owner) ? 'Owner' : 'Staff' }})
                                        </option>
                                    @endforeach
                                </select>
                            </form>
                        @endif
                    </div>
                @endif

                <nav aria-label="Navigasi panel" class="mt-4 flex flex-col gap-0.5">
                    @foreach ($items as $item)
                        <a
                            href="{{ $item['href'] }}"
                            @if ($item['active']) aria-current="page" @endif
                            class="{{ $navClass }} {{ $item['active'] ? 'bg-white text-cobalt-700 shadow-[0_2px_0_0_rgba(0,0,0,0.25)] font-bold' : 'text-white hover:bg-white/15' }}"
                        >
                            <x-icon :name="$item['icon']" :size="17" class="{{ $item['active'] ? 'text-cobalt-700' : 'text-white' }}" />
                            <span class="{{ $item['active'] ? 'text-cobalt-700 font-bold' : 'text-white font-semibold' }}">{{ $item['label'] }}</span>
                            @if (! empty($item['badge']))
                                <span class="ml-auto inline-flex min-w-6 items-center justify-center rounded-full bg-signal-500 px-1.5 py-0.5 text-[11px] font-bold tabular text-ink-900 shadow-xs">{{ $item['badge'] }}</span>
                            @endif
                        </a>
                    @endforeach
                </nav>

                <div class="mt-auto space-y-2 border-t border-white/20 pt-3">
                    <a href="{{ url('/') }}" class="flex min-h-10 items-center gap-2.5 rounded-[10px] px-2.5 text-[13px] font-semibold text-white hover:bg-white/15 transition-colors">
                        <x-icon name="external-link" :size="15" class="text-white" />
                        <span>Lihat situs</span>
                    </a>

                    {{-- Profil Panitia dengan Shape Putih & Font/Icon Biru (Mobile) --}}
                    <div class="flex items-center gap-2.5 rounded-[12px] bg-white p-2.5 shadow-[0_2px_0_0_rgba(0,0,0,0.15)]">
                        @if ($user?->avatar_path)
                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($user->avatar_path) }}" alt="" class="h-9 w-9 shrink-0 rounded-full border-[1.5px] border-cobalt-500 object-cover">
                        @else
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-cobalt-500 font-display text-[12px] font-extrabold uppercase text-white shadow-xs" aria-hidden="true">
                                {{ mb_substr((string) $user?->name, 0, 2) }}
                            </span>
                        @endif
                        <div class="min-w-0 flex-1">
                            <p class="truncate font-display text-[13px] font-extrabold leading-tight text-ink-900" title="{{ $user?->name }}">{{ $user?->name }}</p>
                            <p class="truncate text-[11px] font-semibold text-cobalt-600" title="{{ $user?->email }}">{{ $user?->email }}</p>
                        </div>
                    </div>

                    <form method="post" action="{{ url('/logout') }}">
                        @csrf
                        <button type="submit" class="flex min-h-11 w-full items-center gap-2.5 rounded-[10px] px-2.5 text-sm font-semibold text-white hover:bg-white/15 transition-colors">
                            <x-icon name="log-out" :size="16" class="text-white" /> Keluar
                        </button>
                    </form>
                </div>
            </aside>
        </div>

        {{-- Konten --}}
        <div class="min-w-0 flex-1">
            <header class="hidden items-center gap-4 border-b border-ink-200 bg-surface px-8 py-3.5 lg:flex">
                <button
                    type="button"
                    x-on:click="toggleSidebar()"
                    class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] border-[1.5px] border-ink-900 text-white transition-all duration-150 active:scale-95 shadow-sticker active:shadow-none focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500"
                    :class="sidebarOpen ? 'bg-ink-900 hover:bg-black' : 'bg-cobalt-500 hover:bg-cobalt-600'"
                    :aria-label="sidebarOpen ? 'Tutup sidebar' : 'Buka sidebar'"
                    :title="sidebarOpen ? 'Tutup sidebar' : 'Buka sidebar'"
                >
                    <span x-show="sidebarOpen" class="inline-flex items-center justify-center">
                        <x-icon name="arrow-left" :size="16" />
                    </span>
                    <span x-show="!sidebarOpen" x-cloak class="inline-flex items-center justify-center">
                        <x-icon name="arrow-right" :size="16" />
                    </span>
                </button>

                {{-- Logo TemuKampus saat sidebar ditutup --}}
                <div x-show="!sidebarOpen" x-cloak x-transition.opacity.duration.200ms class="flex items-center gap-4">
                    <a href="{{ url('/') }}" class="flex items-center gap-2" aria-label="TemuKampus — ke beranda">
                        <x-brand-mark :size="26" />
                        <span class="font-display text-base font-extrabold tracking-[-0.03em] text-ink-900">Temu<span class="font-medium text-ink-600">Kampus</span></span>
                    </a>
                    <div class="h-5 w-[1.5px] bg-ink-200" aria-hidden="true"></div>
                </div>

                <div class="min-w-0">
                    <p class="text-xs font-medium text-ink-500">@yield('context', $isSuperadmin ? 'Superadmin' : ($activeOrg?->name ?? 'Panitia'))</p>
                    <h1 class="truncate font-display text-lg font-extrabold tracking-[-0.02em]">@yield('title', 'Panel')</h1>
                </div>

                <div class="ml-auto flex items-center gap-2">
                    @if ($user && ! $user->hasVerifiedEmail())
                        <a href="{{ route('verification.notice') }}" class="inline-flex h-9 items-center gap-1.5 rounded-full border-[1.5px] border-signal-500 bg-signal-50 px-3 text-[12px] font-bold text-ink-900">
                            <x-icon name="shield-alert" :size="13" />
                            Verifikasi email
                        </a>
                    @endif

                    @if ($user?->avatar_path)
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($user->avatar_path) }}" alt="" class="h-9 w-9 rounded-full border-[1.5px] border-ink-900 object-cover">
                    @else
                        <span class="flex h-9 w-9 items-center justify-center rounded-full border-[1.5px] border-ink-900 bg-cobalt-500 text-xs font-bold uppercase text-white">
                            {{ mb_substr((string) $user?->name, 0, 2) }}
                        </span>
                    @endif
                </div>
            </header>

            @if ($user && ! $user->hasVerifiedEmail())
                <aside aria-label="Peringatan verifikasi email" class="border-b border-amber-300 bg-amber-100 px-4 py-2.5 text-xs text-amber-900 sm:text-sm sm:px-6 lg:px-8">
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
                <div role="status" class="border-b border-mint-500 bg-mint-100 px-4 py-2.5 text-xs text-mint-700 sm:text-sm sm:px-6 lg:px-8">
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