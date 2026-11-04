@extends('layouts.panel')

@section('title', 'Manajemen Organisasi')
@section('context', 'Superadmin')

@section('content')
<div
    class="space-y-6"
    x-data="{
        suspendModalOpen: false,
        unsuspendModalOpen: false,
        activeOrgId: null,
        activeOrgName: '',
        reason: '',
        openSuspendModal(id, name) {
            this.activeOrgId = id;
            this.activeOrgName = name;
            this.reason = '';
            this.suspendModalOpen = true;
            this.$nextTick(() => {
                const el = document.getElementById('suspend-org-reason-textarea');
                if (el) el.focus();
            });
        },
        openUnsuspendModal(id, name) {
            this.activeOrgId = id;
            this.activeOrgName = name;
            this.unsuspendModalOpen = true;
        },
        applySuspendTemplate(text) {
            this.reason = text;
        }
    }"
    x-on:keydown.escape.window="suspendModalOpen = false; unsuspendModalOpen = false"
>
    {{-- Header Halaman --}}
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold tracking-tight text-ink-900 sm:text-3xl">
                Manajemen Organisasi
            </h1>
            <p class="mt-1 text-sm text-ink-600">
                Kelola status dan operasional ormawa, UKM, dan UKK kampus (FR-SA-005).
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
                <p class="font-semibold">Terjadi kendala saat memproses permohonan:</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- Kartu Ringkasan Statistik --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3 lg:gap-4">
        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4 shadow-card">
            <div class="flex items-center justify-between text-xs font-semibold text-ink-500">
                <span>Total Organisasi</span>
                <x-icon name="building" :size="16" class="text-ink-400" />
            </div>
            <p class="mt-2 font-display text-2xl font-bold text-ink-900">{{ number_format($counts['total'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-ink-500">Seluruh organisasi terdaftar</p>
        </div>

        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4 shadow-card">
            <div class="flex items-center justify-between text-xs font-semibold text-ink-500">
                <span>Organisasi Aktif</span>
                <x-icon name="check-circle" :size="16" class="text-mint-600" />
            </div>
            <p class="mt-2 font-display text-2xl font-bold text-ink-900">{{ number_format($counts['active'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-ink-500">Dapat menerbitkan acara dan tampil publik</p>
        </div>

        <div class="rounded-card border-[1.5px] border-danger-300 bg-danger-50/50 p-4 shadow-card">
            <div class="flex items-center justify-between text-xs font-semibold text-danger-700">
                <span>Ditangguhkan</span>
                <x-icon name="shield-alert" :size="16" class="text-danger-600" />
            </div>
            <p class="mt-2 font-display text-2xl font-bold text-danger-700">{{ number_format($counts['suspended'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-danger-600">Publik 404 & pembuatan acara dibekukan</p>
        </div>
    </div>

    {{-- Toolbar Pencarian & Filter --}}
    <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4 shadow-card">
        <form method="GET" action="{{ route('admin.organizations.index') }}" class="flex flex-col gap-3 lg:flex-row lg:items-center">
            {{-- Input Pencarian --}}
            <div class="relative min-w-[240px] flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-ink-400">
                    <x-icon name="search" :size="16" />
                </span>
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama organisasi atau slug..."
                    aria-label="Cari organisasi"
                    class="min-h-11 w-full rounded-control border-[1.5px] border-ink-300 bg-surface pl-9 pr-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-cobalt-500 focus:outline-none"
                >
            </div>

            {{-- Filter Tipe Organisasi --}}
            <div class="w-full sm:w-auto">
                <select
                    name="type"
                    aria-label="Filter tipe organisasi"
                    class="min-h-11 w-full rounded-control border-[1.5px] border-ink-300 bg-surface px-3 py-2 text-sm text-ink-800 focus:border-cobalt-500 focus:outline-none sm:w-48"
                >
                    <option value="all" @selected($type === 'all')>Semua Tipe</option>
                    @foreach (\App\Enums\OrganizationType::cases() as $orgType)
                        <option value="{{ $orgType->value }}" @selected($type === $orgType->value)>
                            {{ $orgType->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- Filter Status --}}
            <div class="w-full sm:w-auto">
                <select
                    name="status"
                    aria-label="Filter status organisasi"
                    class="min-h-11 w-full rounded-control border-[1.5px] border-ink-300 bg-surface px-3 py-2 text-sm text-ink-800 focus:border-cobalt-500 focus:outline-none sm:w-40"
                >
                    <option value="all" @selected($status === 'all')>Semua Status</option>
                    <option value="active" @selected($status === 'active')>Aktif</option>
                    <option value="suspended" @selected($status === 'suspended')>Ditangguhkan</option>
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
                @if ($search !== '' || $type !== 'all' || $status !== 'all')
                    <a
                        href="{{ route('admin.organizations.index') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-3 py-2 text-sm font-semibold text-ink-700 hover:bg-ink-100"
                        title="Reset filter"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Daftar Organisasi --}}
    @if ($organizations->isEmpty())
        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-12 text-center shadow-card">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-surface-100 text-ink-400">
                <x-icon name="building" :size="24" />
            </div>
            <h3 class="mt-4 font-heading text-base font-bold text-ink-900">
                Tidak ada organisasi ditemukan
            </h3>
            <p class="mt-1 text-sm text-ink-500">
                {{ $search !== '' || $type !== 'all' || $status !== 'all' ? 'Coba ubah kata kunci atau sesuaikan filter pencarian.' : 'Belum ada organisasi yang terdaftar di sistem.' }}
            </p>
        </div>
    @else
        <div class="overflow-hidden rounded-card border-[1.5px] border-ink-200 bg-surface shadow-card">
            {{-- Tabel Desktop --}}
            <div class="hidden overflow-x-auto lg:block">
                <table class="min-w-full divide-y divide-ink-200 text-left text-sm">
                    <thead class="bg-surface-100 text-xs font-semibold uppercase tracking-wider text-ink-500">
                        <tr>
                            <th scope="col" class="px-6 py-3.5">Organisasi</th>
                            <th scope="col" class="px-6 py-3.5">Tipe & Lingkup</th>
                            <th scope="col" class="px-6 py-3.5">Aktivitas</th>
                            <th scope="col" class="px-6 py-3.5">Status</th>
                            <th scope="col" class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-200 bg-surface">
                        @foreach ($organizations as $org)
                            <tr class="transition-colors hover:bg-surface-100/60 {{ $org->isSuspended() ? 'bg-danger-50/20' : '' }}">
                                {{-- Kolom Organisasi --}}
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        @if ($org->logo_path)
                                            <img
                                                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($org->logo_path) }}"
                                                alt="Logo {{ $org->name }}"
                                                class="h-10 w-10 shrink-0 rounded-control object-cover border border-ink-200"
                                            >
                                        @else
                                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-control bg-cobalt-100 font-display text-sm font-bold text-cobalt-700">
                                                {{ $org->initials() }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <p class="font-semibold text-ink-900 truncate">{{ $org->name }}</p>
                                            <p class="font-mono text-xs text-ink-500 truncate">/o/{{ $org->slug }}</p>
                                        </div>
                                    </div>
                                </td>

                                {{-- Kolom Tipe & Lingkup --}}
                                <td class="px-6 py-4">
                                    <div class="space-y-1">
                                        <x-badge tone="neutral">{{ $org->type->label() }}</x-badge>
                                        @if ($org->studyProgram)
                                            <p class="text-xs text-ink-600 truncate">{{ $org->studyProgram->name }}</p>
                                        @elseif ($org->faculty)
                                            <p class="text-xs text-ink-600 truncate">{{ $org->faculty->name }}</p>
                                        @else
                                            <p class="text-xs text-ink-400">Tingkat Universitas</p>
                                        @endif
                                    </div>
                                </td>

                                {{-- Kolom Aktivitas --}}
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-ink-600">
                                    <div class="font-medium text-ink-900">
                                        {{ $org->events_count }} Acara
                                    </div>
                                    <div class="text-ink-500">
                                        {{ $org->members_count }} Pengurus / Anggota
                                    </div>
                                </td>

                                {{-- Kolom Status --}}
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if ($org->isSuspended())
                                        <x-badge tone="danger" icon="shield-alert">Ditangguhkan</x-badge>
                                    @else
                                        <x-badge tone="mint" icon="check">Aktif</x-badge>
                                    @endif
                                </td>

                                {{-- Kolom Aksi --}}
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="flex items-center justify-end gap-2">
                                        @if (! $org->isSuspended())
                                            <a
                                            href="{{ route('organizations.show', $org->slug) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-3 py-1.5 text-xs font-semibold text-ink-800 shadow-sticker transition hover:bg-surface-100"
                                            title="Buka profil publik organisasi"
                                        >
                                            <x-icon name="external-link" :size="14" class="mr-1 text-ink-500" />
                                            Lihat
                                            </a>
                                        @endif

                                        @if ($org->isSuspended())
                                            <button
                                                type="button"
                                                x-on:click="openUnsuspendModal({{ $org->id }}, '{{ addslashes($org->name) }}')"
                                                class="inline-flex min-h-11 items-center justify-center rounded-control border-[1.5px] border-mint-600 bg-mint-50 px-3 py-1.5 text-xs font-semibold text-mint-800 shadow-sticker transition hover:bg-mint-100"
                                            >
                                                <x-icon name="check-circle" :size="14" class="mr-1 text-mint-700" />
                                                Aktifkan
                                            </button>
                                        @else
                                            <button
                                                type="button"
                                                x-on:click="openSuspendModal({{ $org->id }}, '{{ addslashes($org->name) }}')"
                                                class="inline-flex min-h-11 items-center justify-center rounded-control border-[1.5px] border-danger-500 bg-danger-50 px-3 py-1.5 text-xs font-semibold text-danger-800 shadow-sticker transition hover:bg-danger-100"
                                            >
                                                <x-icon name="shield-alert" :size="14" class="mr-1 text-danger-700" />
                                                Suspend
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
                @foreach ($organizations as $org)
                    <div class="p-4 space-y-3 {{ $org->isSuspended() ? 'bg-danger-50/20' : '' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-3">
                                @if ($org->logo_path)
                                    <img
                                        src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($org->logo_path) }}"
                                        alt="Logo {{ $org->name }}"
                                        class="h-10 w-10 shrink-0 rounded-control object-cover border border-ink-200"
                                    >
                                @else
                                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-control bg-cobalt-100 font-display text-sm font-bold text-cobalt-700">
                                        {{ $org->initials() }}
                                    </div>
                                @endif
                                <div>
                                    <h4 class="font-bold text-ink-900 leading-snug">{{ $org->name }}</h4>
                                    <p class="font-mono text-xs text-ink-500">/o/{{ $org->slug }}</p>
                                </div>
                            </div>

                            <div>
                                @if ($org->isSuspended())
                                    <x-badge tone="danger" icon="shield-alert">Ditangguhkan</x-badge>
                                @else
                                    <x-badge tone="mint">Aktif</x-badge>
                                @endif
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-ink-600 pt-1">
                            <div>
                                <span class="rounded bg-surface-200 px-1.5 py-0.5 text-[11px] font-medium text-ink-700">
                                    {{ $org->type->label() }}
                                </span>
                                @if ($org->studyProgram)
                                    <span class="ml-1 text-ink-500">{{ $org->studyProgram->name }}</span>
                                @elseif ($org->faculty)
                                    <span class="ml-1 text-ink-500">{{ $org->faculty->name }}</span>
                                @endif
                            </div>
                            <div class="font-medium text-ink-700">
                                {{ $org->events_count }} Acara, {{ $org->members_count }} Anggota
                            </div>
                        </div>

                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-ink-100">
                            <a
                                href="{{ route('organizations.show', $org->slug) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-3 py-1.5 text-xs font-semibold text-ink-800 shadow-sticker"
                            >
                                <x-icon name="external-link" :size="14" class="mr-1 text-ink-500" />
                                Lihat
                            </a>

                            @if ($org->isSuspended())
                                <button
                                    type="button"
                                    x-on:click="openUnsuspendModal({{ $org->id }}, '{{ addslashes($org->name) }}')"
                                    class="inline-flex min-h-11 items-center justify-center rounded-control border-[1.5px] border-mint-600 bg-mint-50 px-3 py-1.5 text-xs font-semibold text-mint-800 shadow-sticker"
                                >
                                    <x-icon name="check-circle" :size="14" class="mr-1 text-mint-700" />
                                    Aktifkan
                                </button>
                            @else
                                <button
                                    type="button"
                                    x-on:click="openSuspendModal({{ $org->id }}, '{{ addslashes($org->name) }}')"
                                    class="inline-flex min-h-11 items-center justify-center rounded-control border-[1.5px] border-danger-500 bg-danger-50 px-3 py-1.5 text-xs font-semibold text-danger-800 shadow-sticker"
                                >
                                    <x-icon name="shield-alert" :size="14" class="mr-1 text-danger-700" />
                                    Suspend
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Paginasi --}}
            @if ($organizations->hasPages())
                <div class="border-t border-ink-200 p-4">
                    {{ $organizations->links() }}
                </div>
            @endif
        </div>
    @endif

    {{-- Modal Suspend Organisasi --}}
    <div
        x-show="suspendModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="suspend-org-modal-title"
    >
        <div
            x-show="suspendModalOpen"
            x-transition.opacity
            class="fixed inset-0 bg-ink-900/60"
            x-on:click="suspendModalOpen = false"
            aria-hidden="true"
        ></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div
                x-show="suspendModalOpen"
                x-transition
                class="relative w-full max-w-lg rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-modal"
            >
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-danger-100 text-danger-700">
                            <x-icon name="shield-alert" :size="20" />
                        </div>
                        <div>
                            <h3 id="suspend-org-modal-title" class="font-heading text-lg font-bold text-ink-900">
                                Tangguhkan Organisasi
                            </h3>
                            <p class="text-xs text-ink-500">
                                Organisasi akan dibekukan dari publik (404) dan pembuatan acara baru ditutup.
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        x-on:click="suspendModalOpen = false"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-control text-ink-500 hover:bg-ink-100 hover:text-ink-700"
                        aria-label="Tutup dialog"
                    >
                        <x-icon name="x" :size="18" />
                    </button>
                </div>

                <div class="mt-4 rounded-control border border-ink-200 bg-surface-100 p-3">
                    <span class="text-xs font-semibold text-ink-500 uppercase tracking-wide">Organisasi yang ditangguhkan</span>
                    <p class="mt-0.5 text-sm font-bold text-ink-900" x-text="activeOrgName"></p>
                </div>

                <form
                    method="POST"
                    x-bind:action="'{{ url('/admin/organisasi') }}/' + activeOrgId + '/suspend'"
                    class="mt-4 space-y-4"
                >
                    @csrf

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="suspend-org-reason-textarea" class="block text-sm font-semibold text-ink-900">
                                Alasan Penangguhan <span class="text-danger-600">*</span>
                            </label>
                            <span
                                class="text-xs"
                                x-bind:class="reason.length < 10 || reason.length > 500 ? 'text-danger-600 font-semibold' : 'text-ink-500'"
                                x-text="reason.length + '/500 karakter (min. 10)'"
                            ></span>
                        </div>

                        <textarea
                            id="suspend-org-reason-textarea"
                            name="reason"
                            rows="4"
                            x-model="reason"
                            required
                            minlength="10"
                            maxlength="500"
                            placeholder="Jelaskan alasan penangguhan operasional organisasi secara mendalam..."
                            class="mt-1.5 w-full rounded-control border-[1.5px] border-ink-300 bg-surface p-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-danger-500 focus:outline-none focus:ring-1 focus:ring-danger-500"
                        ></textarea>
                        <p class="mt-1 text-xs text-ink-500">
                            Alasan ini dicatat di log moderasi dan dikirimkan melalui email notifikasi ke pengurus utama (Owner) organisasi.
                        </p>
                    </div>

                    {{-- Template Alasan Cepat --}}
                    <div>
                        <p class="text-xs font-semibold text-ink-600">Pilih template alasan:</p>
                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                            <button
                                type="button"
                                x-on:click="applySuspendTemplate('Kegiatan organisasi melanggar tata tertib dan izin resmi kegiatan kampus.')"
                                class="rounded-control border border-ink-200 bg-surface px-2.5 py-1 text-xs text-ink-700 hover:bg-surface-200 focus:outline-none"
                            >
                                Pelanggaran izin kampus
                            </button>
                            <button
                                type="button"
                                x-on:click="applySuspendTemplate('Terdapat laporan pelanggaran dana kegiatan atau komplain peserta yang sedang diaudit.')"
                                class="rounded-control border border-ink-200 bg-surface px-2.5 py-1 text-xs text-ink-700 hover:bg-surface-200 focus:outline-none"
                            >
                                Audit dana / komplain
                            </button>
                            <button
                                type="button"
                                x-on:click="applySuspendTemplate('Organisasi dinonaktifkan sementara atas instruksi pimpinan rektorat/fakultas.')"
                                class="rounded-control border border-ink-200 bg-surface px-2.5 py-1 text-xs text-ink-700 hover:bg-surface-200 focus:outline-none"
                            >
                                Instruksi pimpinan
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-ink-200">
                        <button
                            type="button"
                            x-on:click="suspendModalOpen = false"
                            class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-4 py-2 text-sm font-semibold text-ink-700 hover:bg-ink-100"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            x-bind:disabled="reason.trim().length < 10 || reason.length > 500"
                            class="inline-flex min-h-11 items-center justify-center rounded-control bg-danger-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-danger-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <x-icon name="shield-alert" :size="16" class="mr-1.5" />
                            Tangguhkan Organisasi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Aktifkan Kembali Organisasi (Unsuspend) --}}
    <div
        x-show="unsuspendModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="unsuspend-org-modal-title"
    >
        <div
            x-show="unsuspendModalOpen"
            x-transition.opacity
            class="fixed inset-0 bg-ink-900/60"
            x-on:click="unsuspendModalOpen = false"
            aria-hidden="true"
        ></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div
                x-show="unsuspendModalOpen"
                x-transition
                class="relative w-full max-w-md rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-modal"
            >
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-mint-100 text-mint-700">
                        <x-icon name="check-circle" :size="20" />
                    </div>
                    <div>
                        <h3 id="unsuspend-org-modal-title" class="font-heading text-lg font-bold text-ink-900">
                            Aktifkan Kembali Organisasi?
                        </h3>
                        <p class="text-xs text-ink-500">
                            Organisasi akan kembali tampil publik dan pengurus dapat mengelola acara.
                        </p>
                    </div>
                </div>

                <div class="mt-4 rounded-control border border-ink-200 bg-surface-100 p-3">
                    <span class="text-xs font-semibold text-ink-500 uppercase tracking-wide">Organisasi yang diaktifkan</span>
                    <p class="mt-0.5 text-sm font-bold text-ink-900" x-text="activeOrgName"></p>
                </div>

                <form
                    method="POST"
                    x-bind:action="'{{ url('/admin/organisasi') }}/' + activeOrgId + '/aktifkan'"
                    class="mt-6 flex items-center justify-end gap-3"
                >
                    @csrf
                    <button
                        type="button"
                        x-on:click="unsuspendModalOpen = false"
                        class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-4 py-2 text-sm font-semibold text-ink-700 hover:bg-ink-100"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        class="inline-flex min-h-11 items-center justify-center rounded-control bg-mint-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-mint-700"
                    >
                        <x-icon name="check-circle" :size="16" class="mr-1.5" />
                        Ya, Aktifkan Organisasi
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

