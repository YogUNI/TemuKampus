@extends('layouts.panel')

@section('title', 'Moderasi Acara')
@section('context', 'Superadmin')

@section('content')
<div
    class="space-y-6"
    x-data="{
        hideModalOpen: false,
        unhideModalOpen: false,
        activeEventId: null,
        activeEventTitle: '',
        reason: '',
        openHideModal(id, title) {
            this.activeEventId = id;
            this.activeEventTitle = title;
            this.reason = '';
            this.hideModalOpen = true;
            this.$nextTick(() => {
                const el = document.getElementById('hide-reason-textarea');
                if (el) el.focus();
            });
        },
        openUnhideModal(id, title) {
            this.activeEventId = id;
            this.activeEventTitle = title;
            this.unhideModalOpen = true;
        },
        applyTemplate(text) {
            this.reason = text;
        }
    }"
    x-on:keydown.escape.window="hideModalOpen = false; unhideModalOpen = false"
>
    {{-- Header Halaman --}}
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold tracking-tight text-ink-900 sm:text-3xl">
                Moderasi Acara
            </h1>
            <p class="mt-1 text-sm text-ink-600">
                Kelola status visibilitas acara kampus. Sembunyikan acara yang melanggar ketentuan (BR-15).
            </p>
        </div>
    </div>

    {{-- Pesan Status Flash --}}
    @if (session('status'))
        <div role="status" class="flex items-start gap-3 rounded-control border-[1.5px] border-mint-500 bg-mint-50 p-4 text-sm text-mint-900 shadow-sticker">
            <x-icon name="check" :size="18" class="mt-0.5 shrink-0 text-mint-700" />
            <p class="font-medium">{{ session('status') }}</p>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="flex items-start gap-3 rounded-control border-[1.5px] border-danger-500 bg-danger-50 p-4 text-sm text-danger-900 shadow-sticker">
            <x-icon name="triangle-alert" :size="18" class="mt-0.5 shrink-0 text-danger-700" />
            <div>
                <p class="font-semibold">Terjadi kendala saat memproses moderasi:</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- Kartu Statistik Ringkasan --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:gap-4">
        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4 shadow-card">
            <div class="flex items-center justify-between text-xs font-semibold text-ink-500">
                <span>Total Acara</span>
                <x-icon name="calendar" :size="16" class="text-ink-400" />
            </div>
            <p class="mt-2 font-display text-2xl font-bold text-ink-900">{{ number_format($counts['total'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-ink-500">Seluruh acara di platform</p>
        </div>

        <div class="rounded-card border-[1.5px] border-danger-300 bg-danger-50/50 p-4 shadow-card">
            <div class="flex items-center justify-between text-xs font-semibold text-danger-700">
                <span>Tersembunyi</span>
                <x-icon name="eye-off" :size="16" class="text-danger-600" />
            </div>
            <p class="mt-2 font-display text-2xl font-bold text-danger-700">{{ number_format($counts['hidden'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-danger-600">Disembunyikan superadmin (BR-15)</p>
        </div>

        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4 shadow-card">
            <div class="flex items-center justify-between text-xs font-semibold text-ink-500">
                <span>Acara Terbit</span>
                <x-icon name="globe" :size="16" class="text-mint-600" />
            </div>
            <p class="mt-2 font-display text-2xl font-bold text-ink-900">{{ number_format($counts['published'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-ink-500">Status tayang ke publik</p>
        </div>

        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4 shadow-card">
            <div class="flex items-center justify-between text-xs font-semibold text-ink-500">
                <span>Draf & Dibatalkan</span>
                <x-icon name="file-text" :size="16" class="text-ink-400" />
            </div>
            <p class="mt-2 font-display text-2xl font-bold text-ink-900">{{ number_format($counts['draft'] + $counts['cancelled'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-ink-500">{{ $counts['draft'] }} draf, {{ $counts['cancelled'] }} batal</p>
        </div>
    </div>

    {{-- Filter & Pencarian Bar --}}
    <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4 shadow-card">
        <form method="GET" action="{{ route('admin.events.index') }}" class="flex flex-col gap-3 lg:flex-row lg:items-center">
            {{-- Input Pencarian --}}
            <div class="relative min-w-[240px] flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-ink-400">
                    <x-icon name="search" :size="16" />
                </span>
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari judul acara atau nama organisasi penyelenggara..."
                    aria-label="Cari judul acara atau organisasi"
                    class="min-h-11 w-full rounded-control border-[1.5px] border-ink-300 bg-surface pl-9 pr-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-cobalt-500 focus:outline-none"
                >
            </div>

            {{-- Filter Visibilitas --}}
            <div class="w-full sm:w-auto">
                <select
                    name="visibility"
                    aria-label="Filter status visibilitas"
                    class="min-h-11 w-full rounded-control border-[1.5px] border-ink-300 bg-surface px-3 py-2 text-sm text-ink-800 focus:border-cobalt-500 focus:outline-none sm:w-44"
                >
                    <option value="all" @selected($visibility === 'all')>Semua Visibilitas</option>
                    <option value="hidden" @selected($visibility === 'hidden')>Hanya Tersembunyi</option>
                    <option value="visible" @selected($visibility === 'visible')>Hanya Tayang</option>
                </select>
            </div>

            {{-- Filter Status Publikasi --}}
            <div class="w-full sm:w-auto">
                <select
                    name="status"
                    aria-label="Filter status acara"
                    class="min-h-11 w-full rounded-control border-[1.5px] border-ink-300 bg-surface px-3 py-2 text-sm text-ink-800 focus:border-cobalt-500 focus:outline-none sm:w-44"
                >
                    <option value="all" @selected($status === 'all')>Semua Status</option>
                    <option value="published" @selected($status === 'published')>Terbit</option>
                    <option value="draft" @selected($status === 'draft')>Draf</option>
                    <option value="cancelled" @selected($status === 'cancelled')>Dibatalkan</option>
                </select>
            </div>

            {{-- Tombol Terapkan & Reset --}}
            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="inline-flex min-h-11 items-center justify-center rounded-control bg-cobalt-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-cobalt-600 focus:outline-none focus:ring-2 focus:ring-cobalt-500"
                >
                    Terapkan
                </button>
                @if ($search !== '' || $status !== 'all' || $visibility !== 'all')
                    <a
                        href="{{ route('admin.events.index') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-3 py-2 text-sm font-semibold text-ink-700 hover:bg-ink-100"
                        title="Reset filter"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Daftar Acara Tabel / Kartu --}}
    @if ($events->isEmpty())
        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-12 text-center shadow-card">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-surface-100 text-ink-400">
                <x-icon name="calendar-off" :size="24" />
            </div>
            <h3 class="mt-4 font-heading text-base font-bold text-ink-900">
                Tidak ada acara ditemukan
            </h3>
            <p class="mt-1 text-sm text-ink-500">
                {{ $search !== '' || $status !== 'all' || $visibility !== 'all' ? 'Coba ubah kata kunci pencarian atau sesuaikan filter yang digunakan.' : 'Belum ada acara yang tersimpan di sistem.' }}
            </p>
        </div>
    @else
        <div class="overflow-hidden rounded-card border-[1.5px] border-ink-200 bg-surface shadow-card">
            {{-- Tabel Desktop --}}
            <div class="hidden overflow-x-auto lg:block">
                <table class="min-w-full divide-y divide-ink-200 text-left text-sm">
                    <thead class="bg-surface-100 text-xs font-semibold uppercase tracking-wider text-ink-500">
                        <tr>
                            <th scope="col" class="px-6 py-3.5">Acara</th>
                            <th scope="col" class="px-6 py-3.5">Penyelenggara</th>
                            <th scope="col" class="px-6 py-3.5">Pelaksanaan</th>
                            <th scope="col" class="px-6 py-3.5">Status</th>
                            <th scope="col" class="px-6 py-3.5">Visibilitas</th>
                            <th scope="col" class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-200 bg-surface">
                        @foreach ($events as $event)
                            <tr class="transition-colors hover:bg-surface-100/60 {{ $event->hidden_at ? 'bg-danger-50/20' : '' }}">
                                {{-- Kolom Acara --}}
                                <td class="px-6 py-4">
                                    <div class="max-w-xs space-y-1">
                                        <div class="font-semibold text-ink-900 line-clamp-2">
                                            {{ $event->title }}
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1.5 text-xs text-ink-500">
                                            <span class="rounded bg-surface-200 px-1.5 py-0.5 text-[11px] font-medium text-ink-700">
                                                {{ $event->category?->name ?? 'Tanpa Kategori' }}
                                            </span>
                                            <span class="capitalize">{{ $event->format->value }}</span>
                                            <span>({{ $event->registrations_count }} peserta)</span>
                                        </div>
                                    </div>
                                </td>

                                {{-- Kolom Penyelenggara --}}
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-ink-900">
                                        {{ $event->organization->name }}
                                    </div>
                                    <div class="text-xs text-ink-500">
                                        {{ $event->organization->type->value ?? 'Ormawa' }}
                                    </div>
                                </td>

                                {{-- Kolom Pelaksanaan --}}
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-ink-600">
                                    @if ($event->start_at)
                                        <div class="font-medium text-ink-900">
                                            {{ $event->start_at->translatedFormat('d M Y') }}
                                        </div>
                                        <div>
                                            {{ $event->start_at->format('H:i') }} WIB
                                        </div>
                                    @else
                                        <span class="italic text-ink-400">Belum diatur</span>
                                    @endif
                                </td>

                                {{-- Kolom Status --}}
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if ($event->status === \App\Enums\EventStatus::Published)
                                        <x-badge tone="mint" icon="check">Terbit</x-badge>
                                    @elseif ($event->status === \App\Enums\EventStatus::Draft)
                                        <x-badge tone="amber" icon="clock">Draf</x-badge>
                                    @else
                                        <x-badge tone="neutral" icon="circle-x">Dibatalkan</x-badge>
                                    @endif
                                </td>

                                {{-- Kolom Visibilitas --}}
                                <td class="px-6 py-4">
                                    @if ($event->hidden_at)
                                        <div class="space-y-1">
                                            <x-badge tone="danger" icon="eye-off">Tersembunyi</x-badge>
                                            <p class="text-[11px] text-danger-700 line-clamp-2" title="{{ $event->hidden_reason }}">
                                                {{ $event->hidden_reason }}
                                            </p>
                                            <p class="text-[10px] text-ink-400">
                                                {{ $event->hidden_at->translatedFormat('d M Y, H:i') }} WIB
                                            </p>
                                        </div>
                                    @else
                                        <x-badge tone="mint" icon="eye">Tayang</x-badge>
                                    @endif
                                </td>

                                {{-- Kolom Aksi --}}
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        @if (! ($event->isCancelled() && $event->registrations()->active()->doesntExist()))
                                            <a
                                            href="{{ route('events.show', $event->slug) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-3 py-1.5 text-xs font-semibold text-ink-800 shadow-sticker transition hover:bg-surface-100"
                                            title="Lihat halaman acara publik"
                                        >
                                            <x-icon name="external-link" :size="14" class="mr-1 text-ink-500" />
                                            Lihat
                                            </a>
                                        @endif

                                        @if ($event->hidden_at)
                                            <button
                                                type="button"
                                                x-on:click="openUnhideModal({{ $event->id }}, '{{ addslashes($event->title) }}')"
                                                class="inline-flex min-h-11 items-center justify-center rounded-control border-[1.5px] border-mint-600 bg-mint-50 px-3 py-1.5 text-xs font-semibold text-mint-800 shadow-sticker transition hover:bg-mint-100"
                                            >
                                                <x-icon name="eye" :size="14" class="mr-1 text-mint-700" />
                                                Tampilkan
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                x-on:click="openHideModal({{ $event->id }}, '{{ addslashes($event->title) }}')"
                                                class="inline-flex min-h-11 items-center justify-center rounded-control border-[1.5px] border-danger-500 bg-danger-50 px-3 py-1.5 text-xs font-semibold text-danger-800 shadow-sticker transition hover:bg-danger-100"
                                            >
                                                <x-icon name="eye-off" :size="14" class="mr-1 text-danger-700" />
                                                Sembunyikan
                                            </button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- Kartu Mobile & Tablet --}}
            <div class="divide-y divide-ink-200 lg:hidden">
                @foreach ($events as $event)
                    <div class="p-4 space-y-3 {{ $event->hidden_at ? 'bg-danger-50/20' : '' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="space-y-0.5">
                                <h4 class="font-bold text-ink-900 leading-snug">{{ $event->title }}</h4>
                                <p class="text-xs text-ink-500">{{ $event->organization->name }}</p>
                            </div>
                            <div>
                                @if ($event->hidden_at)
                                    <x-badge tone="danger" icon="eye-off">Tersembunyi</x-badge>
                                @elseif ($event->status === \App\Enums\EventStatus::Published)
                                    <x-badge tone="mint">Terbit</x-badge>
                                @elseif ($event->status === \App\Enums\EventStatus::Draft)
                                    <x-badge tone="amber">Draf</x-badge>
                                @else
                                    <x-badge tone="neutral">Batal</x-badge>
                                @endif
                            </div>
                        </div>

                        @if ($event->hidden_at)
                            <div class="rounded-control border border-danger-300 bg-danger-50 p-2.5 text-xs text-danger-900">
                                <p class="font-semibold text-danger-800">Alasan disembunyikan:</p>
                                <p class="mt-0.5">{{ $event->hidden_reason }}</p>
                                <p class="mt-1 text-[10px] text-danger-600">{{ $event->hidden_at->translatedFormat('d M Y, H:i') }} WIB</p>
                            </div>
                        @endif

                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-ink-600">
                            <div>
                                @if ($event->start_at)
                                    <span>{{ $event->start_at->translatedFormat('d M Y, H:i') }} WIB</span>
                                @else
                                    <span class="italic text-ink-400">Jadwal belum diatur</span>
                                @endif
                                <span class="capitalize ml-1">({{ $event->format->value }})</span>
                            </div>
                            <span class="font-medium text-ink-700">{{ $event->registrations_count }} pendaftar</span>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-ink-100">
                            @if (! ($event->isCancelled() && $event->registrations()->active()->doesntExist()))
                                <a
                                href="{{ route('events.show', $event->slug) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-3 py-1.5 text-xs font-semibold text-ink-800 shadow-sticker"
                            >
                                <x-icon name="external-link" :size="14" class="mr-1 text-ink-500" />
                                Pratinjau
                                </a>
                            @endif

                            @if ($event->hidden_at)
                                <button
                                    type="button"
                                    x-on:click="openUnhideModal({{ $event->id }}, '{{ addslashes($event->title) }}')"
                                    class="inline-flex min-h-11 items-center justify-center rounded-control border-[1.5px] border-mint-600 bg-mint-50 px-3 py-1.5 text-xs font-semibold text-mint-800 shadow-sticker"
                                >
                                    <x-icon name="eye" :size="14" class="mr-1 text-mint-700" />
                                    Tampilkan
                                </button>
                            @else
                                <button
                                    type="button"
                                    x-on:click="openHideModal({{ $event->id }}, '{{ addslashes($event->title) }}')"
                                    class="inline-flex min-h-11 items-center justify-center rounded-control border-[1.5px] border-danger-500 bg-danger-50 px-3 py-1.5 text-xs font-semibold text-danger-800 shadow-sticker"
                                >
                                    <x-icon name="eye-off" :size="14" class="mr-1 text-danger-700" />
                                    Sembunyikan
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Paginasi --}}
            @if ($events->hasPages())
                <div class="border-t border-ink-200 p-4">
                    {{ $events->links() }}
                </div>
            @endif
        </div>
    @endif

    {{-- Modal Sembunyikan Acara (Hide) --}}
    <div
        x-show="hideModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="hide-modal-title"
    >
        {{-- Backdrop --}}
        <div
            x-show="hideModalOpen"
            x-transition.opacity
            class="fixed inset-0 bg-ink-900/60"
            x-on:click="hideModalOpen = false"
            aria-hidden="true"
        ></div>

        {{-- Dialog Box --}}
        <div class="flex min-h-full items-center justify-center p-4">
            <div
                x-show="hideModalOpen"
                x-transition
                class="relative w-full max-w-lg rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-modal"
            >
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-danger-100 text-danger-700">
                            <x-icon name="eye-off" :size="20" />
                        </div>
                        <div>
                            <h3 id="hide-modal-title" class="font-heading text-lg font-bold text-ink-900">
                                Sembunyikan Acara
                            </h3>
                            <p class="text-xs text-ink-500">
                                Acara akan langsung ditarik dari publik (BR-15).
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        x-on:click="hideModalOpen = false"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-control text-ink-500 hover:bg-ink-100 hover:text-ink-700"
                        aria-label="Tutup dialog"
                    >
                        <x-icon name="x" :size="18" />
                    </button>
                </div>

                {{-- Konteks Acara --}}
                <div class="mt-4 rounded-control border border-ink-200 bg-surface-100 p-3">
                    <span class="text-xs font-semibold text-ink-500 uppercase tracking-wide">Acara yang dimoderasi</span>
                    <p class="mt-0.5 text-sm font-bold text-ink-900" x-text="activeEventTitle"></p>
                </div>

                <form
                    method="POST"
                    x-bind:action="'{{ url('/admin/acara') }}/' + activeEventId + '/sembunyikan'"
                    class="mt-4 space-y-4"
                >
                    @csrf

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="hide-reason-textarea" class="block text-sm font-semibold text-ink-900">
                                Alasan Sembunyikan <span class="text-danger-600">*</span>
                            </label>
                            <span
                                class="text-xs"
                                x-bind:class="reason.length < 10 || reason.length > 500 ? 'text-danger-600 font-semibold' : 'text-ink-500'"
                                x-text="reason.length + '/500 karakter (min. 10)'"
                            ></span>
                        </div>

                        <textarea
                            id="hide-reason-textarea"
                            name="reason"
                            rows="4"
                            x-model="reason"
                            required
                            minlength="10"
                            maxlength="500"
                            placeholder="Jelaskan alasan mengapa acara ini disembunyikan dari publik secara rinci..."
                            class="mt-1.5 w-full rounded-control border-[1.5px] border-ink-300 bg-surface p-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-danger-500 focus:outline-none focus:ring-1 focus:ring-danger-500"
                        ></textarea>
                        <p class="mt-1 text-xs text-ink-500">
                            Alasan ini akan dicatat di log moderasi, diberitahukan ke pengurus organisasi melalui email (M12), dan ditampilkan di panel panitia.
                        </p>
                    </div>

                    {{-- Template Alasan Cepat (F-30) --}}
                    <div>
                        <p class="text-xs font-semibold text-ink-600">Pilih template alasan cepat:</p>
                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                            <button
                                type="button"
                                x-on:click="applyTemplate('Konten melanggar syarat penggunaan dan etika kampus.')"
                                class="rounded-control border border-ink-200 bg-surface px-2.5 py-1 text-xs text-ink-700 hover:bg-surface-200 focus:outline-none"
                            >
                                Konten tidak pantas
                            </button>
                            <button
                                type="button"
                                x-on:click="applyTemplate('Informasi acara menyesatkan atau tidak lengkap sehingga membingungkan mahasiswa.')"
                                class="rounded-control border border-ink-200 bg-surface px-2.5 py-1 text-xs text-ink-700 hover:bg-surface-200 focus:outline-none"
                            >
                                Informasi menyesatkan
                            </button>
                            <button
                                type="button"
                                x-on:click="applyTemplate('Terdapat laporan pelanggaran dari peserta yang saat ini sedang ditinjau pengelola.')"
                                class="rounded-control border border-ink-200 bg-surface px-2.5 py-1 text-xs text-ink-700 hover:bg-surface-200 focus:outline-none"
                            >
                                Laporan dalam tinjauan
                            </button>
                            <button
                                type="button"
                                x-on:click="applyTemplate('Acara tidak memiliki izin resmi kegiatan kampus dari pimpinan fakultas atau rektorat.')"
                                class="rounded-control border border-ink-200 bg-surface px-2.5 py-1 text-xs text-ink-700 hover:bg-surface-200 focus:outline-none"
                            >
                                Izin belum lengkap
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-ink-200">
                        <button
                            type="button"
                            x-on:click="hideModalOpen = false"
                            class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-4 py-2 text-sm font-semibold text-ink-700 hover:bg-ink-100"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            x-bind:disabled="reason.trim().length < 10 || reason.length > 500"
                            class="inline-flex min-h-11 items-center justify-center rounded-control bg-danger-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-danger-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <x-icon name="eye-off" :size="16" class="mr-1.5" />
                            Sembunyikan Acara
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Tampilkan Kembali Acara (Unhide) --}}
    <div
        x-show="unhideModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="unhide-modal-title"
    >
        {{-- Backdrop --}}
        <div
            x-show="unhideModalOpen"
            x-transition.opacity
            class="fixed inset-0 bg-ink-900/60"
            x-on:click="unhideModalOpen = false"
            aria-hidden="true"
        ></div>

        {{-- Dialog Box --}}
        <div class="flex min-h-full items-center justify-center p-4">
            <div
                x-show="unhideModalOpen"
                x-transition
                class="relative w-full max-w-md rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-modal"
            >
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-mint-100 text-mint-700">
                        <x-icon name="eye" :size="20" />
                    </div>
                    <div>
                        <h3 id="unhide-modal-title" class="font-heading text-lg font-bold text-ink-900">
                            Tampilkan Kembali Acara?
                        </h3>
                        <p class="text-xs text-ink-500">
                            Acara akan kembali tayang ke publik di katalog dan pencarian.
                        </p>
                    </div>
                </div>

                <div class="mt-4 rounded-control border border-ink-200 bg-surface-100 p-3">
                    <span class="text-xs font-semibold text-ink-500 uppercase tracking-wide">Acara yang akan dipulihkan</span>
                    <p class="mt-0.5 text-sm font-bold text-ink-900" x-text="activeEventTitle"></p>
                </div>

                <form
                    method="POST"
                    x-bind:action="'{{ url('/admin/acara') }}/' + activeEventId + '/tampilkan'"
                    class="mt-6 flex items-center justify-end gap-3"
                >
                    @csrf
                    <button
                        type="button"
                        x-on:click="unhideModalOpen = false"
                        class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-4 py-2 text-sm font-semibold text-ink-700 hover:bg-ink-100"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="inline-flex min-h-11 items-center justify-center rounded-control bg-mint-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-mint-700"
                    >
                        <x-icon name="eye" :size="16" class="mr-1.5" />
                        Ya, Tampilkan Kembali
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

