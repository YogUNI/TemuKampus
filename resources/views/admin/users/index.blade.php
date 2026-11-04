@extends('layouts.panel')

@section('title', 'Manajemen Pengguna')
@section('context', 'Superadmin')

@section('content')
<div
    class="space-y-6"
    x-data="{
        suspendModalOpen: false,
        unsuspendModalOpen: false,
        correctNimModalOpen: false,
        releaseNimModalOpen: false,
        activeUserId: null,
        activeUserName: '',
        currentNim: '',
        newNim: '',
        reason: '',
        openSuspendModal(id, name) {
            this.activeUserId = id;
            this.activeUserName = name;
            this.reason = '';
            this.suspendModalOpen = true;
            this.$nextTick(() => {
                const el = document.getElementById('suspend-reason-textarea');
                if (el) el.focus();
            });
        },
        openUnsuspendModal(id, name) {
            this.activeUserId = id;
            this.activeUserName = name;
            this.unsuspendModalOpen = true;
        },
        openCorrectNimModal(id, name, nim) {
            this.activeUserId = id;
            this.activeUserName = name;
            this.currentNim = nim || '-';
            this.newNim = '';
            this.reason = '';
            this.correctNimModalOpen = true;
            this.$nextTick(() => {
                const el = document.getElementById('correct-nim-input');
                if (el) el.focus();
            });
        },
        openReleaseNimModal(id, name, nim) {
            this.activeUserId = id;
            this.activeUserName = name;
            this.currentNim = nim || '-';
            this.reason = '';
            this.releaseNimModalOpen = true;
            this.$nextTick(() => {
                const el = document.getElementById('release-nim-reason-textarea');
                if (el) el.focus();
            });
        },
        applySuspendTemplate(text) {
            this.reason = text;
        }
    }"
    x-on:keydown.escape.window="suspendModalOpen = false; unsuspendModalOpen = false; correctNimModalOpen = false; releaseNimModalOpen = false"
