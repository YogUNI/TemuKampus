@extends('layouts.panel')

@section('title', 'Peserta — '.$event->title)
@section('context', $organization->name)

@section('content')
    <div class="mx-auto w-full max-w-[1200px] space-y-6">

        {{-- Navigasi & Breadcrumb --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-ink-500">
                <a href="{{ route('organizer.events.index') }}" class="transition hover:text-ink-900">
                    Acara Saya
                </a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('organizer.events.preview', $event) }}" class="max-w-[200px] truncate transition hover:text-ink-900 sm:max-w-[320px]">
                    {{ $event->title }}
                </a>
                <span aria-hidden="true">/</span>
                <span class="font-semibold text-ink-900">Peserta</span>
            </nav>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('organizer.registrations.checkin-list', $event) }}"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-control bg-mint-700 px-3.5 py-2 text-xs font-semibold text-white shadow-sticker transition hover:bg-mint-800 focus:outline-none focus:ring-2 focus:ring-mint-500 focus:ring-offset-2"
                    title="Buka Meja Check-in Kehadiran Digital (F-28)"
                >
                    <x-icon name="clipboard-check" :size="15" />
                    <span>Meja Check-in</span>
                </a>

                <a
                    href="{{ route('organizer.events.preview', $event) }}"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-control border-[1.5px] border-ink-300 bg-surface px-3.5 py-2 text-xs font-semibold text-ink-800 transition hover:bg-ink-100 focus:outline-none focus:ring-2 focus:ring-cobalt-500 focus:ring-offset-2"
                >
                    <x-icon name="eye" :size="15" />
                    <span>Pratinjau Acara</span>
                </a>

                @php
                    $pendingTotal = $counts['pending_verification'] + $counts['needs_revision'];
                @endphp
                @if ($pendingTotal > 0)
                    <a
                        href="{{ route('organizer.verification.index', $event) }}"
                        class="inline-flex min-h-11 items-center gap-2 rounded-control bg-amber-500 px-4 py-2 text-xs font-semibold text-white shadow-sticker transition hover:bg-amber-600 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2"
                    >
                        <x-icon name="clipboard-check" :size="16" />
                        <span>Antrean Verifikasi</span>
                        <span class="rounded-chip bg-white/25 px-1.5 py-0.5 text-[11px] font-bold text-white">
                            {{ $pendingTotal }}
                        </span>
                    </a>
                @endif
            </div>
        </div>

        {{-- Header Halaman --}}
        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="font-display text-2xl font-bold tracking-tight text-ink-900 sm:text-3xl">
                            Daftar Peserta
                        </h1>
                        <span class="rounded-chip border border-ink-300 bg-ink-100 px-2 py-0.5 text-xs font-semibold text-ink-800">
                            {{ $event->status->label() }}
                        </span>
                        <span class="rounded-chip border border-ink-200 bg-surface px-2 py-0.5 text-xs font-medium text-ink-600">
                            {{ $event->format->label() }}
                        </span>
                    </div>

                    <p class="text-sm font-medium text-ink-700">
                        {{ $event->title }}
                    </p>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 pt-1 text-xs text-ink-500">
                        <span class="inline-flex items-center gap-1">
                            <x-icon name="calendar" :size="14" class="text-ink-400" />
                            {{ $event->start_at->timezone('Asia/Jakarta')->translatedFormat('l, d M Y, H:i') }} WIB
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <x-icon name="users" :size="14" class="text-ink-400" />
                            Kuota terisi: <strong class="text-ink-800">{{ $counts['active'] }}</strong>
                            / {{ $event->quota ? $event->quota.' kursi' : 'Tanpa batas' }}
                        </span>
                    </div>
                </div>

                {{-- Tombol Ekspor (F-25, Step 9.6) --}}
                <div class="flex items-center gap-2" x-data="{ openExportMenu: false }">
                    <div class="relative inline-flex">
                        <a
                            href="{{ route('organizer.registrations.csv', array_merge(['event' => $event], request()->query())) }}"
                            class="inline-flex min-h-11 items-center gap-1.5 rounded-l-control border-[1.5px] border-r-0 border-ink-300 bg-surface px-3.5 py-2 text-xs font-semibold text-ink-800 transition hover:bg-ink-100 focus:outline-none focus:ring-2 focus:ring-cobalt-500 focus:ring-offset-2"
                            title="Unduh data peserta dalam format CSV aman (UTF-8 BOM, chunked, anti-formula injection)"
                        >
                            <x-icon name="download" :size="15" />
                            <span>Ekspor CSV</span>
                            @if (request('status') && request('status') !== 'all' && request('status') !== 'semua')
                                <span class="rounded bg-ink-100 px-1.5 py-0.5 text-[10px] text-ink-600">
                                    {{ ucfirst((string) request('status')) }}
                                </span>
                            @else
                                <span class="rounded bg-mint-50 px-1.5 py-0.5 text-[10px] font-bold text-mint-700">
                                    {{ request('status') === 'semua' || request('status') === 'all' ? 'Semua Status' : 'Terkonfirmasi' }}
                                </span>
                            @endif
                        </a>

                        <button
                            type="button"
                            @click="openExportMenu = !openExportMenu"
                            @keydown.escape.window="openExportMenu = false"
                            class="inline-flex min-h-11 items-center justify-center rounded-r-control border-[1.5px] border-ink-300 bg-surface px-2.5 py-2 text-ink-700 transition hover:bg-ink-100 focus:outline-none focus:ring-2 focus:ring-cobalt-500 focus:ring-offset-2"
                            title="Pilihan ekspor CSV lainnya"
                            aria-haspopup="true"
                            :aria-expanded="openExportMenu.toString()"
                        >
                            <x-icon name="chevron-down" :size="14" />
                            <span class="sr-only">Pilihan ekspor CSV lainnya</span>
                        </button>

                        {{-- Dropdown Menu Pilihan Ekspor --}}
                        <div
                            x-show="openExportMenu"
                            x-cloak
                            @click.outside="openExportMenu = false"
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            class="absolute right-0 top-full z-20 mt-1.5 w-64 rounded-control border-[1.5px] border-ink-200 bg-surface p-1.5 shadow-float"
                        >
                            <div class="px-2.5 py-1.5 text-[11px] font-bold uppercase tracking-wider text-ink-400">
                                Opsi Ekspor CSV (F-25)
                            </div>

                            <a
                                href="{{ route('organizer.registrations.csv', ['event' => $event, 'status' => 'confirmed']) }}"
                                class="flex items-center justify-between rounded-control px-2.5 py-2 text-xs font-medium text-ink-800 transition hover:bg-ink-100"
                            >
                                <span class="flex items-center gap-2">
                                    <x-icon name="check" :size="14" class="text-mint-600" />
                                    <span>Hanya Terkonfirmasi (Default)</span>
                                </span>
                                <span class="rounded bg-mint-50 px-1.5 py-0.5 text-[10px] font-semibold text-mint-700">
                                    {{ $counts['confirmed'] }}
                                </span>
                            </a>

                            <a
                                href="{{ route('organizer.registrations.csv', array_merge(['event' => $event], request()->query())) }}"
                                class="flex items-center justify-between rounded-control px-2.5 py-2 text-xs font-medium text-ink-800 transition hover:bg-ink-100"
                            >
                                <span class="flex items-center gap-2">
                                    <x-icon name="filter" :size="14" class="text-cobalt-600" />
                                    <span>Sesuai Filter Saat Ini</span>
                                </span>
                            </a>

                            <a
                                href="{{ route('organizer.registrations.csv', ['event' => $event, 'status' => 'semua']) }}"
                                class="flex items-center justify-between rounded-control px-2.5 py-2 text-xs font-medium text-ink-800 transition hover:bg-ink-100"
                            >
                                <span class="flex items-center gap-2">
                                    <x-icon name="users" :size="14" class="text-ink-600" />
                                    <span>Semua Status Pendaftaran</span>
                                </span>
                                <span class="rounded bg-ink-100 px-1.5 py-0.5 text-[10px] font-semibold text-ink-700">
                                    {{ $counts['all'] }}
                                </span>
                            </a>
                        </div>
                    </div>

                    {{-- Tombol Cetak Daftar Hadir PDF (F-27, Step 9.7) --}}
                    <a
                        href="{{ route('organizer.registrations.sheet', $event) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-control border-[1.5px] border-ink-300 bg-surface px-3.5 py-2 text-xs font-semibold text-ink-800 transition hover:bg-ink-100 focus:outline-none focus:ring-2 focus:ring-cobalt-500 focus:ring-offset-2"
                        title="Buka / Cetak lembar daftar hadir peserta terkonfirmasi (format PDF A4)"
                    >
                        <x-icon name="printer" :size="15" />
                        <span>Daftar Hadir (PDF)</span>
                    </a>

                    {{-- Tombol Meja Check-in Digital (F-28, Step 9.8) --}}
                    <a
                        href="{{ route('organizer.registrations.checkin-list', $event) }}"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-control bg-mint-700 px-3.5 py-2 text-xs font-semibold text-white shadow-sticker transition hover:bg-mint-800 focus:outline-none focus:ring-2 focus:ring-mint-500 focus:ring-offset-2"
                        title="Buka Meja Check-in Kehadiran Digital Peserta (F-28)"
                    >
                        <x-icon name="clipboard-check" :size="15" />
                        <span>Meja Check-in</span>
                    </a>
                </div>
            </div>
        </div>

        {{-- Ringkasan Jumlah per Status (F-25) --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            <x-stat
                label="Pendaftar Aktif"
                :value="$counts['active']"
                hint="Dihitung kuota"
                icon="users"
                tone="highlight"
            />
            <x-stat
                label="Menunggu Verifikasi"
                :value="$counts['pending_verification']"
                hint="Perlu ditinjau"
                icon="clock"
            />
            <x-stat
                label="Perlu Revisi"
                :value="$counts['needs_revision']"
                hint="Menunggu peserta"
                icon="triangle-alert"
            />
            <x-stat
                label="Terkonfirmasi"
                :value="$counts['confirmed']"
                hint="Peserta sah"
                icon="check"
            />
            <x-stat
                label="Ditolak"
                :value="$counts['rejected']"
                hint="Final / gugur"
                icon="x"
                tone="muted"
            />
            <x-stat
                label="Dibatalkan"
                :value="$counts['cancelled']"
                hint="Batal pendaftar"
                icon="ban"
                tone="muted"
            />
        </div>

        {{-- Filter Status Cepat (Tabs) --}}
        @php
            $statusTabs = [
                'semua_aktif' => ['label' => 'Semua Aktif', 'count' => $counts['active']],
                'pending_verification' => ['label' => 'Menunggu Verifikasi', 'count' => $counts['pending_verification']],
                'needs_revision' => ['label' => 'Perlu Revisi', 'count' => $counts['needs_revision']],
                'confirmed' => ['label' => 'Terkonfirmasi', 'count' => $counts['confirmed']],
                'rejected' => ['label' => 'Ditolak', 'count' => $counts['rejected']],
                'cancelled' => ['label' => 'Dibatalkan', 'count' => $counts['cancelled']],
                'semua' => ['label' => 'Semua Status', 'count' => $counts['all']],
            ];
        @endphp

        <div class="flex flex-wrap items-center gap-2 border-b border-ink-100 pb-2">
            @foreach ($statusTabs as $tabKey => $tabData)
                @php
                    $isActive = $status === $tabKey;
                    $url = route('organizer.registrations.index', [
                        'event' => $event,
                        'status' => $tabKey === 'semua_aktif' ? null : $tabKey,
                        'q' => $search ?: null,
                        'sort' => $sort !== 'waktu_desc' ? $sort : null,
                    ]);
                @endphp
                <a
                    href="{{ $url }}"
                    class="inline-flex min-h-11 items-center gap-2 rounded-control px-3.5 py-1.5 text-xs font-semibold transition {{ $isActive ? 'bg-ink-900 text-white shadow-sticker' : 'border border-ink-200 bg-surface text-ink-700 hover:bg-ink-100' }}"
                >
                    <span>{{ $tabData['label'] }}</span>
                    <span class="rounded-chip px-1.5 py-0.2 text-[11px] {{ $isActive ? 'bg-white/20 text-white' : 'bg-ink-100 text-ink-600' }}">
                        {{ $tabData['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        {{-- Toolbar Pencarian dan Pengurutan --}}
        <form method="GET" action="{{ route('organizer.registrations.index', $event) }}" class="flex flex-wrap items-center gap-3">
            @if ($status !== 'semua_aktif')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif

            {{-- Input Pencarian Nama / NIM --}}
            <div class="relative min-w-[240px] flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-ink-400">
                    <x-icon name="search" :size="16" />
                </span>
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama, NIM, atau tiket..."
                    aria-label="Cari nama atau NIM pendaftar"
                    class="min-h-11 w-full rounded-control border-[1.5px] border-ink-300 bg-surface pl-9 pr-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-cobalt-500 focus:outline-none"
                >
            </div>

            {{-- Dropdown Pengurutan (F-25: urut nama/NIM/waktu) --}}
            <div class="w-full sm:w-auto">
                <select
                    name="sort"
                    aria-label="Urutkan daftar pendaftar"
                    onchange="this.form.submit()"
                    class="min-h-11 w-full rounded-control border-[1.5px] border-ink-300 bg-surface px-3 py-2 text-sm text-ink-800 focus:border-cobalt-500 focus:outline-none sm:w-52"
                >
                    <option value="waktu_desc" @selected($sort === 'waktu_desc')>Waktu daftar (Terbaru)</option>
                    <option value="waktu_asc" @selected($sort === 'waktu_asc')>Waktu daftar (Terlama)</option>
                    <option value="nama_asc" @selected($sort === 'nama_asc')>Nama peserta (A – Z)</option>
                    <option value="nama_desc" @selected($sort === 'nama_desc')>Nama peserta (Z – A)</option>
                    <option value="nim_asc" @selected($sort === 'nim_asc')>NIM (Terkecil)</option>
                    <option value="nim_desc" @selected($sort === 'nim_desc')>NIM (Terbesar)</option>
                </select>
            </div>

            <button
                type="submit"
                class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-control bg-ink-900 px-4 py-2 text-xs font-semibold text-white transition hover:bg-ink-800 focus:outline-none focus:ring-2 focus:ring-ink-900 focus:ring-offset-2"
            >
                <x-icon name="search" :size="14" />
                <span>Cari</span>
            </button>

            @if ($search !== '' || $status !== 'semua_aktif' || $sort !== 'waktu_desc')
                <a
                    href="{{ route('organizer.registrations.index', $event) }}"
                    class="inline-flex min-h-11 items-center justify-center gap-1 rounded-control border border-ink-300 bg-surface px-3 py-2 text-xs font-medium text-ink-600 transition hover:bg-ink-100"
                >
                    <x-icon name="rotate-ccw" :size="13" />
                    <span>Reset</span>
                </a>
            @endif
        </form>

        {{-- Tabel Pendaftar (F-25) --}}
        <div>
            <x-table
                :columns="[
                    ['label' => 'No'],
                    ['label' => 'Nama'],
                    ['label' => 'NIM'],
                    ['label' => 'Prodi / Angkatan'],
                    ['label' => 'WhatsApp'],
                    ['label' => 'Status'],
                    ['label' => 'Nominal', 'align' => 'right'],
                    ['label' => 'Waktu Daftar'],
                    ['label' => 'Aksi', 'align' => 'right'],
                ]"
                caption="Daftar peserta {{ $event->title }}"
            >
                @forelse ($registrations as $registration)
                    <tr>
                        {{-- No --}}
                        <x-td label="No">
                            <span class="text-xs font-semibold text-ink-500">
                                {{ $registrations->firstItem() + $loop->index }}
                            </span>
                        </x-td>

                        {{-- Nama --}}
                        <x-td label="Nama">
                            <div class="space-y-0.5">
                                <span class="font-medium text-ink-900">
                                    {{ $registration->user->name }}
                                </span>
                                <span class="block text-xs text-ink-500">
                                    {{ $registration->user->email }}
                                </span>
                                @if ($registration->status === \App\Enums\RegistrationStatus::Confirmed)
                                    <span class="inline-block font-mono text-[11px] font-semibold text-mint-700">
                                        {{ $registration->ticket_code }}
                                    </span>
                                @endif
                            </div>
                        </x-td>

                        {{-- NIM (- untuk eksternal) --}}
                        <x-td label="NIM">
                            @if ($registration->user->nim)
                                <span class="font-mono text-xs font-semibold text-ink-800">
                                    {{ $registration->user->nim }}
                                </span>
                            @else
                                <span class="text-xs text-ink-400">-</span>
                            @endif
                        </x-td>

                        {{-- Prodi / Angkatan (eksternal: nama institusi) --}}
                        <x-td label="Prodi / Angkatan">
                            @if ($registration->user->isUmbStudent())
                                <span class="text-xs font-medium text-ink-800">
                                    {{ $registration->user->studyProgram?->name ?? 'UMB' }}
                                </span>
                                <span class="block text-[11px] text-ink-500">
                                    Angkatan {{ $registration->user->cohort_year ?? '-' }}
                                </span>
                            @else
                                <span class="text-xs font-medium text-ink-800">
                                    {{ $registration->user->institution_name ?: 'Peserta Umum' }}
                                </span>
                                <span class="block text-[11px] text-ink-500">
                                    Eksternal
                                </span>
                            @endif
                        </x-td>

                        {{-- WhatsApp (tautan wa.me/<nomor>) --}}
                        <x-td label="WhatsApp">
                            @php
                                $waUrl = \App\Support\Phone::waUrl($registration->user->phone);
                            @endphp
                            @if ($waUrl)
                                <a
                                    href="{{ $waUrl }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex items-center gap-1 text-xs font-semibold text-mint-700 transition hover:text-mint-800 hover:underline"
                                    title="Hubungi lewat WhatsApp (buka di tab baru)"
                                >
                                    <x-icon name="message-circle" :size="14" class="text-mint-600" />
                                    <span>{{ $registration->user->phone }}</span>
                                </a>
                            @else
                                <span class="text-xs text-ink-400">-</span>
                            @endif
                        </x-td>

                        {{-- Status (x-status-pill) --}}
                        <x-td label="Status">
                            <div class="space-y-1">
                                <x-status-pill :status="$registration->status" />
                                @if ($registration->isCheckedIn())
                                    <div>
                                        <span class="inline-flex items-center gap-1 rounded border border-mint-300 bg-mint-50 px-1.5 py-0.5 text-[10px] font-bold text-mint-800" title="Check-in pada {{ $registration->checked_in_at?->timezone('Asia/Jakarta')->format('H:i') }} WIB">
                                            <x-icon name="check-check" :size="11" class="text-mint-700" />
                                            <span>Hadir</span>
                                        </span>
                                    </div>
                                @endif
                                @if ($registration->payment_proof_hash && isset($duplicateHashes[$registration->payment_proof_hash]))
                                    <div>
                                        <span class="inline-flex items-center gap-1 rounded border border-danger-300 bg-danger-50 px-1.5 py-0.5 text-[10px] font-bold text-danger-700" title="Checksum berkas bukti terdeteksi duplikat dengan pendaftaran lain (BR-22)">
                                            <x-icon name="triangle-alert" :size="11" class="text-danger-600" />
                                            <span>Hash Duplikat</span>
                                        </span>
                                    </div>
                                @endif
                            </div>
                        </x-td>

                        {{-- Nominal (amount_due) --}}
                        <x-td label="Nominal" align="right">
                            <span class="font-mono text-xs font-semibold text-ink-900">
                                {{ \App\Support\Rupiah::format($registration->amount_due) }}
                            </span>
                            @if ($registration->unique_code)
                                <span class="block font-mono text-[11px] text-ink-500">
                                    +{{ $registration->unique_code }}
                                </span>
                            @endif
                        </x-td>

                        {{-- Waktu daftar (WIB) --}}
                        <x-td label="Waktu Daftar">
                            <span class="text-xs text-ink-700">
                                {{ $registration->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB
                            </span>
                        </x-td>

                        {{-- Aksi Cepat --}}
                        <x-td label="Aksi" align="right">
                            <div class="flex items-center justify-end gap-1.5">
                                @if ($registration->payment_proof_path)
                                    <a
                                        href="{{ route('organizer.registrations.proof', $registration) }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex min-h-9 items-center gap-1 rounded-control border border-ink-300 bg-surface px-2.5 py-1 text-xs font-semibold text-ink-800 transition hover:bg-ink-100"
                                        title="Buka Berkas Bukti Bayar di Tab Baru"
                                    >
                                        <x-icon name="eye" :size="13" />
                                        <span>Bukti</span>
                                    </a>
                                @endif

                                @if ($registration->status === \App\Enums\RegistrationStatus::Confirmed)
                                    <a
                                        href="{{ route('tickets.show', $registration->ticket_code) }}"
                                        target="_blank"
                                        class="inline-flex min-h-9 items-center gap-1 rounded-control border border-ink-300 bg-surface px-2.5 py-1 text-xs font-semibold text-ink-800 transition hover:bg-ink-100"
                                        title="Buka Halaman Tiket Peserta"
                                    >
                                        <x-icon name="ticket" :size="13" />
                                        <span>Tiket</span>
                                    </a>
                                @elseif ($registration->status === \App\Enums\RegistrationStatus::PendingVerification || $registration->status === \App\Enums\RegistrationStatus::NeedsRevision)
                                    <a
                                        href="{{ route('organizer.verification.index', ['event' => $event, 'selected' => $registration->id]) }}"
                                        class="inline-flex min-h-9 items-center gap-1 rounded-control border border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 transition hover:bg-amber-100"
                                        title="Tinjau Pembayaran di Antrean Verifikasi"
                                    >
                                        <x-icon name="check-circle" :size="13" />
                                        <span>Verifikasi</span>
                                    </a>
                                @else
                                    <span class="text-xs text-ink-400">-</span>
                                @endif
                            </div>
                        </x-td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="p-8">
                            <x-empty-state
                                title="Tidak ada pendaftar yang cocok"
                                body="Tidak ditemukan data pendaftar untuk kriteria filter atau kata kunci pencarian yang dipilih."
                            >
                                @slot('action')
                                    @if ($search !== '' || $status !== 'semua_aktif' || $sort !== 'waktu_desc')
                                        <a
                                            href="{{ route('organizer.registrations.index', $event) }}"
                                            class="inline-flex min-h-11 items-center gap-1.5 rounded-control bg-ink-900 px-4 py-2 text-xs font-semibold text-white transition hover:bg-ink-800"
                                        >
                                            <x-icon name="rotate-ccw" :size="14" />
                                            <span>Tampilkan Semua Pendaftar Aktif</span>
                                        </a>
                                    @endif
                                @endslot
                            </x-empty-state>
                        </td>
                    </tr>
                @endforelse
            </x-table>

            {{-- Paginasi --}}
            <div class="mt-4">
                <x-pagination :paginator="$registrations" />
            </div>
        </div>

    </div>
@endsection

