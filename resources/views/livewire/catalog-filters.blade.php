@php
    /*
     * Katalog acara (F-16, referensi `Katalog.html`): sidebar filter 260 px +
     * grid kartu 3 kolom. Semua keadaan filter tetap dikelola CatalogFilters
     * (Livewire) sehingga URL bisa dibagikan dan halaman bisa di-refresh.
     */
    $boxBase = 'flex h-[18px] w-[18px] shrink-0 items-center justify-center rounded-[5px] border-[1.5px] border-ink-900 bg-surface transition-colors duration-150';
    $boxChecked = 'peer-checked:border-cobalt-500 peer-checked:bg-cobalt-500';
    $radioBase = 'flex h-[18px] w-[18px] shrink-0 items-center justify-center rounded-full border-[1.5px] border-ink-400 bg-surface transition-colors duration-150';
    $radioChecked = 'peer-checked:border-cobalt-500 peer-checked:border-[5px]';
    $rowLabel = 'flex cursor-pointer items-center gap-2.5 py-1 text-[15px] font-medium text-ink-800';
@endphp

<div x-data="{ openFilters: @entangle('openFilters') }">

    {{-- Kepala halaman: judul, jumlah hasil, dan kolom cari berbentuk tiket --}}
    <div class="mt-6 flex flex-col gap-5 lg:flex-row lg:items-end lg:justify-between">
        <div>
            <h1 class="font-display text-[32px] font-extrabold leading-none tracking-[-0.03em] sm:text-[40px]">
                Semua acara
            </h1>
            <p class="mt-2 text-[15px] text-ink-500">
                <span class="tabular font-semibold text-ink-900">{{ $events->total() }}</span> event ditemukan
                <span wire:loading class="ml-1.5 inline-flex items-center gap-1 text-xs text-cobalt-600">
                    <x-icon name="loader-2" :size="13" class="animate-spin" />
                    Memperbarui…
                </span>
            </p>
        </div>

        <form
            method="get"
            action="{{ url('/acara') }}"
            role="search"
            class="ticket-shape flex h-[60px] w-full max-w-[420px] items-center gap-2.5 rounded-[24px] border-[1.5px] border-ink-900 bg-surface px-6 drop-shadow-[4px_4px_0_var(--color-ink-900)]"
        >
            <label for="cari-katalog" class="sr-only">Cari acara</label>
            <span class="pointer-events-none shrink-0 text-ink-500">
                <x-icon name="search" :size="20" />
            </span>
            <input
                id="cari-katalog"
                name="q"
                type="search"
                value="{{ $q }}"
                wire:model.live.debounce.300ms="q"
                placeholder="Cari event, organisasi, topik"
                class="h-full min-w-0 flex-1 border-0 bg-transparent text-base text-ink-900 placeholder:text-ink-500 focus:outline-none"
            >
            {{-- Fallback tanpa JavaScript: Enter mengirim form GET. --}}
            <button type="submit" class="sr-only">Cari</button>
        </form>
    </div>

    {{-- Tombol filter untuk layar kecil --}}
    <div class="mt-5 lg:hidden">
        <button
            type="button"
            x-on:click="openFilters = ! openFilters"
            x-bind:aria-expanded="openFilters.toString()"
            class="inline-flex min-h-11 items-center gap-2 rounded-full border-[1.5px] border-ink-900 bg-surface px-4 text-sm font-semibold text-ink-900"
        >
            <x-icon name="filter" :size="16" />
            Filter
            @if (count($activeFilters) > 0)
                <span class="flex h-5 min-w-5 items-center justify-center rounded-full bg-cobalt-500 px-1 text-[11px] font-bold text-white">
                    {{ count($activeFilters) }}
                </span>
            @endif
        </button>
    </div>

    <div class="mt-6 grid gap-8 lg:grid-cols-[260px_minmax(0,1fr)] lg:items-start">

        {{-- Sidebar filter --}}
        <aside
            class="rounded-card border-[1.5px] border-ink-200 bg-surface p-5"
            x-bind:class="openFilters ? 'block' : 'hidden lg:block'"
            aria-label="Filter acara"
        >
            {{-- Kategori --}}
            <div>
                <h2 class="font-display text-[15px] font-bold text-ink-900">Kategori</h2>
                <div class="mt-2.5 space-y-0.5">
                    @foreach ($categories as $cat)
                        <label class="{{ $rowLabel }}" wire:key="kat-{{ $cat->id }}">
                            <input
                                type="radio"
                                name="kategori"
                                value="{{ $cat->slug }}"
                                wire:model.live="kategori"
                                class="peer sr-only"
                            >
                            <span class="{{ $boxBase }} {{ $boxChecked }}" aria-hidden="true">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" class="text-white opacity-0 transition-opacity peer-checked:opacity-100">
                                    <path d="M5 12l5 5 9-10" />
                                </svg>
                            </span>
                            <span>{{ $cat->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Waktu --}}
            <div class="mt-6">
                <h2 class="font-display text-[15px] font-bold text-ink-900">Waktu</h2>
                <div class="mt-2.5 space-y-0.5">
                    @foreach ([
                        'hari-ini' => 'Hari ini',
                        'pekan-ini' => 'Minggu ini',
                        'bulan-ini' => 'Bulan ini',
                        'rentang' => 'Pilih tanggal',
                    ] as $value => $label)
                        <label class="{{ $rowLabel }}">
                            <input
                                type="radio"
                                name="waktu"
                                value="{{ $value }}"
                                wire:model.live="waktu"
                                class="peer sr-only"
                            >
                            <span class="{{ $radioBase }} {{ $radioChecked }}" aria-hidden="true"></span>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>

                {{-- Rentang tanggal muncul hanya saat "Pilih tanggal" aktif. --}}
                <div class="mt-2.5 grid grid-cols-2 gap-2" x-show="$wire.waktu === 'rentang'" x-cloak>
                    <div>
                        <label for="filter-dari" class="block text-xs font-semibold text-ink-600">Dari</label>
                        <input
                            id="filter-dari"
                            type="date"
                            name="dari"
                            wire:model.live="dari"
                            class="mt-1 h-10 w-full rounded-[10px] border-[1.5px] border-ink-200 bg-surface px-2 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                        >
                    </div>
                    <div>
                        <label for="filter-sampai" class="block text-xs font-semibold text-ink-600">Sampai</label>
                        <input
                            id="filter-sampai"
                            type="date"
                            name="sampai"
                            wire:model.live="sampai"
                            class="mt-1 h-10 w-full rounded-[10px] border-[1.5px] border-ink-200 bg-surface px-2 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                        >
                    </div>
                </div>
            </div>

            {{-- Harga --}}
            <div class="mt-6">
                <h2 class="font-display text-[15px] font-bold text-ink-900">Harga</h2>
                <div class="mt-2.5 space-y-0.5">
                    @foreach (['' => 'Semua', 'gratis' => 'Gratis', 'berbayar' => 'Berbayar'] as $value => $label)
                        <label class="{{ $rowLabel }}">
                            <input
                                type="radio"
                                name="harga"
                                value="{{ $value }}"
                                wire:model.live="harga"
                                class="peer sr-only"
                            >
                            <span class="{{ $radioBase }} {{ $radioChecked }}" aria-hidden="true"></span>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Format --}}
            <div class="mt-6">
                <h2 class="font-display text-[15px] font-bold text-ink-900">Format</h2>
                <div class="mt-2.5 space-y-0.5">
                    @foreach (['' => 'Semua', 'offline' => 'Offline', 'online' => 'Online', 'hybrid' => 'Hybrid'] as $value => $label)
                        <label class="{{ $rowLabel }}">
                            <input
                                type="radio"
                                name="format"
                                value="{{ $value }}"
                                wire:model.live="format"
                                class="peer sr-only"
                            >
                            <span class="{{ $radioBase }} {{ $radioChecked }}" aria-hidden="true"></span>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            {{-- Penyelenggara --}}
            <div class="mt-6">
                <label for="filter-org" class="font-display text-[15px] font-bold text-ink-900">Penyelenggara</label>
                <div class="relative mt-2.5">
                    <select
                        id="filter-org"
                        name="org"
                        wire:model.live="org"
                        class="h-11 w-full appearance-none rounded-[10px] border-[1.5px] border-ink-200 bg-surface pl-3 pr-9 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                    >
                        <option value="">Semua organisasi</option>
                        @foreach ($organizations as $orgItem)
                            <option value="{{ $orgItem->slug }}">{{ $orgItem->name }}</option>
                        @endforeach
                    </select>
                    <x-icon name="chevron-down" :size="16" class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-ink-400" />
                </div>
            </div>

            {{-- Sakelar --}}
            <div class="mt-6 space-y-3.5 border-t-[1.5px] border-ink-100 pt-5">
                @php
                    $toggle = 'relative h-[26px] w-[44px] shrink-0 rounded-full transition-colors duration-150';
                @endphp

                <div class="flex items-center justify-between gap-3">
                    <span id="label-skp" class="text-[15px] font-semibold text-ink-800">Hanya ber-SKP</span>
                    <button
                        type="button"
                        role="switch"
                        aria-checked="{{ $skp === '1' ? 'true' : 'false' }}"
                        aria-labelledby="label-skp"
                        wire:click="$set('skp', '{{ $skp === '1' ? '' : '1' }}')"
                        class="{{ $toggle }} {{ $skp === '1' ? 'bg-cobalt-500' : 'bg-ink-200' }}"
                    >
                        <span class="absolute top-[3px] h-5 w-5 rounded-full bg-surface transition-[left] duration-150 {{ $skp === '1' ? 'left-[21px]' : 'left-[3px]' }}"></span>
                    </button>
                </div>

                @auth
                    @if (auth()->user()->account_type === \App\Enums\AccountType::Umb)
                        <div class="flex items-center justify-between gap-3">
                            <span id="label-cocok" class="text-[15px] font-semibold text-ink-800">Cocok untukku</span>
                            <button
                                type="button"
                                role="switch"
                                aria-checked="{{ $cocok === '1' ? 'true' : 'false' }}"
                                aria-labelledby="label-cocok"
                                wire:click="$set('cocok', '{{ $cocok === '1' ? '' : '1' }}')"
                                class="{{ $toggle }} {{ $cocok === '1' ? 'bg-cobalt-500' : 'bg-ink-200' }}"
                            >
                                <span class="absolute top-[3px] h-5 w-5 rounded-full bg-surface transition-[left] duration-150 {{ $cocok === '1' ? 'left-[21px]' : 'left-[3px]' }}"></span>
                            </button>
                        </div>
                    @endif
                @endauth

                <div class="flex items-center justify-between gap-3">
                    <span id="label-arsip" class="text-[15px] font-semibold text-ink-800">Sertakan arsip</span>
                    <button
                        type="button"
                        role="switch"
                        aria-checked="{{ $arsip === '1' ? 'true' : 'false' }}"
                        aria-labelledby="label-arsip"
                        wire:click="$set('arsip', '{{ $arsip === '1' ? '' : '1' }}')"
                        class="{{ $toggle }} {{ $arsip === '1' ? 'bg-cobalt-500' : 'bg-ink-200' }}"
                    >
                        <span class="absolute top-[3px] h-5 w-5 rounded-full bg-surface transition-[left] duration-150 {{ $arsip === '1' ? 'left-[21px]' : 'left-[3px]' }}"></span>
                    </button>
                </div>
            </div>

            @if ($activeFilters !== [])
                <button
                    type="button"
                    wire:click="clearAllFilters"
                    class="mt-5 w-full rounded-[10px] border-[1.5px] border-ink-900 px-3 py-2 text-sm font-semibold text-ink-900 transition-colors duration-150 hover:bg-ink-100"
                >
                    Hapus semua filter
                </button>
            @endif
        </aside>

        {{-- Hasil --}}
        <div>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex flex-wrap items-center gap-2" role="region" aria-label="Filter aktif">
                    @foreach ($activeFilters as $filter)
                        <span class="inline-flex h-9 items-center gap-1.5 rounded-full bg-ink-900 pl-3.5 pr-1.5 text-sm font-semibold text-white">
                            <span>{{ $filter['label'] }}</span>
                            <button
                                type="button"
                                wire:click="clearFilter('{{ $filter['key'] }}')"
                                class="inline-flex h-6 w-6 items-center justify-center rounded-full text-white/80 transition-colors hover:bg-white/20 hover:text-white"
                                aria-label="Hapus {{ $filter['label'] }}"
                            >
                                <x-icon name="x" :size="13" />
                            </button>
                        </span>
                    @endforeach

                    @if ($activeFilters !== [])
                        <button
                            type="button"
                            wire:click="clearAllFilters"
                            class="ml-1 self-center text-sm font-semibold text-cobalt-600 underline underline-offset-2 hover:text-cobalt-700"
                        >
                            Hapus semua filter
                        </button>
                    @endif
                </div>

                <div class="relative shrink-0">
                    <label for="filter-urut" class="sr-only">Urutkan</label>
                    <select
                        id="filter-urut"
                        name="urut"
                        wire:model.live="urut"
                        class="h-10 w-[170px] appearance-none rounded-[10px] border-[1.5px] border-ink-900 bg-surface pl-3 pr-9 text-sm font-semibold text-ink-900 focus:border-cobalt-500 focus:outline-none"
                    >
                        <option value="terdekat">Terdekat</option>
                        <option value="terbaru">Terbaru</option>
                    </select>
                    <x-icon name="chevron-down" :size="15" class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-ink-500" />
                </div>
            </div>

            @if ($events->isEmpty())
                <div class="mt-6">
                    <x-empty-state
                        title="Tidak ada event yang cocok"
                        body="{{ $lastFilter ? 'Coba hapus filter ' . $lastFilter['simple_label'] . ' atau atur ulang pencarianmu.' : 'Belum ada acara yang tersedia saat ini.' }}"
                    >
                        <x-slot:action>
                            @if ($lastFilter)
                                <div class="flex flex-wrap items-center justify-center gap-3">
                                    <x-button type="button" wire:click="clearFilter('{{ $lastFilter['key'] }}')" variant="secondary">
                                        Hapus filter {{ $lastFilter['simple_label'] }}
                                    </x-button>
                                    <x-button type="button" wire:click="clearAllFilters" variant="ghost">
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
                <ul class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($events as $event)
                        <li wire:key="event-{{ $event->id }}">
                            <x-event-card :event="$event" />
                        </li>
                    @endforeach
                </ul>

                <div class="mt-10">
                    {{ $events->links('livewire.pagination') }}
                </div>
            @endif
        </div>
    </div>
</div>
