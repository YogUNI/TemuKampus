@extends('layouts.panel')

@section('title', 'Log Moderasi')
@section('context', 'Superadmin')

@section('content')
<div
    class="space-y-6"
    x-data="{
        metaModalOpen: false,
        activeLog: null,
        openMetaModal(log) {
            this.activeLog = log;
            this.metaModalOpen = true;
        }
    }"
    x-on:keydown.escape.window="metaModalOpen = false"
>
    {{-- Header Halaman --}}
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold tracking-tight text-ink-900 sm:text-3xl">
                Log Moderasi
            </h1>
            <p class="mt-1 text-sm text-ink-600">
                Riwayat audit seluruh tindakan moderasi dan perubahan sistem (F-33, Append-Only).
            </p>
        </div>

        <a
            href="{{ route('admin.logs.export', request()->query()) }}"
            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-control border border-ink-200 bg-surface px-4 py-2 text-sm font-semibold text-ink-800 shadow-sticker transition hover:bg-ink-100 focus:outline-none focus:ring-2 focus:ring-cobalt-500"
        >
            <x-icon name="download" :size="16" class="text-ink-600" />
            Ekspor CSV
        </a>
    </div>

    {{-- Kartu Ringkasan Metrik --}}
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
        <div class="rounded-card border border-ink-200 bg-surface p-4 shadow-card">
            <p class="text-xs font-medium text-ink-500">Total Log</p>
            <p class="mt-1 font-display text-2xl font-bold text-ink-900">{{ number_format($totalLogsCount) }}</p>
            <p class="mt-0.5 text-[11px] text-ink-400">Seluruh riwayat audit</p>
        </div>

        <div class="rounded-card border border-ink-200 bg-surface p-4 shadow-card">
            <p class="text-xs font-medium text-ink-500">Hari Ini</p>
            <p class="mt-1 font-display text-2xl font-bold text-cobalt-600">{{ number_format($todayLogsCount) }}</p>
            <p class="mt-0.5 text-[11px] text-ink-400">Aksi tercatat hari ini</p>
        </div>

        <div class="rounded-card border border-ink-200 bg-surface p-4 shadow-card">
            <p class="text-xs font-medium text-ink-500">Moderasi Pengguna</p>
            <p class="mt-1 font-display text-2xl font-bold text-amber-600">{{ number_format($userModerationCount) }}</p>
            <p class="mt-0.5 text-[11px] text-ink-400">Suspend & koreksi NIM</p>
        </div>

        <div class="rounded-card border border-ink-200 bg-surface p-4 shadow-card">
            <p class="text-xs font-medium text-ink-500">Moderasi Acara</p>
            <p class="mt-1 font-display text-2xl font-bold text-danger-600">{{ number_format($eventModerationCount) }}</p>
            <p class="mt-0.5 text-[11px] text-ink-400">Sembunyikan / pulihkan</p>
        </div>
    </div>

    {{-- Filter & Pencarian Log --}}
    <div class="rounded-card border border-ink-200 bg-surface p-4 shadow-card">
        <form method="GET" action="{{ route('admin.logs.index') }}" class="space-y-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                {{-- Input Pencarian --}}
                <div class="lg:col-span-2">
                    <label for="filter-q" class="block text-xs font-medium text-ink-700 mb-1">
                        Pencarian Kata Kunci
                    </label>
                    <div class="relative">
                        <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-ink-400">
                            <x-icon name="search" :size="16" />
                        </div>
                        <input
                            type="text"
                            id="filter-q"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Cari alasan, aksi, atau nama/email aktor..."
                            class="block w-full min-h-11 rounded-control border border-ink-200 bg-surface pl-9 pr-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-cobalt-500 focus:outline-none focus:ring-1 focus:ring-cobalt-500"
                        >
                    </div>
                </div>

                {{-- Filter Aksi --}}
                <div>
                    <label for="filter-action" class="block text-xs font-medium text-ink-700 mb-1">
                        Aksi Moderasi
                    </label>
                    <select
                        id="filter-action"
                        name="action"
                        class="block w-full min-h-11 rounded-control border border-ink-200 bg-surface px-3 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none focus:ring-1 focus:ring-cobalt-500"
                    >
                        <option value="">Semua Aksi</option>
                        @foreach ($actions as $actionKey => $actionLabel)
                            <option value="{{ $actionKey }}" @selected($selectedAction === $actionKey)>
                                {{ $actionLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Filter Jenis Target --}}
                <div>
                    <label for="filter-target-type" class="block text-xs font-medium text-ink-700 mb-1">
                        Jenis Target
                    </label>
                    <select
                        id="filter-target-type"
                        name="target_type"
                        class="block w-full min-h-11 rounded-control border border-ink-200 bg-surface px-3 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none focus:ring-1 focus:ring-cobalt-500"
                    >
                        <option value="">Semua Target</option>
                        @foreach ($targetTypes as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}" @selected($selectedTargetType === $typeKey)>
                                {{ $typeLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                {{-- Filter Aktor --}}
                <div>
                    <label for="filter-actor" class="block text-xs font-medium text-ink-700 mb-1">
                        Aktor / Pelaku
                    </label>
                    <select
                        id="filter-actor"
                        name="actor_id"
                        class="block w-full min-h-11 rounded-control border border-ink-200 bg-surface px-3 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none focus:ring-1 focus:ring-cobalt-500"
                    >
                        <option value="">Semua Aktor</option>
                        @foreach ($actors as $actor)
                            <option value="{{ $actor->id }}" @selected((string) $selectedActorId === (string) $actor->id)>
                                {{ $actor->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Filter Tanggal Mulai --}}
                <div>
                    <label for="filter-date-from" class="block text-xs font-medium text-ink-700 mb-1">
                        Dari Tanggal
                    </label>
                    <input
                        type="date"
                        id="filter-date-from"
                        name="date_from"
                        value="{{ $dateFrom }}"
                        class="block w-full min-h-11 rounded-control border border-ink-200 bg-surface px-3 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none focus:ring-1 focus:ring-cobalt-500"
                    >
                </div>

                {{-- Filter Tanggal Sampai --}}
                <div>
                    <label for="filter-date-to" class="block text-xs font-medium text-ink-700 mb-1">
                        Sampai Tanggal
                    </label>
                    <input
                        type="date"
                        id="filter-date-to"
                        name="date_to"
                        value="{{ $dateTo }}"
                        class="block w-full min-h-11 rounded-control border border-ink-200 bg-surface px-3 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none focus:ring-1 focus:ring-cobalt-500"
                    >
                </div>

                {{-- Tombol Aksi Filter --}}
                <div class="flex items-end gap-2">
                    <button
                        type="submit"
                        class="inline-flex min-h-11 flex-1 items-center justify-center gap-1.5 rounded-control bg-cobalt-500 px-4 py-2 text-sm font-semibold text-white shadow-sticker transition hover:bg-cobalt-600 focus:outline-none focus:ring-2 focus:ring-cobalt-500"
                    >
                        <x-icon name="filter" :size="16" />
                        Terapkan
                    </button>
                    @if ($search !== '' || $selectedAction !== '' || $selectedActorId !== null || $selectedTargetType !== '' || $dateFrom || $dateTo)
                        <a
                            href="{{ route('admin.logs.index') }}"
                            class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-3 py-2 text-sm font-semibold text-ink-700 hover:bg-ink-100"
                            title="Reset Filter"
                        >
                            Reset
                        </a>
                    @endif
                </div>
            </div>
        </form>
    </div>

    {{-- Tabel Log Desktop --}}
    <div class="hidden overflow-hidden rounded-card border border-ink-200 bg-surface shadow-card md:block">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-ink-200 bg-surface-100 text-xs font-semibold text-ink-600">
                    <tr>
                        <th scope="col" class="px-4 py-3.5 whitespace-nowrap">Waktu (WIB)</th>
                        <th scope="col" class="px-4 py-3.5">Aktor</th>
                        <th scope="col" class="px-4 py-3.5">Aksi</th>
                        <th scope="col" class="px-4 py-3.5">Target</th>
                        <th scope="col" class="px-4 py-3.5">Alasan / Catatan</th>
                        <th scope="col" class="px-4 py-3.5 text-right whitespace-nowrap">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-ink-100">
                    @forelse ($logs as $log)
                        <tr class="transition hover:bg-ink-50/50">
                            {{-- Waktu --}}
                            <td class="px-4 py-3.5 whitespace-nowrap text-xs">
                                <div class="font-medium text-ink-900">
                                    {{ $log->created_at->translatedFormat('d M Y') }}
                                </div>
                                <div class="text-ink-500">
                                    {{ $log->created_at->format('H:i:s') }} WIB
                                </div>
                            </td>

                            {{-- Aktor --}}
                            <td class="px-4 py-3.5 text-xs">
                                @if ($log->actor)
                                    <div class="font-medium text-ink-900">{{ $log->actor->name }}</div>
                                    <div class="text-ink-500">{{ $log->actor->email }}</div>
                                @else
                                    <span class="inline-flex items-center gap-1 font-medium text-ink-600">
                                        <x-icon name="gauge" :size="12" />
                                        Sistem
                                    </span>
                                @endif
                            </td>

                            {{-- Aksi --}}
                            <td class="px-4 py-3.5 whitespace-nowrap">
                                <x-badge :tone="$log->actionTone()">
                                    {{ $log->actionLabel() }}
                                </x-badge>
                            </td>

                            {{-- Target --}}
                            <td class="px-4 py-3.5 text-xs">
                                <div class="inline-block rounded px-1.5 py-0.5 text-[10px] font-semibold uppercase tracking-wider bg-surface-100 text-ink-600 mb-0.5">
                                    {{ $log->targetTypeLabel() }}
                                </div>
                                <div>
                                    @if ($log->targetUrl())
                                        <a
                                            href="{{ $log->targetUrl() }}"
                                            class="inline-flex items-center gap-1 font-medium text-cobalt-600 hover:text-cobalt-700 hover:underline"
                                        >
                                            <span>{{ $log->targetTitle() }}</span>
                                            <x-icon name="external-link" :size="12" class="shrink-0 text-cobalt-500" />
                                        </a>
                                    @else
                                        <span class="font-medium text-ink-900">{{ $log->targetTitle() }}</span>
                                    @endif
                                </div>
                            </td>

                            {{-- Alasan --}}
                            <td class="px-4 py-3.5 text-xs text-ink-700 max-w-xs">
                                @if ($log->reason)
                                    <p class="line-clamp-2" title="{{ $log->reason }}">
                                        {{ $log->reason }}
                                    </p>
                                @else
                                    <span class="italic text-ink-400">-</span>
                                @endif
                            </td>

                            {{-- Detail Meta --}}
                            <td class="px-4 py-3.5 text-right whitespace-nowrap">
                                @php
                                    $logData = [
                                        'id' => $log->id,
                                        'time' => $log->created_at->translatedFormat('l, d F Y - H:i:s') . ' WIB',
                                        'actor_name' => $log->actor?->name ?? 'Sistem',
                                        'actor_email' => $log->actor?->email ?? '-',
                                        'action_label' => $log->actionLabel(),
                                        'action_tone' => $log->actionTone(),
                                        'target_type' => $log->targetTypeLabel(),
                                        'target_id' => $log->target_id,
                                        'target_title' => $log->targetTitle(),
                                        'target_url' => $log->targetUrl(),
                                        'reason' => $log->reason ?? '-',
                                        'meta' => $log->meta,
                                    ];
                                @endphp
                                <button
                                    type="button"
                                    x-on:click='openMetaModal(@json($logData))'
                                    class="inline-flex items-center gap-1 rounded-control border border-ink-200 bg-surface px-2.5 py-1.5 text-xs font-semibold text-ink-700 hover:bg-ink-100"
                                >
                                    <x-icon name="eye" :size="14" class="text-ink-500" />
                                    Rincian
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-12 text-center">
                                <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-surface-100 text-ink-400">
                                    <x-icon name="clipboard-check" :size="24" />
                                </div>
                                <h3 class="mt-3 text-sm font-semibold text-ink-900">Belum ada data log moderasi</h3>
                                <p class="mt-1 text-xs text-ink-500">Tidak ada riwayat tindakan yang cocok dengan kriteria filter saat ini.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    {{-- Daftar Kartu Mobile --}}
    <div class="space-y-3 md:hidden">
        @forelse ($logs as $log)
            @php
                $mobileLogData = [
                    'id' => $log->id,
                    'time' => $log->created_at->translatedFormat('l, d F Y - H:i:s') . ' WIB',
                    'actor_name' => $log->actor?->name ?? 'Sistem',
                    'actor_email' => $log->actor?->email ?? '-',
                    'action_label' => $log->actionLabel(),
                    'action_tone' => $log->actionTone(),
                    'target_type' => $log->targetTypeLabel(),
                    'target_id' => $log->target_id,
                    'target_title' => $log->targetTitle(),
                    'target_url' => $log->targetUrl(),
                    'reason' => $log->reason ?? '-',
                    'meta' => $log->meta,
                ];
            @endphp
            <div class="rounded-card border border-ink-200 bg-surface p-4 shadow-card space-y-3">
                <div class="flex items-start justify-between gap-2">
                    <x-badge :tone="$log->actionTone()">
                        {{ $log->actionLabel() }}
                    </x-badge>
                    <span class="text-[11px] text-ink-500 whitespace-nowrap">
                        {{ $log->created_at->format('d/m/Y H:i') }} WIB
                    </span>
                </div>

                <div class="space-y-1 text-xs">
                    <div class="text-ink-500">
                        Aktor: <span class="font-medium text-ink-900">{{ $log->actor?->name ?? 'Sistem' }}</span>
                    </div>
                    <div class="text-ink-500">
                        Target ({{ $log->targetTypeLabel() }}):
                        @if ($log->targetUrl())
                            <a href="{{ $log->targetUrl() }}" class="font-medium text-cobalt-600 hover:underline">
                                {{ $log->targetTitle() }}
                            </a>
                        @else
                            <span class="font-medium text-ink-900">{{ $log->targetTitle() }}</span>
                        @endif
                    </div>
                    @if ($log->reason)
                        <div class="rounded-control bg-surface-100 p-2 text-ink-700">
                            <span class="font-medium text-ink-800">Alasan:</span> {{ $log->reason }}
                        </div>
                    @endif
                </div>

                <div class="flex justify-end pt-2 border-t border-ink-100">
                    <button
                        type="button"
                        x-on:click='openMetaModal(@json($mobileLogData))'
                        class="inline-flex min-h-11 items-center justify-center gap-1.5 rounded-control border border-ink-200 bg-surface px-3 py-1.5 text-xs font-semibold text-ink-700 hover:bg-ink-100"
                    >
                        <x-icon name="eye" :size="14" class="text-ink-500" />
                        Lihat Rincian Meta
                    </button>
                </div>
            </div>
        @empty
            <div class="rounded-card border border-ink-200 bg-surface p-8 text-center shadow-card">
                <p class="text-sm font-semibold text-ink-900">Belum ada data log moderasi</p>
                <p class="mt-1 text-xs text-ink-500">Tidak ada riwayat tindakan yang cocok dengan kriteria filter saat ini.</p>
            </div>
        @endforelse
    </div>

    {{-- Pagination Links --}}
    @if ($logs->hasPages())
        <div class="pt-2">
            {{ $logs->links() }}
        </div>
    @endif

    {{-- Modal Rincian Log (Alpine.js) --}}
    <div
        x-show="metaModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="meta-modal-title"
    >
        {{-- Backdrop --}}
        <div
            x-show="metaModalOpen"
            x-transition.opacity
            class="fixed inset-0 bg-ink-900/60"
            x-on:click="metaModalOpen = false"
            aria-hidden="true"
        ></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div
                x-show="metaModalOpen"
                x-transition
                class="relative w-full max-w-lg rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-modal"
            >
                <div class="flex items-start justify-between gap-4 border-b border-ink-100 pb-4">
                    <div>
                        <h3 id="meta-modal-title" class="font-heading text-lg font-bold text-ink-900">
                            Rincian Log Moderasi #<span x-text="activeLog?.id"></span>
                        </h3>
                        <p class="text-xs text-ink-500 mt-0.5" x-text="activeLog?.time"></p>
                    </div>
                    <button
                        type="button"
                        x-on:click="metaModalOpen = false"
                        class="rounded-control p-1 text-ink-400 hover:bg-ink-100 hover:text-ink-700"
                        aria-label="Tutup modal"
                    >
                        <x-icon name="x" :size="20" />
                    </button>
                </div>

                <div class="mt-4 space-y-4 text-xs">
                    {{-- Informasi Utama --}}
                    <div class="grid grid-cols-2 gap-3 rounded-control border border-ink-200 bg-surface-100 p-3">
                        <div>
                            <span class="text-ink-500">Aktor:</span>
                            <p class="font-semibold text-ink-900" x-text="activeLog?.actor_name"></p>
                            <p class="text-[11px] text-ink-500" x-text="activeLog?.actor_email"></p>
                        </div>
                        <div>
                            <span class="text-ink-500">Aksi:</span>
                            <p class="font-semibold text-ink-900" x-text="activeLog?.action_label"></p>
                        </div>
                        <div>
                            <span class="text-ink-500">Jenis Target:</span>
                            <p class="font-semibold text-ink-900" x-text="activeLog?.target_type"></p>
                        </div>
                        <div>
                            <span class="text-ink-500">Target:</span>
                            <p class="font-semibold text-ink-900" x-text="activeLog?.target_title"></p>
                        </div>
                    </div>

                    {{-- Alasan Tindakan --}}
                    <div>
                        <span class="font-medium text-ink-700">Alasan Tindakan:</span>
                        <div class="mt-1 rounded-control border border-ink-200 bg-surface p-3 text-ink-900">
                            <p x-text="activeLog?.reason || 'Tidak ada alasan khusus yang dicatat.'"></p>
                        </div>
                    </div>

                    {{-- Parameter Meta (JSON) --}}
                    <div>
                        <span class="font-medium text-ink-700">Parameter Tambahan (Meta):</span>
                        <template x-if="activeLog?.meta && Object.keys(activeLog.meta).length > 0">
                            <div class="mt-1 overflow-x-auto rounded-control border border-ink-200 bg-ink-900 p-3 text-ink-100 font-mono text-[11px]">
                                <pre x-text="JSON.stringify(activeLog?.meta, null, 2)"></pre>
                            </div>
                        </template>
                        <template x-if="!activeLog?.meta || Object.keys(activeLog.meta).length === 0">
                            <p class="mt-1 italic text-ink-400">Tidak ada parameter meta tambahan.</p>
                        </template>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end">
                    <button
                        type="button"
                        x-on:click="metaModalOpen = false"
                        class="inline-flex min-h-11 items-center justify-center rounded-control bg-cobalt-500 px-4 py-2 text-sm font-semibold text-white shadow-sticker hover:bg-cobalt-600"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

