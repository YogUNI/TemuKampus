@extends('layouts.panel')

@section('title', 'Acara Saya — '.$organization->name)
@section('context', $organization->name)

@section('content')
    @php
        $statusTabs = [
            'semua' => ['label' => 'Semua', 'count' => $counts['total']],
            'published' => ['label' => 'Terbit', 'count' => $counts['published']],
            'draft' => ['label' => 'Draf', 'count' => $counts['draft']],
            'cancelled' => ['label' => 'Dibatalkan', 'count' => $counts['cancelled']],
        ];

        if ($counts['hidden'] > 0) {
            $statusTabs['hidden'] = ['label' => 'Disembunyikan', 'count' => $counts['hidden']];
        }

        $hasFilter = $status !== 'semua' || $search !== '' || $format !== 'semua';
    @endphp

    <div class="mx-auto w-full max-w-[1200px] space-y-6">

        {{-- Kepala halaman --}}
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="font-display text-[26px] font-extrabold leading-tight tracking-[-0.03em] text-ink-900 sm:text-[30px]">
                    Acara saya
                </h1>
                <p class="mt-1 text-[13px] text-ink-500">
                    Semua event milik <strong class="font-semibold text-ink-700">{{ $organization->name }}</strong> — terbit, draf, dan yang dibatalkan.
                </p>
            </div>

            <a
                href="{{ route('panitia.events.create') }}"
                class="inline-flex h-11 items-center gap-2 rounded-[12px] border-[1.5px] border-ink-900 bg-cobalt-500 px-4 text-sm font-bold text-white shadow-sticker transition-[background-color,transform,box-shadow] duration-150 hover:bg-cobalt-600 active:translate-x-0.5 active:translate-y-0.5 active:shadow-none"
            >
                <x-icon name="plus" :size="16" />
                Buat event
            </a>
        </div>

        @if (session('status') || session('success'))
            <div role="status" class="flex items-start gap-2.5 rounded-[12px] border-[1.5px] border-mint-500 bg-mint-50 p-3.5 text-sm font-medium text-mint-900">
                <x-icon name="check" :size="16" class="mt-0.5 shrink-0 text-mint-700" />
                <p>{{ session('status') ?? session('success') }}</p>
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="flex items-start gap-2.5 rounded-[12px] border-[1.5px] border-danger-500 bg-danger-50 p-3.5 text-sm font-medium text-danger-900">
                <x-icon name="circle-x" :size="16" class="mt-0.5 shrink-0 text-danger-700" />
                <p>{{ session('error') }}</p>
            </div>
        @endif

        {{-- Saringan status + pencarian --}}
        <div class="flex flex-col gap-3 border-b border-ink-100 pb-4">
            <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Saring status event">
                @foreach ($statusTabs as $tabKey => $tabData)
                    @php
                        $isActive = $status === $tabKey;
                        $url = route('organizer.events.index', array_filter([
                            'status' => $tabKey === 'semua' ? null : $tabKey,
                            'q' => $search ?: null,
                            'format' => $format !== 'semua' ? $format : null,
                        ]));
                    @endphp

                    <a
                        href="{{ $url }}"
                        role="tab"
                        @if ($isActive) aria-current="page" @endif
                        class="inline-flex h-9 items-center gap-1.5 rounded-full border-[1.5px] px-3.5 text-[13px] font-semibold transition-colors duration-150 {{ $isActive ? 'border-ink-900 bg-ink-900 text-white' : 'border-ink-200 bg-surface text-ink-700 hover:bg-ink-100' }}"
                    >
                        {{ $tabData['label'] }}
                        <span class="tabular text-xs {{ $isActive ? 'text-white/70' : 'text-ink-500' }}">{{ $tabData['count'] }}</span>
                    </a>
                @endforeach
            </div>

            <form method="GET" action="{{ route('organizer.events.index') }}" class="flex flex-col gap-2 sm:flex-row sm:items-center">
                @if ($status !== 'semua')
                    <input type="hidden" name="status" value="{{ $status }}">
                @endif

                <label for="cari-event" class="sr-only">Cari judul event</label>
                <div class="relative flex-1">
                    <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-500">
                        <x-icon name="search" :size="16" />
                    </span>
                    <input
                        id="cari-event"
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Cari judul event..."
                        class="h-11 w-full rounded-[12px] border-[1.5px] border-ink-200 bg-surface pl-10 pr-3 text-sm text-ink-900 placeholder:text-ink-400 shadow-xs transition-colors duration-150 focus:border-ink-900 focus:outline-none focus:ring-2 focus:ring-cobalt-500/20"
                    >
                </div>

                {{-- Custom Animated Dropdown Format Acara --}}
                <div
                    class="relative sm:w-56"
                    x-data="{
                        open: false,
                        selected: @js($format),
                        select(val) {
                            this.selected = val;
                            this.open = false;
                            this.$nextTick(() => {
                                $el.closest('form').submit();
                            });
                        }
                    }"
                    x-on:click.outside="open = false"
                    x-on:keydown.escape.window="open = false"
                >
                    <input type="hidden" name="format" :value="selected" value="{{ $format }}">

                    {{-- Trigger Button --}}
                    <button
                        type="button"
                        x-on:click="open = !open"
                        class="inline-flex h-11 w-full items-center justify-between gap-2.5 rounded-[12px] border-[1.5px] border-ink-200 bg-surface px-3 text-sm font-semibold text-ink-900 shadow-xs transition-all duration-150 hover:border-ink-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500/20"
                        :class="open ? 'border-ink-900 ring-2 ring-cobalt-500/20 shadow-sm' : ''"
                        aria-haspopup="listbox"
                        :aria-expanded="open"
                    >
                        <span class="flex items-center gap-2 truncate">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-[7px] bg-cobalt-50 text-cobalt-600">
                                <span x-show="selected === 'offline'"><x-icon name="map-pin" :size="13" /></span>
                                <span x-show="selected === 'online'" x-cloak><x-icon name="video" :size="13" /></span>
                                <span x-show="selected === 'hybrid'" x-cloak><x-icon name="layers" :size="13" /></span>
                                <span x-show="selected === 'semua'" x-cloak><x-icon name="filter" :size="13" /></span>
                            </span>
                            <span class="truncate">
                                <span x-show="selected === 'offline'">Tatap muka</span>
                                <span x-show="selected === 'online'" x-cloak>Daring</span>
                                <span x-show="selected === 'hybrid'" x-cloak>Hibrida</span>
                                <span x-show="selected === 'semua'" x-cloak>Semua format</span>
                            </span>
                        </span>

                        <span class="shrink-0 text-ink-400 transition-transform duration-200" :class="open ? 'rotate-180 text-ink-900' : ''">
                            <x-icon name="chevron-down" :size="14" />
                        </span>
                    </button>

                    {{-- Menu Popover dengan Animasi Halus & Desain Elegan --}}
                    <div
                        x-show="open"
                        x-cloak
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 scale-95 -translate-y-2"
                        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                        x-transition:leave-end="opacity-0 scale-95 -translate-y-2"
                        class="absolute right-0 top-full z-50 mt-1.5 w-72 rounded-[16px] border-[1.5px] border-ink-900 bg-surface p-1.5 shadow-[4px_4px_0_0_var(--color-ink-900)]"
                        role="listbox"
                        aria-label="Pilih format acara"
                    >
                        <div class="px-2.5 py-1 text-[11px] font-bold uppercase tracking-[0.06em] text-ink-400">
                            Pilih Format Acara
                        </div>

                        <div class="space-y-1">
                            {{-- Opsi: Semua format --}}
                            <button
                                type="button"
                                x-on:click="select('semua')"
                                class="flex w-full items-center gap-3 rounded-[10px] p-2 text-left transition-colors duration-150 hover:bg-ink-100"
                                :class="selected === 'semua' ? 'bg-cobalt-50 text-cobalt-900 font-semibold' : 'text-ink-800'"
                                role="option"
                                :aria-selected="selected === 'semua'"
                            >
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] border-[1.5px] transition-colors"
                                    :class="selected === 'semua' ? 'border-cobalt-500 bg-white text-cobalt-600 shadow-xs' : 'border-ink-200 bg-paper text-ink-600'">
                                    <x-icon name="filter" :size="15" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <p class="text-[13px] font-bold leading-tight">Semua format</p>
                                    <p class="text-[11px] text-ink-500">Tampilkan seluruh kategori format</p>
                                </div>
                                <span x-show="selected === 'semua'" x-cloak class="shrink-0 text-cobalt-600 font-bold">
                                    <x-icon name="check" :size="16" />
                                </span>
                            </button>

                            {{-- Opsi 1: Tatap muka (Offline) --}}
                            <button
                                type="button"
                                x-on:click="select('offline')"
                                class="flex w-full items-center gap-3 rounded-[10px] p-2 text-left transition-colors duration-150 hover:bg-ink-100"
                                :class="selected === 'offline' ? 'bg-cobalt-50 text-cobalt-900 font-semibold' : 'text-ink-800'"
                                role="option"
                                :aria-selected="selected === 'offline'"
                            >
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] border-[1.5px] transition-colors"
                                    :class="selected === 'offline' ? 'border-cobalt-500 bg-white text-cobalt-600 shadow-xs' : 'border-ink-200 bg-signal-50 text-signal-600'">
                                    <x-icon name="map-pin" :size="15" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5">
                                        <p class="text-[13px] font-bold leading-tight">Tatap muka</p>
                                        <span class="rounded-[5px] bg-ink-100 px-1.5 py-0.5 text-[10px] font-bold text-ink-600">Offline</span>
                                    </div>
                                    <p class="text-[11px] text-ink-500">Hadir langsung di lokasi kampus</p>
                                </div>
                                <span x-show="selected === 'offline'" x-cloak class="shrink-0 text-cobalt-600 font-bold">
                                    <x-icon name="check" :size="16" />
                                </span>
                            </button>

                            {{-- Opsi 2: Daring (Online) --}}
                            <button
                                type="button"
                                x-on:click="select('online')"
                                class="flex w-full items-center gap-3 rounded-[10px] p-2 text-left transition-colors duration-150 hover:bg-ink-100"
                                :class="selected === 'online' ? 'bg-cobalt-50 text-cobalt-900 font-semibold' : 'text-ink-800'"
                                role="option"
                                :aria-selected="selected === 'online'"
                            >
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] border-[1.5px] transition-colors"
                                    :class="selected === 'online' ? 'border-cobalt-500 bg-white text-cobalt-600 shadow-xs' : 'border-ink-200 bg-mint-50 text-mint-700'">
                                    <x-icon name="video" :size="15" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5">
                                        <p class="text-[13px] font-bold leading-tight">Daring</p>
                                        <span class="rounded-[5px] bg-ink-100 px-1.5 py-0.5 text-[10px] font-bold text-ink-600">Online</span>
                                    </div>
                                    <p class="text-[11px] text-ink-500">Via Zoom, Google Meet, YouTube</p>
                                </div>
                                <span x-show="selected === 'online'" x-cloak class="shrink-0 text-cobalt-600 font-bold">
                                    <x-icon name="check" :size="16" />
                                </span>
                            </button>

                            {{-- Opsi 3: Hibrida (Hybrid) --}}
                            <button
                                type="button"
                                x-on:click="select('hybrid')"
                                class="flex w-full items-center gap-3 rounded-[10px] p-2 text-left transition-colors duration-150 hover:bg-ink-100"
                                :class="selected === 'hybrid' ? 'bg-cobalt-50 text-cobalt-900 font-semibold' : 'text-ink-800'"
                                role="option"
                                :aria-selected="selected === 'hybrid'"
                            >
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] border-[1.5px] transition-colors"
                                    :class="selected === 'hybrid' ? 'border-cobalt-500 bg-white text-cobalt-600 shadow-xs' : 'border-ink-200 bg-cobalt-50 text-cobalt-600'">
                                    <x-icon name="layers" :size="15" />
                                </span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5">
                                        <p class="text-[13px] font-bold leading-tight">Hibrida</p>
                                        <span class="rounded-[5px] bg-ink-100 px-1.5 py-0.5 text-[10px] font-bold text-ink-600">Hybrid</span>
                                    </div>
                                    <p class="text-[11px] text-ink-500">Gabungan tatap muka & daring</p>
                                </div>
                                <span x-show="selected === 'hybrid'" x-cloak class="shrink-0 text-cobalt-600 font-bold">
                                    <x-icon name="check" :size="16" />
                                </span>
                            </button>
                        </div>
                    </div>
                </div>

                {{-- Hidden submit button for seamless Enter key submission in search field --}}
                <button type="submit" class="sr-only" aria-hidden="true" tabindex="-1">Cari</button>

                @if ($hasFilter)
                    <a
                        href="{{ route('organizer.events.index') }}"
                        class="inline-flex h-11 shrink-0 items-center justify-center gap-1.5 rounded-[12px] border-[1.5px] border-ink-200 bg-surface px-3.5 text-xs font-bold text-ink-600 shadow-xs transition-colors duration-150 hover:border-danger-300 hover:bg-danger-50 hover:text-danger-700"
                        title="Reset semua filter"
                    >
                        <x-icon name="rotate-ccw" :size="13" />
                        <span>Reset</span>
                    </a>
                @endif
            </form>
        </div>

        {{-- Daftar event --}}
        @if ($events->isEmpty())
            <div class="rounded-[20px] border-[1.5px] border-dashed border-ink-300 bg-surface px-6 py-14 text-center">
                @if ($hasFilter)
                    <p class="font-display text-lg font-extrabold text-ink-900">Tidak ada acara yang cocok</p>
                    <p class="mt-1 text-sm text-ink-500">Coba kata kunci lain atau hapus saringan status dan format.</p>
                    <a href="{{ route('organizer.events.index') }}" class="mt-4 inline-flex h-11 items-center gap-2 rounded-[12px] border-[1.5px] border-ink-900 px-4 text-sm font-bold text-ink-900 hover:bg-ink-100">
                        Hapus Semua Filter
                    </a>
                @else
                    <p class="font-display text-lg font-extrabold text-ink-900">Belum ada event</p>
                    <p class="mt-1 text-sm text-ink-500">Buat acara pertamamu — draf bisa disimpan dulu dan diterbitkan nanti.</p>
                    <a href="{{ route('panitia.events.create') }}" class="mt-4 inline-flex h-11 items-center gap-2 rounded-[12px] border-[1.5px] border-ink-900 bg-cobalt-500 px-4 text-sm font-bold text-white shadow-sticker hover:bg-cobalt-600">
                        <x-icon name="plus" :size="16" />
                        Buat Acara Pertama
                    </a>
                @endif
            </div>
        @else
            <ul class="grid gap-4 lg:grid-cols-2">
                @foreach ($events as $event)
                    @php
                        $filled = (int) $event->active_registrations_count;
                        $quota = $event->quota;
                        $pct = $quota ? min(100, (int) round($filled / max(1, $quota) * 100)) : 0;
                        $isPublished = $event->isPublished();
                        $isCancelled = $event->isCancelled();
                        $isHidden = $event->hidden_at !== null;
                    @endphp

                    <li>
                        <article class="flex h-full flex-col rounded-[20px] border-[1.5px] border-ink-200 bg-surface transition-colors duration-150 hover:border-ink-400">
                            <div class="flex gap-4 p-4 sm:p-5">
                                {{-- Poster / fallback geometris --}}
                                <div
                                    class="relative h-[104px] w-[84px] shrink-0 overflow-hidden rounded-[12px] border-[1.5px] border-ink-900 bg-cobalt-500 {{ $isCancelled || $isHidden ? 'opacity-60' : '' }}"
                                    x-data="{ imgFailed: false }"
                                >
                                    @if ($event->poster_path)
                                        <img
                                            src="{{ $event->posterUrl() ?? \Illuminate\Support\Facades\Storage::disk('public')->url($event->poster_path) }}"
                                            alt="{{ $event->posterAlt() }}"
                                            class="h-full w-full object-cover"
                                            loading="lazy"
                                            x-show="!imgFailed"
                                            x-on:error="imgFailed = true"
                                        >
                                        <div x-show="imgFailed" x-cloak class="flex h-full w-full flex-col justify-end bg-cobalt-500 p-2">
                                            <span class="font-display text-[10px] font-extrabold leading-tight text-white/90">
                                                {{ \Illuminate\Support\Str::limit($event->title, 22) }}
                                            </span>
                                        </div>
                                    @else
                                        <div class="flex h-full w-full flex-col justify-end bg-cobalt-500 p-2">
                                            <span class="font-display text-[10px] font-extrabold leading-tight text-white/90">
                                                {{ \Illuminate\Support\Str::limit($event->title, 22) }}
                                            </span>
                                        </div>
                                    @endif
                                </div>

                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        @if ($isCancelled)
                                            <x-badge tone="danger" icon="ban">Dibatalkan</x-badge>
                                        @elseif ($isHidden)
                                            <x-badge tone="danger" icon="shield-alert">Disembunyikan</x-badge>
                                        @elseif ($isPublished)
                                            <x-badge tone="mint" icon="check">Terbit</x-badge>
                                        @else
                                            <x-badge tone="signal" icon="file-text">Draf</x-badge>
                                        @endif
                                        <span class="text-[11px] font-medium text-ink-500">{{ $event->category?->name ?? 'Tanpa kategori' }}</span>
                                    </div>

                                    <h2 class="mt-1.5 font-display text-[17px] font-extrabold leading-snug tracking-[-0.01em] text-ink-900">
                                        <a href="{{ route('organizer.events.preview', $event) }}" class="hover:text-cobalt-600">{{ $event->title }}</a>
                                    </h2>

                                    <p class="mt-1 text-[13px] text-ink-500">
                                        @if ($event->start_at)
                                            {{ $event->start_at->translatedFormat('D, d M Y') }}, {{ $event->start_at->translatedFormat('H.i') }} WIB
                                        @else
                                            Jadwal belum diatur
                                        @endif
                                    </p>

                                    <div class="mt-2.5 flex flex-wrap items-center gap-x-3 gap-y-1 text-[13px]">
                                        <span class="font-semibold tabular text-ink-900">
                                            {{ $filled }}<span class="text-ink-400">/</span>{{ $quota ?? '∞' }} kursi
                                        </span>

                                        @if ($event->pending_verification_count > 0)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-signal-500 px-2 py-0.5 text-[11px] font-bold text-ink-900">
                                                <x-icon name="clock" :size="11" />
                                                {{ $event->pending_verification_count }} menunggu
                                            </span>
                                        @endif
                                    </div>

                                    @if ($quota)
                                        <div class="mt-2 h-1.5 w-full max-w-[220px] overflow-hidden rounded-full bg-ink-100">
                                            <div class="h-full rounded-full {{ $pct >= 100 ? 'bg-danger-500' : ($pct >= 80 ? 'bg-signal-500' : 'bg-cobalt-500') }}" style="width: {{ $pct }}%"></div>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="mt-auto flex flex-wrap items-center gap-1.5 border-t border-ink-100 px-4 py-3 sm:px-5">
                                @if ($isCancelled || $isHidden)
                                    <a href="{{ route('organizer.registrations.index', $event) }}" class="inline-flex h-9 items-center gap-1.5 rounded-[9px] border-[1.5px] border-ink-200 px-3 text-xs font-semibold text-ink-800 hover:border-ink-900 hover:bg-ink-100">
                                        <x-icon name="users" :size="13" />
                                        Peserta
                                    </a>
                                    <a href="{{ route('organizer.events.preview', $event) }}" class="inline-flex h-9 items-center gap-1.5 rounded-[9px] border-[1.5px] border-ink-200 px-3 text-xs font-semibold text-ink-800 hover:border-ink-900 hover:bg-ink-100">
                                        <x-icon name="eye" :size="13" />
                                        Lihat
                                    </a>
                                @elseif ($isPublished)
                                    <a href="{{ route('organizer.registrations.index', $event) }}" class="inline-flex h-9 items-center gap-1.5 rounded-[9px] border-[1.5px] border-ink-200 px-3 text-xs font-semibold text-ink-800 hover:border-ink-900 hover:bg-ink-100">
                                        <x-icon name="users" :size="13" />
                                        Peserta
                                    </a>
                                    @if ($event->pending_verification_count > 0)
                                        <a href="{{ route('organizer.verification.index', $event) }}" class="inline-flex h-9 items-center gap-1.5 rounded-[9px] border-[1.5px] border-amber-300 bg-amber-50 px-3 text-xs font-semibold text-amber-900 hover:bg-amber-100">
                                            <x-icon name="clipboard-check" :size="13" />
                                            Verifikasi
                                        </a>
                                    @endif
                                    <a href="{{ route('organizer.events.edit', $event) }}" class="inline-flex h-9 items-center gap-1.5 rounded-[9px] border-[1.5px] border-ink-900 bg-ink-900 px-3 text-xs font-bold text-white hover:bg-ink-800">
                                        <x-icon name="pencil" :size="13" />
                                        Kelola
                                    </a>
                                    <a href="{{ route('events.show', $event) }}" target="_blank" rel="noopener" class="inline-flex h-9 items-center gap-1 rounded-[9px] border-[1.5px] border-ink-200 px-2.5 text-xs font-semibold text-ink-600 hover:border-ink-900 hover:bg-ink-100" title="Buka halaman publik">
                                        <x-icon name="external-link" :size="13" />
                                    </a>
                                @else
                                    <a href="{{ route('organizer.events.edit', $event) }}" class="inline-flex h-9 items-center gap-1.5 rounded-[9px] border-[1.5px] border-ink-900 bg-cobalt-500 px-3 text-xs font-bold text-white hover:bg-cobalt-600">
                                        <x-icon name="pencil" :size="13" />
                                        Lanjutkan mengisi
                                    </a>
                                    <a href="{{ route('organizer.events.preview', $event) }}" class="inline-flex h-9 items-center gap-1.5 rounded-[9px] border-[1.5px] border-ink-200 px-3 text-xs font-semibold text-ink-800 hover:border-ink-900 hover:bg-ink-100">
                                        <x-icon name="eye" :size="13" />
                                        Pratinjau
                                    </a>
                                @endif
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>

            <div class="pt-2">
                {{ $events->links() }}
            </div>
        @endif
    </div>
@endsection