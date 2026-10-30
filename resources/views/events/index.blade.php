@extends('layouts.app')

@section('title', !empty($filters['q']) ? 'Pencarian: ' . $filters['q'] : 'Katalog Acara')

@if ($noIndex)
    @section('robots', 'noindex, follow')
@endif

@section('content')
    <div class="mx-auto w-full max-w-[1200px] px-4 py-8 sm:px-6 lg:px-8">
        {{-- Header Halaman --}}
        <header class="max-w-2xl">
            <h1 class="font-display text-2xl font-bold tracking-tight sm:text-3xl text-ink-900">
                Jelajahi Acara Kampus
            </h1>
            <p class="mt-2 text-sm text-ink-600 sm:text-base leading-relaxed">
                Temukan seminar, workshop, kompetisi, dan kegiatan organisasi mahasiswa di Universitas Mercu Buana.
            </p>
        </header>

        {{-- Form Pencarian & Filter GET (F-16: Semua filter di URL, form GET bekerja tanpa JS) --}}
        <div class="mt-6 rounded-card border-[1.5px] border-ink-200 bg-surface p-4 shadow-sm sm:p-6" x-data="{ openFilters: {{ $activeFilters !== [] ? 'true' : 'false' }}, waktu: '{{ $filters['waktu'] ?? '' }}' }">
            <form method="get" action="{{ url('/acara') }}" role="search" id="catalog-filter-form">
                {{-- Baris Pencarian Utama --}}
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                    <div class="relative min-w-0 flex-1">
                        <label for="cari-katalog" class="sr-only">Cari acara</label>
                        <span class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 text-ink-400">
                            <x-icon name="search" :size="20" />
                        </span>
                        <input
                            id="cari-katalog"
                            name="q"
                            type="search"
                            value="{{ $filters['q'] }}"
                            placeholder="Cari judul acara, topik, atau organisasi..."
                            class="min-h-11 w-full rounded-control border-[1.5px] border-ink-200 bg-surface py-2.5 pl-11 pr-4 text-sm text-ink-900 placeholder:text-ink-400 transition-colors focus:border-cobalt-500 focus:outline-none"
                        >
                    </div>

                    <div class="flex items-center gap-2">
                        <x-button type="submit" class="w-full sm:w-auto">
                            Cari
                        </x-button>

                        <button
                            type="button"
                            @click="openFilters = !openFilters"
                            class="inline-flex min-h-11 items-center gap-2 rounded-control border-[1.5px] border-ink-200 bg-surface px-4 py-2.5 text-sm font-medium text-ink-700 transition-colors hover:border-ink-400 sm:hidden"
                            :aria-expanded="openFilters.toString()"
                        >
                            <x-icon name="filter" :size="16" />
                            <span>Filter</span>
                            @if (count($activeFilters) > 0)
                                <span class="flex h-5 w-5 items-center justify-center rounded-full bg-cobalt-500 text-[11px] font-bold text-white">
                                    {{ count($activeFilters) }}
                                </span>
                            @endif
                        </button>
                    </div>
                </div>

                {{-- Area Filter Detail (Responsif: Selalu terlihat di desktop, toggle di mobile) --}}
                <div
                    class="mt-4 pt-4 border-t border-ink-100 sm:block"
                    :class="{ 'hidden sm:block': !openFilters, 'block': openFilters }"
                >
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {{-- Filter Kategori --}}
                        <div class="space-y-1.5">
                            <label for="filter-kategori" class="block text-xs font-semibold uppercase tracking-wider text-ink-500">
                                Kategori
                            </label>
                            <div class="relative">
                                <select
                                    id="filter-kategori"
                                    name="kategori"
                                    class="min-h-11 w-full appearance-none rounded-control border-[1.5px] border-ink-200 bg-surface py-2 pl-3.5 pr-10 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                                >
                                    <option value="">Semua kategori</option>
                                    @foreach ($categories as $cat)
                                        <option value="{{ $cat->slug }}" @selected($filters['kategori'] === $cat->slug)>
                                            {{ $cat->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-icon name="chevron-down" :size="16" class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-ink-400" />
                            </div>
                        </div>

                        {{-- Filter Waktu --}}
                        <div class="space-y-1.5">
                            <label for="filter-waktu" class="block text-xs font-semibold uppercase tracking-wider text-ink-500">
                                Waktu
                            </label>
                            <div class="relative">
                                <select
                                    id="filter-waktu"
                                    name="waktu"
                                    x-model="waktu"
                                    class="min-h-11 w-full appearance-none rounded-control border-[1.5px] border-ink-200 bg-surface py-2 pl-3.5 pr-10 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                                >
                                    <option value="">Semua waktu</option>
                                    <option value="hari-ini" @selected($filters['waktu'] === 'hari-ini')>Hari ini</option>
                                    <option value="pekan-ini" @selected($filters['waktu'] === 'pekan-ini')>Minggu ini</option>
                                    <option value="bulan-ini" @selected($filters['waktu'] === 'bulan-ini')>Bulan ini</option>
                                    <option value="rentang" @selected($filters['waktu'] === 'rentang')>Rentang tanggal</option>
                                </select>
                                <x-icon name="chevron-down" :size="16" class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-ink-400" />
                            </div>
                        </div>

                        {{-- Filter Harga --}}
                        <div class="space-y-1.5">
                            <label for="filter-harga" class="block text-xs font-semibold uppercase tracking-wider text-ink-500">
                                Biaya
                            </label>
                            <div class="relative">
                                <select
                                    id="filter-harga"
                                    name="harga"
                                    class="min-h-11 w-full appearance-none rounded-control border-[1.5px] border-ink-200 bg-surface py-2 pl-3.5 pr-10 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                                >
                                    <option value="">Semua biaya</option>
                                    <option value="gratis" @selected($filters['harga'] === 'gratis')>Gratis</option>
                                    <option value="berbayar" @selected($filters['harga'] === 'berbayar')>Berbayar</option>
                                </select>
                                <x-icon name="chevron-down" :size="16" class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-ink-400" />
                            </div>
                        </div>

                        {{-- Filter Format --}}
                        <div class="space-y-1.5">
                            <label for="filter-format" class="block text-xs font-semibold uppercase tracking-wider text-ink-500">
                                Format
                            </label>
                            <div class="relative">
                                <select
                                    id="filter-format"
                                    name="format"
                                    class="min-h-11 w-full appearance-none rounded-control border-[1.5px] border-ink-200 bg-surface py-2 pl-3.5 pr-10 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                                >
                                    <option value="">Semua format</option>
                                    <option value="offline" @selected($filters['format'] === 'offline')>Offline (Tatap muka)</option>
                                    <option value="online" @selected($filters['format'] === 'online')>Online (Daring)</option>
                                    <option value="hybrid" @selected($filters['format'] === 'hybrid')>Hybrid</option>
                                </select>
                                <x-icon name="chevron-down" :size="16" class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-ink-400" />
                            </div>
                        </div>

                        {{-- Filter Organisasi Penyelenggara --}}
                        <div class="space-y-1.5">
                            <label for="filter-org" class="block text-xs font-semibold uppercase tracking-wider text-ink-500">
                                Penyelenggara
                            </label>
                            <div class="relative">
                                <select
                                    id="filter-org"
                                    name="org"
                                    class="min-h-11 w-full appearance-none rounded-control border-[1.5px] border-ink-200 bg-surface py-2 pl-3.5 pr-10 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                                >
                                    <option value="">Semua organisasi</option>
                                    @foreach ($organizations as $org)
                                        <option value="{{ $org->slug }}" @selected($filters['org'] === $org->slug)>
                                            {{ $org->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <x-icon name="chevron-down" :size="16" class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-ink-400" />
                            </div>
                        </div>

                        {{-- Urutan Tampil --}}
                        <div class="space-y-1.5">
                            <label for="filter-urut" class="block text-xs font-semibold uppercase tracking-wider text-ink-500">
                                Urutkan
                            </label>
                            <div class="relative">
                                <select
                                    id="filter-urut"
                                    name="urut"
                                    class="min-h-11 w-full appearance-none rounded-control border-[1.5px] border-ink-200 bg-surface py-2 pl-3.5 pr-10 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                                >
                                    <option value="terdekat" @selected($filters['urut'] === 'terdekat')>Waktu terdekat (Default)</option>
                                    <option value="terbaru" @selected($filters['urut'] === 'terbaru')>Terbaru dipublikasikan</option>
                                </select>
                                <x-icon name="chevron-down" :size="16" class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-ink-400" />
                            </div>
                        </div>
                    </div>

                    {{-- Form Tambahan Rentang Tanggal (Bila opsi waktu 'rentang' dipilih) --}}
                    <div
                        class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 rounded-control border border-dashed border-ink-200 bg-paper/60 p-3"
                        x-show="waktu === 'rentang'"
                        x-cloak
                    >
                        <div class="space-y-1">
                            <label for="filter-dari" class="block text-xs font-medium text-ink-700">Tanggal Mulai (Dari)</label>
                            <input
                                id="filter-dari"
                                type="date"
                                name="dari"
                                value="{{ $filters['dari'] }}"
                                class="min-h-11 w-full rounded-control border-[1.5px] border-ink-200 bg-surface px-3 py-2 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                            >
                        </div>
                        <div class="space-y-1">
                            <label for="filter-sampai" class="block text-xs font-medium text-ink-700">Tanggal Selesai (Sampai)</label>
                            <input
                                id="filter-sampai"
                                type="date"
                                name="sampai"
                                value="{{ $filters['sampai'] }}"
                                class="min-h-11 w-full rounded-control border-[1.5px] border-ink-200 bg-surface px-3 py-2 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                            >
                        </div>
                    </div>

                    {{-- Pilihan Checkbox Khusus (SKP, Cocok UMB, Arsip) --}}
                    <div class="mt-4 flex flex-wrap items-center gap-x-6 gap-y-3 pt-3 border-t border-ink-100 text-sm">
                        <label class="inline-flex cursor-pointer items-center gap-2">
                            <input
                                type="checkbox"
                                name="skp"
                                value="1"
                                @checked($filters['skp'] === '1')
                                class="h-4 w-4 rounded border-ink-300 text-cobalt-600 focus:ring-cobalt-500"
                            >
                            <span class="font-medium text-ink-800">Hanya ber-SKP</span>
                        </label>

                        @auth
                            @if (auth()->user()->account_type === \App\Enums\AccountType::Umb)
                                <label class="inline-flex cursor-pointer items-center gap-2">
                                    <input
                                        type="checkbox"
                                        name="cocok"
                                        value="1"
                                        @checked($filters['cocok'] === '1')
                                        class="h-4 w-4 rounded border-ink-300 text-cobalt-600 focus:ring-cobalt-500"
                                    >
                                    <span class="font-medium text-ink-800">Cocok untuk saya</span>
                                </label>
                            @endif
                        @endauth

                        <label class="inline-flex cursor-pointer items-center gap-2">
                            <input
                                type="checkbox"
                                name="arsip"
                                value="1"
                                @checked($filters['arsip'] === '1')
                                class="h-4 w-4 rounded border-ink-300 text-cobalt-600 focus:ring-cobalt-500"
                            >
                            <span class="font-medium text-ink-800">Sertakan acara yang sudah selesai</span>
                        </label>
                    </div>

                    {{-- Tombol Aksi Filter --}}
                    <div class="mt-5 flex items-center justify-end gap-3 pt-3 border-t border-ink-100">
                        @if ($activeFilters !== [])
                            <x-button href="{{ url('/acara') }}" variant="ghost" size="sm">
                                Hapus semua filter
                            </x-button>
                        @endif
                        <x-button type="submit" size="sm">
                            Terapkan filter
                        </x-button>
                    </div>
                </div>
            </form>
        </div>

        {{-- Baris Status Filter Aktif & Total Hasil (F-16: Jumlah hasil '23 event ditemukan', chip filter aktif) --}}
        <div class="mt-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-sm font-medium text-ink-600">
                    <span class="tabular font-semibold text-ink-900">{{ $events->total() }}</span> event ditemukan
                </p>
            </div>

            @if ($activeFilters !== [])
                <div class="flex flex-wrap items-center gap-2" role="region" aria-label="Filter aktif">
                    <span class="text-xs font-semibold uppercase tracking-wider text-ink-400 mr-1">Filter:</span>
                    @foreach ($activeFilters as $filter)
                        <span class="inline-flex items-center gap-1.5 rounded-chip border-[1.5px] border-ink-900 bg-ink-900 py-1 pl-3 pr-2 text-xs font-medium text-white shadow-xs">
                            <span>{{ $filter['label'] }}</span>
                            <a
                                href="{{ $filter['remove_url'] }}"
                                class="inline-flex h-4 w-4 items-center justify-center rounded-full hover:bg-white/20 focus:outline-none focus:ring-1 focus:ring-white"
                                aria-label="Hapus {{ $filter['label'] }}"
                            >
                                <x-icon name="x" :size="12" />
                            </a>
                        </span>
                    @endforeach

                    <a href="{{ url('/acara') }}" class="text-xs font-medium text-cobalt-600 hover:text-cobalt-700 underline ml-1">
                        Hapus semua
                    </a>
                </div>
            @endif
        </div>

        {{-- Grid Daftar Kartu Acara / Empty State (F-16) --}}
        @if ($events->isEmpty())
            <div class="mt-8">
                <x-empty-state
                    title="Tidak ada event yang cocok"
                    body="{{ $lastFilter ? 'Coba hapus filter ' . $lastFilter['simple_label'] . ' atau atur ulang pencarianmu.' : 'Belum ada acara yang tersedia saat ini.' }}"
                >
                    <x-slot:action>
                        @if ($lastFilter)
                            <div class="flex flex-wrap items-center justify-center gap-3">
                                <x-button href="{{ $lastFilter['remove_url'] }}" variant="secondary">
                                    Hapus filter {{ $lastFilter['simple_label'] }}
                                </x-button>
                                <x-button href="{{ url('/acara') }}" variant="ghost">
                                    Hapus semua filter
                                </x-button>
                            </div>
                        @else
                            <x-button href="{{ url('/') }}" variant="secondary">
                                Kembali ke beranda
                            </x-button>
                        @endif
                    </x-slot:action>
                </x-empty-state>
            </div>
        @else
            <ul class="mt-6 grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($events as $event)
                    <li>
                        <x-event-card :event="$event" />
                    </li>
                @endforeach
            </ul>

            {{-- Paginasi 12 per halaman --}}
            <div class="mt-10">
                <x-pagination :paginator="$events" />
            </div>
        @endif
    </div>
@endsection