>
    {{-- Header Halaman --}}
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold tracking-tight text-ink-900 sm:text-3xl">
                Manajemen Pengguna
            </h1>
            <p class="mt-1 text-sm text-ink-600">
                Kelola status akun, penangguhan (BR-16), koreksi NIM (BR-23), dan rilis klaim NIM (BR-30).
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
                <p class="font-semibold">Terjadi kendala pada formulir:</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- Kartu Ringkasan Statistik --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-4 lg:gap-4">
        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4 shadow-card">
            <div class="flex items-center justify-between text-xs font-semibold text-ink-500">
                <span>Total Pengguna</span>
                <x-icon name="users" :size="16" class="text-ink-400" />
            </div>
            <p class="mt-2 font-display text-2xl font-bold text-ink-900">{{ number_format($counts['total'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-ink-500">Seluruh akun terdaftar</p>
        </div>

        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4 shadow-card">
            <div class="flex items-center justify-between text-xs font-semibold text-ink-500">
                <span>Mahasiswa UMB</span>
                <x-icon name="graduation-cap" :size="16" class="text-cobalt-600" />
            </div>
            <p class="mt-2 font-display text-2xl font-bold text-ink-900">{{ number_format($counts['umb'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-ink-500">Akun dengan NIM UMB</p>
        </div>

        <div class="rounded-card border-[1.5px] border-danger-300 bg-danger-50/50 p-4 shadow-card">
            <div class="flex items-center justify-between text-xs font-semibold text-danger-700">
                <span>Ditangguhkan</span>
                <x-icon name="user-x" :size="16" class="text-danger-600" />
            </div>
            <p class="mt-2 font-display text-2xl font-bold text-danger-700">{{ number_format($counts['suspended'], 0, ',', '.') }}</p>
            <p class="mt-1 text-[11px] text-danger-600">Akses masuk diblokir (BR-16)</p>
        </div>

        <a
            href="{{ route('admin.users.index', ['unknown_program' => 1]) }}"
            class="block rounded-card border-[1.5px] {{ $counts['unknown_program'] > 0 ? 'border-amber-400 bg-amber-50/50 hover:bg-amber-100/50' : 'border-ink-200 bg-surface' }} p-4 shadow-card transition"
        >
            <div class="flex items-center justify-between text-xs font-semibold {{ $counts['unknown_program'] > 0 ? 'text-amber-800' : 'text-ink-500' }}">
                <span>Prodi Tak Dikenal</span>
                <x-icon name="help-circle" :size="16" class="{{ $counts['unknown_program'] > 0 ? 'text-amber-600' : 'text-ink-400' }}" />
            </div>
            <p class="mt-2 font-display text-2xl font-bold {{ $counts['unknown_program'] > 0 ? 'text-amber-900' : 'text-ink-900' }}">
                {{ number_format($counts['unknown_program'], 0, ',', '.') }}
            </p>
            <p class="mt-1 text-[11px] {{ $counts['unknown_program'] > 0 ? 'text-amber-700 font-medium' : 'text-ink-500' }}">
                Kode prodi belum terdaftar
            </p>
        </a>
    </div>

    {{-- Filter Toolbar --}}
    <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4 shadow-card">
        <form method="GET" action="{{ route('admin.users.index') }}" class="flex flex-col gap-3 lg:flex-row lg:items-center">
            {{-- Input Pencarian --}}
            <div class="relative min-w-[240px] flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-ink-400">
                    <x-icon name="search" :size="16" />
                </span>
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama pengguna, alamat email, atau NIM..."
                    aria-label="Cari pengguna"
                    class="min-h-11 w-full rounded-control border-[1.5px] border-ink-300 bg-surface pl-9 pr-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-cobalt-500 focus:outline-none"
                >
            </div>

            {{-- Filter Role --}}
            <div class="w-full sm:w-auto">
                <select
                    name="role"
                    aria-label="Filter role pengguna"
                    class="min-h-11 w-full rounded-control border-[1.5px] border-ink-300 bg-surface px-3 py-2 text-sm text-ink-800 focus:border-cobalt-500 focus:outline-none sm:w-40"
                >
                    <option value="all" @selected($role === 'all')>Semua Peran</option>
                    <option value="user" @selected($role === 'user')>Mahasiswa/Umum</option>
                    <option value="admin" @selected($role === 'admin')>Panitia Organisasi</option>
                    <option value="superadmin" @selected($role === 'superadmin')>Superadmin</option>
                </select>
            </div>

            {{-- Filter Status Akun --}}
            <div class="w-full sm:w-auto">
                <select
                    name="status"
                    aria-label="Filter status akun"
                    class="min-h-11 w-full rounded-control border-[1.5px] border-ink-300 bg-surface px-3 py-2 text-sm text-ink-800 focus:border-cobalt-500 focus:outline-none sm:w-40"
                >
                    <option value="all" @selected($status === 'all')>Semua Status</option>
                    <option value="active" @selected($status === 'active')>Aktif</option>
                    <option value="suspended" @selected($status === 'suspended')>Ditangguhkan</option>
                </select>
            </div>

            {{-- Opsi Khusus: Prodi Tak Dikenal --}}
            <label class="flex min-h-11 items-center gap-2 rounded-control border border-ink-200 bg-surface px-3 py-2 text-xs font-semibold text-ink-800 cursor-pointer hover:bg-surface-100">
                <input
                    type="checkbox"
                    name="unknown_program"
                    value="1"
                    @checked($unknownProgram)
                    class="rounded border-ink-300 text-cobalt-600 focus:ring-cobalt-500"
                >
                <span>Prodi tak dikenal</span>
            </label>

            {{-- Tombol Terapkan & Reset --}}
            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="inline-flex min-h-11 items-center justify-center rounded-control bg-cobalt-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-cobalt-600 focus:outline-none focus:ring-2 focus:ring-cobalt-500"
                >
                    Terapkan
                </button>
                @if ($search !== '' || $role !== 'all' || $status !== 'all' || $unknownProgram)
                    <a
                        href="{{ route('admin.users.index') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-3 py-2 text-sm font-semibold text-ink-700 hover:bg-ink-100"
                        title="Reset filter"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tabel / Daftar Pengguna --}}
    @if ($users->isEmpty())
        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-12 text-center shadow-card">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-surface-100 text-ink-400">
                <x-icon name="user-x" :size="24" />
            </div>
            <h3 class="mt-4 font-heading text-base font-bold text-ink-900">
                Tidak ada pengguna ditemukan
            </h3>
            <p class="mt-1 text-sm text-ink-500">
                {{ $search !== '' || $role !== 'all' || $status !== 'all' || $unknownProgram ? 'Coba ubah kata kunci atau sesuaikan filter pencarian.' : 'Belum ada pengguna terdaftar di sistem.' }}
            </p>
        </div>
    @else
        <div class="overflow-hidden rounded-card border-[1.5px] border-ink-200 bg-surface shadow-card">
            {{-- Tabel Desktop --}}
            <div class="hidden overflow-x-auto lg:block">
                <table class="min-w-full divide-y divide-ink-200 text-left text-sm">
                    <thead class="bg-surface-100 text-xs font-semibold uppercase tracking-wider text-ink-500">
                        <tr>
                            <th scope="col" class="px-6 py-3.5">Pengguna</th>
                            <th scope="col" class="px-6 py-3.5">Peran & Tipe</th>
                            <th scope="col" class="px-6 py-3.5">NIM & Program Studi</th>
                            <th scope="col" class="px-6 py-3.5">Status</th>
                            <th scope="col" class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-200 bg-surface">
                        @foreach ($users as $u)
                            <tr class="transition-colors hover:bg-surface-100/60 {{ $u->isSuspended() ? 'bg-danger-50/20' : '' }}">
                                {{-- Kolom Pengguna --}}
                                <td class="px-6 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-ink-900 font-semibold text-xs uppercase text-white">
                                            {{ mb_substr($u->name, 0, 2) }}
                                        </div>
                                        <div class="min-w-0">
                                            <p class="font-semibold text-ink-900 truncate">{{ $u->name }}</p>
                                            <p class="text-xs text-ink-500 truncate">{{ $u->email }}</p>
                                            @if ($u->phone)
                                                <p class="text-[11px] text-ink-400">{{ $u->phone }}</p>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                {{-- Kolom Peran & Tipe --}}
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="space-y-1">
                                        <div>
                                            @if ($u->role === \App\Enums\Role::Superadmin)
                                                <x-badge tone="danger" icon="shield-alert">Superadmin</x-badge>
                                            @elseif ($u->role === \App\Enums\Role::Admin)
                                                <x-badge tone="cobalt" icon="shield">Panitia</x-badge>
                                            @else
                                                <x-badge tone="neutral">Pengguna</x-badge>
                                            @endif
                                        </div>
                                        <div class="text-[11px] text-ink-500">
                                            {{ $u->isUmbStudent() ? 'Mahasiswa UMB' : ($u->institution_name ?: 'Pengguna Umum') }}
                                        </div>
                                    </div>
                                </td>

                                {{-- Kolom NIM & Program Studi --}}
                                <td class="px-6 py-4">
                                    @if ($u->isUmbStudent())
                                        @if ($u->nim)
                                            <div class="space-y-0.5">
                                                <div class="font-mono text-xs font-semibold text-ink-900 tracking-wide">
                                                    {{ $u->nim }}
                                                </div>
                                                @if ($u->studyProgram)
                                                    <div class="text-xs text-ink-700">
                                                        {{ $u->studyProgram->name }}
                                                        <span class="text-ink-400">({{ $u->studyProgram->code }})</span>
                                                    </div>
                                                    <div class="text-[11px] text-ink-500">
                                                        Angkatan {{ $u->cohort_year ?? '-' }}
                                                    </div>
                                                @else
                                                    <div class="inline-flex items-center gap-1 rounded bg-amber-100 px-1.5 py-0.5 text-[11px] font-semibold text-amber-800">
                                                        <x-icon name="alert-circle" :size="12" />
                                                        Prodi tak dikenal
                                                    </div>
                                                    <div class="text-[10px] text-ink-500">
                                                        Kode digit 1-3 belum ada di master prodi
                                                    </div>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-xs italic text-ink-400">NIM belum dilengkapi</span>
                                        @endif
                                    @else
                                        <span class="text-xs text-ink-500">{{ $u->institution_name ?: 'Bukan mahasiswa UMB' }}</span>
                                    @endif
                                </td>

                                {{-- Kolom Status --}}
                                <td class="px-6 py-4">
                                    @if ($u->isSuspended())
                                        <div class="space-y-1">
                                            <x-badge tone="danger" icon="user-x">Ditangguhkan</x-badge>
                                            <p class="text-[11px] text-danger-700 line-clamp-2" title="{{ $u->suspended_reason }}">
                                                {{ $u->suspended_reason }}
                                            </p>
                                            @if ($u->suspended_at)
                                                <p class="text-[10px] text-ink-400">
                                                    {{ $u->suspended_at->translatedFormat('d M Y, H:i') }} WIB
                                                </p>
                                            @endif
                                        </div>
                                    @else
                                        <x-badge tone="mint" icon="check">Aktif</x-badge>
                                    @endif
                                </td>

                                {{-- Kolom Aksi --}}
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        {{-- Tombol Koreksi NIM (Mahasiswa UMB) --}}
                                        @if ($u->isUmbStudent())
                                            <button
                                                type="button"
                                                x-on:click="openCorrectNimModal({{ $u->id }}, '{{ addslashes($u->name) }}', '{{ $u->nim }}')"
                                                class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-2.5 py-1 text-xs font-semibold text-ink-800 shadow-sticker transition hover:bg-surface-100"
                                                title="Koreksi NIM mahasiswa"
                                            >
                                                <x-icon name="pencil" :size="13" class="mr-1 text-ink-500" />
                                                NIM
                                            </button>
                                        @endif

                                        {{-- Tombol Rilis NIM (Jika ada NIM terdaftar) --}}
                                        @if ($u->nim)
                                            <button
                                                type="button"
                                                x-on:click="openReleaseNimModal({{ $u->id }}, '{{ addslashes($u->name) }}', '{{ $u->nim }}')"
                                                class="inline-flex min-h-11 items-center justify-center rounded-control border border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 shadow-sticker transition hover:bg-amber-100"
                                                title="Rilis NIM yang diklaim salah (BR-30)"
                                            >
                                                <x-icon name="unlock" :size="13" class="mr-1 text-amber-700" />
                                                Rilis
                                            </button>
                                        @endif

                                        {{-- Tombol Suspend / Aktifkan --}}
                                        @if ($u->id !== auth()->id() && $u->role !== \App\Enums\Role::Superadmin)
                                            @if ($u->isSuspended())
                                                <button
                                                    type="button"
                                                    x-on:click="openUnsuspendModal({{ $u->id }}, '{{ addslashes($u->name) }}')"
                                                    class="inline-flex min-h-11 items-center justify-center rounded-control border-[1.5px] border-mint-600 bg-mint-50 px-3 py-1 text-xs font-semibold text-mint-800 shadow-sticker transition hover:bg-mint-100"
                                                >
                                                    <x-icon name="check-circle" :size="13" class="mr-1 text-mint-700" />
                                                    Aktifkan
                                                </button>
                                            @else
                                                <button
                                                    type="button"
                                                    x-on:click="openSuspendModal({{ $u->id }}, '{{ addslashes($u->name) }}')"
                                                    class="inline-flex min-h-11 items-center justify-center rounded-control border-[1.5px] border-danger-500 bg-danger-50 px-3 py-1 text-xs font-semibold text-danger-800 shadow-sticker transition hover:bg-danger-100"
                                                >
                                                    <x-icon name="ban" :size="13" class="mr-1 text-danger-700" />
                                                    Suspend
                                                </button>

                                        {{-- Anonimisasi akun (NFR-02): hapus PII permanen, riwayat pendaftaran tetap --}}
                                        @if ($u->id !== auth()->id() && $u->role !== \App\Enums\Role::Superadmin && ! \Illuminate\Support\Str::startsWith($u->email ?? '', 'deleted-'))
                                            <form
                                                method="POST"
                                                action="{{ route('admin.users.anonymize', $u) }}"
                                                class="inline-block"
                                                onsubmit="return confirm('Anonimkan akun {{ addslashes($u->name) }}?

Nama, email, NIM, WhatsApp, avatar, dan semua bukti bayar akan dihapus permanen. Akun ditangguhkan dan riwayat pendaftaran dipertahankan tanpa data pribadi.');"
                                            >
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="inline-flex min-h-11 items-center justify-center rounded-control border-[1.5px] border-ink-300 bg-surface px-3 py-1 text-xs font-semibold text-ink-700 shadow-sticker transition hover:border-danger-500 hover:bg-danger-50 hover:text-danger-700"
                                                    title="Hapus data pribadi pengguna (permintaan UU PDP)"
                                                >
                                                    <x-icon name="trash" :size="13" class="mr-1" />
                                                    Anonimkan
                                                </button>
                                            </form>
                                        @endif
                                            @endif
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
                @foreach ($users as $u)
                    <div class="p-4 space-y-3 {{ $u->isSuspended() ? 'bg-danger-50/20' : '' }}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex items-center gap-3">
                                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-ink-900 font-semibold text-xs uppercase text-white">
                                    {{ mb_substr($u->name, 0, 2) }}
                                </div>
                                <div>
                                    <h4 class="font-bold text-ink-900">{{ $u->name }}</h4>
                                    <p class="text-xs text-ink-500">{{ $u->email }}</p>
                                </div>
                            </div>

                            <div>
                                @if ($u->isSuspended())
                                    <x-badge tone="danger" icon="user-x">Ditangguhkan</x-badge>
                                @elseif ($u->role === \App\Enums\Role::Superadmin)
                                    <x-badge tone="danger">Superadmin</x-badge>
                                @elseif ($u->role === \App\Enums\Role::Admin)
                                    <x-badge tone="cobalt">Panitia</x-badge>
                                @else
                                    <x-badge tone="mint">Aktif</x-badge>
                                @endif
                            </div>
                        </div>

                        {{-- Info NIM / Institusi --}}
                        <div class="rounded-control border border-ink-200 bg-surface-100 p-2.5 text-xs">
                            @if ($u->isUmbStudent())
                                <div class="flex items-center justify-between">
                                    <span class="text-ink-500">NIM:</span>
                                    <span class="font-mono font-bold text-ink-900">{{ $u->nim ?: 'Belum diisi' }}</span>
                                </div>
                                <div class="mt-1 flex items-center justify-between">
                                    <span class="text-ink-500">Program Studi:</span>
                                    <span class="font-semibold text-ink-900 text-right">
                                        {{ $u->studyProgram?->name ?: ($u->nim ? 'Prodi tak dikenal' : '-') }}
                                    </span>
                                </div>
                            @else
                                <div class="flex items-center justify-between">
                                    <span class="text-ink-500">Instansi:</span>
                                    <span class="font-medium text-ink-900">{{ $u->institution_name ?: 'Pengguna Umum' }}</span>
                                </div>
                            @endif
                        </div>

                        @if ($u->isSuspended())
                            <div class="rounded-control border border-danger-300 bg-danger-50 p-2.5 text-xs text-danger-900">
                                <p class="font-semibold text-danger-800">Alasan penangguhan:</p>
                                <p class="mt-0.5">{{ $u->suspended_reason }}</p>
                            </div>
                        @endif

                        {{-- Aksi Mobile --}}
                        <div class="flex flex-wrap items-center justify-end gap-2 pt-2 border-t border-ink-100">
                            @if ($u->isUmbStudent())
                                <button
                                    type="button"
                                    x-on:click="openCorrectNimModal({{ $u->id }}, '{{ addslashes($u->name) }}', '{{ $u->nim }}')"
                                    class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-3 py-1.5 text-xs font-semibold text-ink-800 shadow-sticker"
                                >
                                    <x-icon name="pencil" :size="14" class="mr-1 text-ink-500" />
                                    Koreksi NIM
                                </button>
                            @endif

                            @if ($u->nim)
                                <button
                                    type="button"
                                    x-on:click="openReleaseNimModal({{ $u->id }}, '{{ addslashes($u->name) }}', '{{ $u->nim }}')"
                                    class="inline-flex min-h-11 items-center justify-center rounded-control border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 shadow-sticker"
                                >
                                    <x-icon name="unlock" :size="14" class="mr-1 text-amber-700" />
                                    Rilis NIM
                                </button>
                            @endif

                            @if ($u->id !== auth()->id() && $u->role !== \App\Enums\Role::Superadmin)
                                @if ($u->isSuspended())
                                    <button
                                        type="button"
                                        x-on:click="openUnsuspendModal({{ $u->id }}, '{{ addslashes($u->name) }}')"
                                        class="inline-flex min-h-11 items-center justify-center rounded-control border-[1.5px] border-mint-600 bg-mint-50 px-3 py-1.5 text-xs font-semibold text-mint-800 shadow-sticker"
                                    >
                                        <x-icon name="check-circle" :size="14" class="mr-1 text-mint-700" />
                                        Aktifkan
                                    </button>
                                @else
                                    <button
                                        type="button"
                                        x-on:click="openSuspendModal({{ $u->id }}, '{{ addslashes($u->name) }}')"
                                        class="inline-flex min-h-11 items-center justify-center rounded-control border-[1.5px] border-danger-500 bg-danger-50 px-3 py-1.5 text-xs font-semibold text-danger-800 shadow-sticker"
                                    >
                                        <x-icon name="ban" :size="14" class="mr-1 text-danger-700" />
                                        Suspend
                                    </button>
                                @endif
                                
                                        {{-- Anonimisasi akun (NFR-02): hapus PII permanen, riwayat pendaftaran tetap --}}
                                        @if ($u->id !== auth()->id() && $u->role !== \App\Enums\Role::Superadmin && ! \Illuminate\Support\Str::startsWith($u->email ?? '', 'deleted-'))
                                            <form
                                                method="POST"
                                                action="{{ route('admin.users.anonymize', $u) }}"
                                                class="inline-block"
                                                onsubmit="return confirm('Anonimkan akun {{ addslashes($u->name) }}?

Nama, email, NIM, WhatsApp, avatar, dan semua bukti bayar akan dihapus permanen. Akun ditangguhkan dan riwayat pendaftaran dipertahankan tanpa data pribadi.');"
                                            >
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="inline-flex min-h-11 items-center justify-center rounded-control border-[1.5px] border-ink-300 bg-surface px-3 py-1 text-xs font-semibold text-ink-700 shadow-sticker transition hover:border-danger-500 hover:bg-danger-50 hover:text-danger-700"
                                                    title="Hapus data pribadi pengguna (permintaan UU PDP)"
                                                >
                                                    <x-icon name="trash" :size="13" class="mr-1" />
                                                    Anonimkan
                                                </button>
                                            </form>
                                        @endif
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Paginasi --}}
            @if ($users->hasPages())
                <div class="border-t border-ink-200 p-4">
                    {{ $users->links() }}
                </div>
            @endif
        </div>
    @endif

    {{-- Modal Suspend Akun --}}
    <div
        x-show="suspendModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="suspend-modal-title"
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
                            <x-icon name="ban" :size="20" />
                        </div>
                        <div>
                            <h3 id="suspend-modal-title" class="font-heading text-lg font-bold text-ink-900">
                                Tangguhkan Akun Pengguna
                            </h3>
                            <p class="text-xs text-ink-500">
                                Pengguna tidak akan bisa login ke TemuKampus (BR-16).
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
                    <span class="text-xs font-semibold text-ink-500 uppercase tracking-wide">Pengguna sasaran</span>
                    <p class="mt-0.5 text-sm font-bold text-ink-900" x-text="activeUserName"></p>
                </div>

                <form
                    method="POST"
                    x-bind:action="'{{ url('/admin/pengguna') }}/' + activeUserId + '/suspend'"
                    class="mt-4 space-y-4"
                >
                    @csrf

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="suspend-reason-textarea" class="block text-sm font-semibold text-ink-900">
                                Alasan Penangguhan <span class="text-danger-600">*</span>
                            </label>
                            <span
                                class="text-xs"
                                x-bind:class="reason.length < 10 || reason.length > 500 ? 'text-danger-600 font-semibold' : 'text-ink-500'"
                                x-text="reason.length + '/500 karakter (min. 10)'"
                            ></span>
                        </div>

                        <textarea
                            id="suspend-reason-textarea"
                            name="reason"
                            rows="4"
                            x-model="reason"
                            required
                            minlength="10"
                            maxlength="500"
                            placeholder="Tuliskan alasan penangguhan akun secara jelas dan dapat dipertanggungjawabkan..."
                            class="mt-1.5 w-full rounded-control border-[1.5px] border-ink-300 bg-surface p-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-danger-500 focus:outline-none focus:ring-1 focus:ring-danger-500"
                        ></textarea>
                        <p class="mt-1 text-xs text-ink-500">
                            Alasan ini akan dicatat di log moderasi dan dikirimkan via email (M13) ke pengguna.
                        </p>
                    </div>

                    {{-- Template Alasan Cepat (F-31) --}}
                    <div>
                        <p class="text-xs font-semibold text-ink-600">Pilih template alasan:</p>
                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                            <button
                                type="button"
                                x-on:click="applySuspendTemplate('Penyalahgunaan pendaftaran tiket atau bukti pembayaran palsu.')"
                                class="rounded-control border border-ink-200 bg-surface px-2.5 py-1 text-xs text-ink-700 hover:bg-surface-200 focus:outline-none"
                            >
                                Bukti palsu / tiket
                            </button>
                            <button
                                type="button"
                                x-on:click="applySuspendTemplate('Pelanggaran berulang terhadap tata tertib kegiatan dan etika kampus.')"
                                class="rounded-control border border-ink-200 bg-surface px-2.5 py-1 text-xs text-ink-700 hover:bg-surface-200 focus:outline-none"
                            >
                                Pelanggaran tata tertib
                            </button>
                            <button
                                type="button"
                                x-on:click="applySuspendTemplate('Aktivitas mencurigakan atau indikasi pengambilalihan akun pengguna.')"
                                class="rounded-control border border-ink-200 bg-surface px-2.5 py-1 text-xs text-ink-700 hover:bg-surface-200 focus:outline-none"
                            >
                                Aktivitas mencurigakan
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
                            <x-icon name="ban" :size="16" class="mr-1.5" />
                            Tangguhkan Akun
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Aktifkan Kembali (Unsuspend) --}}
    <div
        x-show="unsuspendModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="unsuspend-modal-title"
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
                        <h3 id="unsuspend-modal-title" class="font-heading text-lg font-bold text-ink-900">
                            Aktifkan Kembali Akun?
                        </h3>
                        <p class="text-xs text-ink-500">
                            Pengguna dapat kembali masuk dan menggunakan fitur TemuKampus.
                        </p>
                    </div>
                </div>

                <div class="mt-4 rounded-control border border-ink-200 bg-surface-100 p-3">
                    <span class="text-xs font-semibold text-ink-500 uppercase tracking-wide">Pengguna yang diaktifkan</span>
                    <p class="mt-0.5 text-sm font-bold text-ink-900" x-text="activeUserName"></p>
                </div>

                <form
                    method="POST"
                    x-bind:action="'{{ url('/admin/pengguna') }}/' + activeUserId + '/aktifkan'"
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
                        Ya, Aktifkan Akun
                    </button>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Koreksi NIM (Correct NIM) --}}
    <div
        x-show="correctNimModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="correct-nim-modal-title"
    >
        <div
            x-show="correctNimModalOpen"
            x-transition.opacity
            class="fixed inset-0 bg-ink-900/60"
            x-on:click="correctNimModalOpen = false"
            aria-hidden="true"
        ></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div
                x-show="correctNimModalOpen"
                x-transition
                class="relative w-full max-w-lg rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-modal"
            >
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-cobalt-100 text-cobalt-700">
                            <x-icon name="pencil" :size="20" />
                        </div>
                        <div>
                            <h3 id="correct-nim-modal-title" class="font-heading text-lg font-bold text-ink-900">
                                Koreksi NIM Mahasiswa
                            </h3>
                            <p class="text-xs text-ink-500">
                                Perbarui NIM salah ketik. Program studi & angkatan dihitung ulang otomatis (BR-23).
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        x-on:click="correctNimModalOpen = false"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-control text-ink-500 hover:bg-ink-100 hover:text-ink-700"
                        aria-label="Tutup dialog"
                    >
                        <x-icon name="x" :size="18" />
                    </button>
                </div>

                <div class="mt-4 rounded-control border border-ink-200 bg-surface-100 p-3 space-y-1">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-ink-500">Pengguna:</span>
                        <span class="font-bold text-ink-900" x-text="activeUserName"></span>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-ink-500">NIM Saat Ini:</span>
                        <span class="font-mono font-semibold text-ink-700" x-text="currentNim"></span>
                    </div>
                </div>

                <form
                    method="POST"
                    x-bind:action="'{{ url('/admin/pengguna') }}/' + activeUserId + '/koreksi-nim'"
                    class="mt-4 space-y-4"
                >
                    @csrf

                    <div>
                        <label for="correct-nim-input" class="block text-sm font-semibold text-ink-900">
                            NIM Baru yang Benar (11 digit) <span class="text-danger-600">*</span>
                        </label>
                        <input
                            type="text"
                            id="correct-nim-input"
                            name="nim"
                            x-model="newNim"
                            maxlength="11"
                            required
                            placeholder="Contoh: 41522010001"
                            class="mt-1.5 w-full font-mono rounded-control border-[1.5px] border-ink-300 bg-surface p-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-cobalt-500 focus:outline-none focus:ring-1 focus:ring-cobalt-500"
                        >
                        <p class="mt-1 text-xs text-ink-500">
                            Digit 1-3 = Kode prodi, Digit 4-5 = Angkatan (20YY).
                        </p>
                    </div>

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="correct-nim-reason-textarea" class="block text-sm font-semibold text-ink-900">
                                Alasan Koreksi NIM <span class="text-danger-600">*</span>
                            </label>
                            <span
                                class="text-xs"
                                x-bind:class="reason.length < 10 || reason.length > 500 ? 'text-danger-600 font-semibold' : 'text-ink-500'"
                                x-text="reason.length + '/500 karakter (min. 10)'"
                            ></span>
                        </div>
                        <textarea
                            id="correct-nim-reason-textarea"
                            name="reason"
                            rows="3"
                            x-model="reason"
                            required
                            minlength="10"
                            maxlength="500"
                            placeholder="Contoh: Koreksi salah ketik digit angkatan berdasarkan verifikasi KTM mahasiswa."
                            class="mt-1.5 w-full rounded-control border-[1.5px] border-ink-300 bg-surface p-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-cobalt-500 focus:outline-none focus:ring-1 focus:ring-cobalt-500"
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-ink-200">
                        <button
                            type="button"
                            x-on:click="correctNimModalOpen = false"
                            class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-4 py-2 text-sm font-semibold text-ink-700 hover:bg-ink-100"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            x-bind:disabled="newNim.trim().length !== 11 || reason.trim().length < 10 || reason.length > 500"
                            class="inline-flex min-h-11 items-center justify-center rounded-control bg-cobalt-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-cobalt-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <x-icon name="check" :size="16" class="mr-1.5" />
                            Simpan Koreksi NIM
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Rilis NIM (Release NIM) --}}
    <div
        x-show="releaseNimModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="release-nim-modal-title"
    >
        <div
            x-show="releaseNimModalOpen"
            x-transition.opacity
            class="fixed inset-0 bg-ink-900/60"
            x-on:click="releaseNimModalOpen = false"
            aria-hidden="true"
        ></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div
                x-show="releaseNimModalOpen"
                x-transition
                class="relative w-full max-w-lg rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-modal"
            >
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-800">
                            <x-icon name="unlock" :size="20" />
                        </div>
                        <div>
                            <h3 id="release-nim-modal-title" class="font-heading text-lg font-bold text-ink-900">
                                Rilis NIM dari Akun Pengguna
                            </h3>
                            <p class="text-xs text-ink-500">
                                Bebaskan NIM yang diklaim salah agar dapat digunakan pemilik sah (BR-30).
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        x-on:click="releaseNimModalOpen = false"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-control text-ink-500 hover:bg-ink-100 hover:text-ink-700"
                        aria-label="Tutup dialog"
                    >
                        <x-icon name="x" :size="18" />
                    </button>
                </div>

                <div class="mt-4 rounded-control border border-amber-300 bg-amber-50 p-3 space-y-1">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-amber-800 font-medium">Pengguna:</span>
                        <span class="font-bold text-amber-950" x-text="activeUserName"></span>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-amber-800 font-medium">NIM yang akan dirilis:</span>
                        <span class="font-mono font-bold text-amber-950" x-text="currentNim"></span>
                    </div>
                    <p class="text-[11px] text-amber-800 pt-1">
                        Setelah dirilis, akun ini tidak lagi memiliki NIM dan tidak dapat mendaftar acara mahasiswa sampai melengkapi NIM baru yang valid.
                    </p>
                </div>

                <form
                    method="POST"
                    x-bind:action="'{{ url('/admin/pengguna') }}/' + activeUserId + '/rilis-nim'"
                    class="mt-4 space-y-4"
                >
                    @csrf

                    <div>
                        <div class="flex items-center justify-between">
                            <label for="release-nim-reason-textarea" class="block text-sm font-semibold text-ink-900">
                                Alasan Pelepasan NIM <span class="text-danger-600">*</span>
                            </label>
                            <span
                                class="text-xs"
                                x-bind:class="reason.length < 10 || reason.length > 500 ? 'text-danger-600 font-semibold' : 'text-ink-500'"
                                x-text="reason.length + '/500 karakter (min. 10)'"
                            ></span>
                        </div>
                        <textarea
                            id="release-nim-reason-textarea"
                            name="reason"
                            rows="3"
                            x-model="reason"
                            required
                            minlength="10"
                            maxlength="500"
                            placeholder="Contoh: Pemilik sah mengajukan bukti KTM asli; NIM diklaim secara tidak sengaja oleh akun ini."
                            class="mt-1.5 w-full rounded-control border-[1.5px] border-ink-300 bg-surface p-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-amber-500 focus:outline-none focus:ring-1 focus:ring-amber-500"
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-ink-200">
                        <button
                            type="button"
                            x-on:click="releaseNimModalOpen = false"
                            class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-4 py-2 text-sm font-semibold text-ink-700 hover:bg-ink-100"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            x-bind:disabled="reason.trim().length < 10 || reason.length > 500"
                            class="inline-flex min-h-11 items-center justify-center rounded-control bg-amber-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-amber-700 disabled:cursor-not-allowed disabled:opacity-50"
                        >
                            <x-icon name="unlock" :size="16" class="mr-1.5" />
                            Rilis NIM Akun Ini
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

