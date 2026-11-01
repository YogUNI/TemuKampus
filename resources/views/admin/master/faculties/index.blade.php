@extends('layouts.panel')

@section('title', 'Master Data Fakultas')
@section('context', 'Superadmin')

@section('content')
<div
    class="space-y-6"
    x-data="{
        createModalOpen: false,
        editModalOpen: false,
        deleteModalOpen: false,
        activeFacultyId: null,
        facultyCode: '',
        facultyName: '',
        prodiCount: 0,
        orgCount: 0,
        openCreateModal() {
            this.facultyCode = '';
            this.facultyName = '';
            this.createModalOpen = true;
            this.$nextTick(() => {
                const el = document.getElementById('create-faculty-code');
                if (el) el.focus();
            });
        },
        openEditModal(id, code, name) {
            this.activeFacultyId = id;
            this.facultyCode = code;
            this.facultyName = name;
            this.editModalOpen = true;
            this.$nextTick(() => {
                const el = document.getElementById('edit-faculty-name');
                if (el) el.focus();
            });
        },
        openDeleteModal(id, code, name, prodi, orgs) {
            this.activeFacultyId = id;
            this.facultyCode = code;
            this.facultyName = name;
            this.prodiCount = prodi;
            this.orgCount = orgs;
            this.deleteModalOpen = true;
        }
    }"
    x-on:keydown.escape.window="createModalOpen = false; editModalOpen = false; deleteModalOpen = false"
>
    {{-- Header Halaman --}}
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold tracking-tight text-ink-900 sm:text-3xl">
                Master Data Fakultas
            </h1>
            <p class="mt-1 text-sm text-ink-600">
                Kelola data referensi fakultas Universitas Mercu Buana (F-32).
            </p>
        </div>

        <button
            type="button"
            x-on:click="openCreateModal()"
            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-control bg-cobalt-500 px-4 py-2 text-sm font-semibold text-white shadow-sticker transition hover:bg-cobalt-600 focus:outline-none focus:ring-2 focus:ring-cobalt-500"
        >
            <x-icon name="plus" :size="16" />
            Tambah Fakultas
        </button>
    </div>

    {{-- Tabs Navigasi Master Data --}}
    @include('admin.master.partials.tabs')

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
                <p class="font-semibold">Terjadi kendala pada pengisian formulir:</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- Toolbar Pencarian --}}
    <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4 shadow-card">
        <form method="GET" action="{{ route('admin.master.faculties.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="relative min-w-[240px] flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-ink-400">
                    <x-icon name="search" :size="16" />
                </span>
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari kode atau nama fakultas..."
                    aria-label="Cari fakultas"
                    class="min-h-11 w-full rounded-control border-[1.5px] border-ink-300 bg-surface pl-9 pr-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-cobalt-500 focus:outline-none"
                >
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="inline-flex min-h-11 items-center justify-center rounded-control bg-cobalt-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-cobalt-600 focus:outline-none focus:ring-2 focus:ring-cobalt-500"
                >
                    Cari
                </button>
                @if ($search !== '')
                    <a
                        href="{{ route('admin.master.faculties.index') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-3 py-2 text-sm font-semibold text-ink-700 hover:bg-ink-100"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tabel Fakultas --}}
    @if ($faculties->isEmpty())
        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-12 text-center shadow-card">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-surface-100 text-ink-400">
                <x-icon name="building" :size="24" />
            </div>
            <h3 class="mt-4 font-heading text-base font-bold text-ink-900">
                Tidak ada fakultas ditemukan
            </h3>
            <p class="mt-1 text-sm text-ink-500">
                {{ $search !== '' ? 'Coba ubah kata kunci pencarian.' : 'Belum ada data fakultas yang tersimpan.' }}
            </p>
        </div>
    @else
        <div class="overflow-hidden rounded-card border-[1.5px] border-ink-200 bg-surface shadow-card">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-ink-200 text-left text-sm">
                    <thead class="bg-surface-100 text-xs font-semibold uppercase tracking-wider text-ink-500">
                        <tr>
                            <th scope="col" class="px-6 py-3.5">Kode</th>
                            <th scope="col" class="px-6 py-3.5">Nama Fakultas</th>
                            <th scope="col" class="px-6 py-3.5">Program Studi</th>
                            <th scope="col" class="px-6 py-3.5">Organisasi</th>
                            <th scope="col" class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-200 bg-surface">
                        @foreach ($faculties as $faculty)
                            <tr class="transition-colors hover:bg-surface-100/60">
                                <td class="px-6 py-4 whitespace-nowrap font-mono font-bold text-ink-900">
                                    {{ $faculty->code }}
                                </td>
                                <td class="px-6 py-4 font-semibold text-ink-900">
                                    {{ $faculty->name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-ink-600">
                                    <span class="rounded bg-surface-200 px-2 py-0.5 font-medium text-ink-700">
                                        {{ $faculty->study_programs_count }} Prodi
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-ink-600">
                                    <span class="rounded bg-surface-200 px-2 py-0.5 font-medium text-ink-700">
                                        {{ $faculty->organizations_count }} Organisasi
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            x-on:click="openEditModal({{ $faculty->id }}, '{{ addslashes($faculty->code) }}', '{{ addslashes($faculty->name) }}')"
                                            class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-3 py-1.5 text-xs font-semibold text-ink-800 shadow-sticker transition hover:bg-surface-100"
                                        >
                                            <x-icon name="pencil" :size="13" class="mr-1 text-ink-500" />
                                            Ubah
                                        </button>
                                        <button
                                            type="button"
                                            x-on:click="openDeleteModal({{ $faculty->id }}, '{{ addslashes($faculty->code) }}', '{{ addslashes($faculty->name) }}', {{ $faculty->study_programs_count }}, {{ $faculty->organizations_count }})"
                                            class="inline-flex min-h-11 items-center justify-center rounded-control border border-danger-300 bg-danger-50 px-3 py-1.5 text-xs font-semibold text-danger-800 shadow-sticker transition hover:bg-danger-100"
                                        >
                                            <x-icon name="trash" :size="13" class="mr-1 text-danger-700" />
                                            Hapus
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($faculties->hasPages())
                <div class="border-t border-ink-200 p-4">
                    {{ $faculties->links() }}
                </div>
            @endif
        </div>
    @endif

    {{-- Modal Tambah Fakultas --}}
    <div
        x-show="createModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="create-faculty-modal-title"
    >
        <div
            x-show="createModalOpen"
            x-transition.opacity
            class="fixed inset-0 bg-ink-900/60"
            x-on:click="createModalOpen = false"
            aria-hidden="true"
        ></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div
                x-show="createModalOpen"
                x-transition
                class="relative w-full max-w-md rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-modal"
            >
                <div class="flex items-center justify-between">
                    <h3 id="create-faculty-modal-title" class="font-heading text-lg font-bold text-ink-900">
                        Tambah Fakultas Baru
                    </h3>
                    <button
                        type="button"
                        x-on:click="createModalOpen = false"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-control text-ink-500 hover:bg-ink-100 hover:text-ink-700"
                        aria-label="Tutup dialog"
                    >
                        <x-icon name="x" :size="18" />
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.master.faculties.store') }}" class="mt-4 space-y-4">
                    @csrf

                    <div>
                        <label for="create-faculty-code" class="block text-sm font-semibold text-ink-900">
                            Kode Fakultas <span class="text-danger-600">*</span>
                        </label>
                        <input
                            type="text"
                            id="create-faculty-code"
                            name="code"
                            x-model="facultyCode"
                            required
                            maxlength="20"
                            placeholder="Contoh: FASILKOM"
                            class="mt-1.5 w-full uppercase font-mono rounded-control border-[1.5px] border-ink-300 bg-surface p-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-cobalt-500 focus:outline-none"
                        >
                        <p class="mt-1 text-xs text-ink-500">Kode unik singkatan fakultas.</p>
                    </div>

                    <div>
                        <label for="create-faculty-name" class="block text-sm font-semibold text-ink-900">
                            Nama Fakultas <span class="text-danger-600">*</span>
                        </label>
                        <input
                            type="text"
                            id="create-faculty-name"
                            name="name"
                            x-model="facultyName"
                            required
                            maxlength="150"
                            placeholder="Contoh: Fakultas Ilmu Komputer"
                            class="mt-1.5 w-full rounded-control border-[1.5px] border-ink-300 bg-surface p-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-cobalt-500 focus:outline-none"
                        >
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-ink-200">
                        <button
                            type="button"
                            x-on:click="createModalOpen = false"
                            class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-4 py-2 text-sm font-semibold text-ink-700 hover:bg-ink-100"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="inline-flex min-h-11 items-center justify-center rounded-control bg-cobalt-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-cobalt-700"
                        >
                            <x-icon name="check" :size="16" class="mr-1.5" />
                            Simpan Fakultas
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Ubah Fakultas --}}
    <div
        x-show="editModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="edit-faculty-modal-title"
    >
        <div
            x-show="editModalOpen"
            x-transition.opacity
            class="fixed inset-0 bg-ink-900/60"
            x-on:click="editModalOpen = false"
            aria-hidden="true"
        ></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div
                x-show="editModalOpen"
                x-transition
                class="relative w-full max-w-md rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-modal"
            >
                <div class="flex items-center justify-between">
                    <h3 id="edit-faculty-modal-title" class="font-heading text-lg font-bold text-ink-900">
                        Ubah Data Fakultas
                    </h3>
                    <button
                        type="button"
                        x-on:click="editModalOpen = false"
                        class="inline-flex h-9 w-9 items-center justify-center rounded-control text-ink-500 hover:bg-ink-100 hover:text-ink-700"
                        aria-label="Tutup dialog"
                    >
                        <x-icon name="x" :size="18" />
                    </button>
                </div>

                <form
                    method="POST"
                    x-bind:action="'{{ url('/admin/master/fakultas') }}/' + activeFacultyId"
                    class="mt-4 space-y-4"
                >
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="edit-faculty-code" class="block text-sm font-semibold text-ink-900">
                            Kode Fakultas <span class="text-danger-600">*</span>
                        </label>
                        <input
                            type="text"
                            id="edit-faculty-code"
                            name="code"
                            x-model="facultyCode"
                            required
                            maxlength="20"
                            class="mt-1.5 w-full uppercase font-mono rounded-control border-[1.5px] border-ink-300 bg-surface p-3 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                        >
                    </div>

                    <div>
                        <label for="edit-faculty-name" class="block text-sm font-semibold text-ink-900">
                            Nama Fakultas <span class="text-danger-600">*</span>
                        </label>
                        <input
                            type="text"
                            id="edit-faculty-name"
                            name="name"
                            x-model="facultyName"
                            required
                            maxlength="150"
                            class="mt-1.5 w-full rounded-control border-[1.5px] border-ink-300 bg-surface p-3 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                        >
                    </div>

                    <div class="flex items-center justify-end gap-3 pt-3 border-t border-ink-200">
                        <button
                            type="button"
                            x-on:click="editModalOpen = false"
                            class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-4 py-2 text-sm font-semibold text-ink-700 hover:bg-ink-100"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="inline-flex min-h-11 items-center justify-center rounded-control bg-cobalt-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-cobalt-700"
                        >
                            <x-icon name="check" :size="16" class="mr-1.5" />
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Hapus Fakultas --}}
    <div
        x-show="deleteModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="delete-faculty-modal-title"
    >
        <div
            x-show="deleteModalOpen"
            x-transition.opacity
            class="fixed inset-0 bg-ink-900/60"
            x-on:click="deleteModalOpen = false"
            aria-hidden="true"
        ></div>

        <div class="flex min-h-full items-center justify-center p-4">
            <div
                x-show="deleteModalOpen"
                x-transition
                class="relative w-full max-w-md rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-modal"
            >
                <div class="flex items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-danger-100 text-danger-700">
                        <x-icon name="trash" :size="20" />
                    </div>
                    <div>
                        <h3 id="delete-faculty-modal-title" class="font-heading text-lg font-bold text-ink-900">
                            Hapus Fakultas?
                        </h3>
                        <p class="text-xs text-ink-500">
                            Tindakan ini permanen jika fakultas tidak memiliki relasi data (F-32).
                        </p>
                    </div>
                </div>

                <div class="mt-4 rounded-control border border-ink-200 bg-surface-100 p-3">
                    <p class="text-sm font-bold text-ink-900" x-text="facultyName + ' (' + facultyCode + ')'"></p>
                    <div class="mt-1 flex items-center gap-2 text-xs text-ink-600">
                        <span x-text="prodiCount + ' Program Studi'"></span>
                        <span>•</span>
                        <span x-text="orgCount + ' Organisasi'"></span>
                    </div>
                </div>

                <template x-if="prodiCount > 0 || orgCount > 0">
                    <div class="mt-3 rounded-control border border-danger-300 bg-danger-50 p-3 text-xs text-danger-900">
                        <p class="font-semibold text-danger-800">Penghapusan akan ditolak!</p>
                        <p class="mt-0.5">Fakultas ini masih memiliki program studi atau organisasi yang terhubung. Pindahkan atau hapus data terkait terlebih dahulu.</p>
                    </div>
                </template>

                <form
                    method="POST"
                    x-bind:action="'{{ url('/admin/master/fakultas') }}/' + activeFacultyId"
                    class="mt-6 flex items-center justify-end gap-3"
                >
                    @csrf
                    @method('DELETE')
                    <button
                        type="button"
                        x-on:click="deleteModalOpen = false"
                        class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-4 py-2 text-sm font-semibold text-ink-700 hover:bg-ink-100"
                    >
                        Batal
                    </button>
                    <button
                        type="submit"
                        x-bind:disabled="prodiCount > 0 || orgCount > 0"
                        class="inline-flex min-h-11 items-center justify-center rounded-control bg-danger-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-danger-700 disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <x-icon name="trash" :size="16" class="mr-1.5" />
                        Ya, Hapus Fakultas
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

