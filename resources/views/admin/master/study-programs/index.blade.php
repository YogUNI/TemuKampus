@extends('layouts.panel')

@section('title', 'Master Data Program Studi')
@section('context', 'Superadmin')

@section('content')
<div
    class="space-y-6"
    x-data="{
        createModalOpen: false,
        editModalOpen: false,
        deleteModalOpen: false,
        activeProdiId: null,
        facultyId: '',
        prodiCode: '',
        prodiName: '',
        degreeLevel: 'S1',
        isActive: true,
        userCount: 0,
        orgCount: 0,
        eventCount: 0,
        openCreateModal() {
            this.facultyId = '{{ $faculties->first()?->id ?? '' }}';
            this.prodiCode = '';
            this.prodiName = '';
            this.degreeLevel = 'S1';
            this.isActive = true;
            this.createModalOpen = true;
            this.$nextTick(() => {
                const el = document.getElementById('create-prodi-code');
                if (el) el.focus();
            });
        },
        openEditModal(id, faculty, code, name, degree, active) {
            this.activeProdiId = id;
            this.facultyId = faculty;
            this.prodiCode = code;
            this.prodiName = name;
            this.degreeLevel = degree || 'S1';
            this.isActive = Boolean(active);
            this.editModalOpen = true;
            this.$nextTick(() => {
                const el = document.getElementById('edit-prodi-name');
                if (el) el.focus();
            });
        },
        openDeleteModal(id, code, name, users, orgs, events) {
            this.activeProdiId = id;
            this.prodiCode = code;
            this.prodiName = name;
            this.userCount = users;
            this.orgCount = orgs;
            this.eventCount = events;
            this.deleteModalOpen = true;
        }
    }"
    x-on:keydown.escape.window="createModalOpen = false; editModalOpen = false; deleteModalOpen = false"
>
    {{-- Header Halaman --}}
    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="font-display text-2xl font-bold tracking-tight text-ink-900 sm:text-3xl">
                Master Data Program Studi
            </h1>
            <p class="mt-1 text-sm text-ink-600">
                Kelola kode 3 digit NIM dan referensi program studi (F-32, BR-02).
            </p>
        </div>

        <button
            type="button"
            x-on:click="openCreateModal()"
            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-control bg-cobalt-500 px-4 py-2 text-sm font-semibold text-white shadow-sticker transition hover:bg-cobalt-600 focus:outline-none focus:ring-2 focus:ring-cobalt-500"
        >
            <x-icon name="plus" :size="16" />
            Tambah Program Studi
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

    {{-- Toolbar Pencarian & Filter Fakultas --}}
    <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4 shadow-card">
        <form method="GET" action="{{ route('admin.master.study-programs.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="relative min-w-[240px] flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-ink-400">
                    <x-icon name="search" :size="16" />
                </span>
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari kode 3 digit atau nama program studi..."
                    aria-label="Cari program studi"
                    class="min-h-11 w-full rounded-control border-[1.5px] border-ink-300 bg-surface pl-9 pr-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-cobalt-500 focus:outline-none"
                >
            </div>

            <div class="w-full sm:w-auto">
                <select
                    name="faculty_id"
                    aria-label="Filter fakultas"
                    class="min-h-11 w-full rounded-control border-[1.5px] border-ink-300 bg-surface px-3 py-2 text-sm text-ink-800 focus:border-cobalt-500 focus:outline-none sm:w-56"
                >
                    <option value="all">Semua Fakultas</option>
                    @foreach ($faculties as $fac)
                        <option value="{{ $fac->id }}" @selected((string) $facultyId === (string) $fac->id)>
                            {{ $fac->name }} ({{ $fac->code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="flex items-center gap-2">
                <button
                    type="submit"
                    class="inline-flex min-h-11 items-center justify-center rounded-control bg-cobalt-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-cobalt-600 focus:outline-none focus:ring-2 focus:ring-cobalt-500"
                >
                    Terapkan
                </button>
                @if ($search !== '' || ($facultyId !== null && $facultyId !== '' && $facultyId !== 'all'))
                    <a
                        href="{{ route('admin.master.study-programs.index') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-3 py-2 text-sm font-semibold text-ink-700 hover:bg-ink-100"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tabel Program Studi --}}
    @if ($studyPrograms->isEmpty())
        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-12 text-center shadow-card">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-surface-100 text-ink-400">
                <x-icon name="graduation-cap" :size="24" />
            </div>
            <h3 class="mt-4 font-heading text-base font-bold text-ink-900">
                Tidak ada program studi ditemukan
            </h3>
            <p class="mt-1 text-sm text-ink-500">
                {{ $search !== '' || ($facultyId !== null && $facultyId !== '' && $facultyId !== 'all') ? 'Coba ubah kata kunci atau filter fakultas.' : 'Belum ada data program studi.' }}
            </p>
        </div>
    @else
        <div class="overflow-hidden rounded-card border-[1.5px] border-ink-200 bg-surface shadow-card">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-ink-200 text-left text-sm">
                    <thead class="bg-surface-100 text-xs font-semibold uppercase tracking-wider text-ink-500">
                        <tr>
                            <th scope="col" class="px-6 py-3.5">Kode</th>
                            <th scope="col" class="px-6 py-3.5">Program Studi</th>
                            <th scope="col" class="px-6 py-3.5">Fakultas</th>
                            <th scope="col" class="px-6 py-3.5">Jenjang</th>
                            <th scope="col" class="px-6 py-3.5">Status</th>
                            <th scope="col" class="px-6 py-3.5">Penggunaan Data</th>
                            <th scope="col" class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-200 bg-surface">
                        @foreach ($studyPrograms as $prodi)
                            <tr class="transition-colors hover:bg-surface-100/60 {{ ! $prodi->is_active ? 'bg-ink-100/40 text-ink-500' : '' }}">
                                <td class="px-6 py-4 whitespace-nowrap font-mono font-bold text-ink-900">
                                    {{ $prodi->code }}
                                </td>
                                <td class="px-6 py-4 font-semibold text-ink-900">
                                    {{ $prodi->name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-ink-700">
                                    {{ $prodi->faculty?->name ?? '-' }}
                                    <span class="text-ink-400">({{ $prodi->faculty?->code ?? '-' }})</span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap font-mono text-xs font-medium text-ink-700">
                                    {{ $prodi->degree_level ?: 'S1' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if ($prodi->is_active)
                                        <x-badge tone="mint" icon="check">Aktif</x-badge>
                                    @else
                                        <x-badge tone="neutral">Nonaktif</x-badge>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-ink-600">
                                    <div class="flex items-center gap-1.5">
                                        <span class="rounded bg-surface-200 px-1.5 py-0.5" title="Mahasiswa terdaftar">{{ $prodi->users_count }} Mhs</span>
                                        <span class="rounded bg-surface-200 px-1.5 py-0.5" title="Organisasi terkait">{{ $prodi->organizations_count }} Org</span>
                                        <span class="rounded bg-surface-200 px-1.5 py-0.5" title="Acara terkait">{{ $prodi->events_count }} Acara</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            x-on:click="openEditModal({{ $prodi->id }}, {{ $prodi->faculty_id }}, '{{ addslashes($prodi->code) }}', '{{ addslashes($prodi->name) }}', '{{ addslashes($prodi->degree_level ?: '') }}', {{ $prodi->is_active ? 1 : 0 }})"
                                            class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-3 py-1.5 text-xs font-semibold text-ink-800 shadow-sticker transition hover:bg-surface-100"
                                        >
                                            <x-icon name="pencil" :size="13" class="mr-1 text-ink-500" />
                                            Ubah
                                        </button>
                                        <button
                                            type="button"
                                            x-on:click="openDeleteModal({{ $prodi->id }}, '{{ addslashes($prodi->code) }}', '{{ addslashes($prodi->name) }}', {{ $prodi->users_count }}, {{ $prodi->organizations_count }}, {{ $prodi->events_count }})"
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

            @if ($studyPrograms->hasPages())
                <div class="border-t border-ink-200 p-4">
                    {{ $studyPrograms->links() }}
                </div>
            @endif
        </div>
    @endif

    {{-- Modal Tambah Program Studi --}}
    <div
        x-show="createModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="create-prodi-modal-title"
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
                class="relative w-full max-w-lg rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-modal"
            >
                <div class="flex items-center justify-between">
                    <h3 id="create-prodi-modal-title" class="font-heading text-lg font-bold text-ink-900">
                        Tambah Program Studi Baru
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

                <form method="POST" action="{{ route('admin.master.study-programs.store') }}" class="mt-4 space-y-4">
                    @csrf

                    <div>
                        <label for="create-prodi-faculty" class="block text-sm font-semibold text-ink-900">
                            Fakultas <span class="text-danger-600">*</span>
                        </label>
                        <select
                            id="create-prodi-faculty"
                            name="faculty_id"
                            x-model="facultyId"
                            required
                            class="mt-1.5 w-full rounded-control border-[1.5px] border-ink-300 bg-surface px-3 py-2 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                        >
                            <option value="">Pilih Fakultas</option>
                            @foreach ($faculties as $fac)
                                <option value="{{ $fac->id }}">{{ $fac->name }} ({{ $fac->code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="create-prodi-code" class="block text-sm font-semibold text-ink-900">
                                Kode Prodi (3 Digit) <span class="text-danger-600">*</span>
                            </label>
                            <input
                                type="text"
                                id="create-prodi-code"
                                name="code"
                                x-model="prodiCode"
                                required
                                maxlength="3"
                                pattern="\d{3}"
                                placeholder="Contoh: 415"
                                class="mt-1.5 w-full font-mono font-bold rounded-control border-[1.5px] border-ink-300 bg-surface p-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-cobalt-500 focus:outline-none"
                            >
                            <p class="mt-1 text-[11px] text-ink-500">Digit 1-3 pada NIM mahasiswa.</p>
                        </div>

                        <div>
                            <label for="create-prodi-degree" class="block text-sm font-semibold text-ink-900">
                                Jenjang Pendidikan
                            </label>
                            <select
                                id="create-prodi-degree"
                                name="degree_level"
                                x-model="degreeLevel"
                                class="mt-1.5 w-full rounded-control border-[1.5px] border-ink-300 bg-surface px-3 py-2.5 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                            >
                                <option value="S1">S1 (Sarjana)</option>
                                <option value="D3">D3 (Diploma)</option>
                                <option value="S2">S2 (Magister)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="create-prodi-name" class="block text-sm font-semibold text-ink-900">
                            Nama Program Studi <span class="text-danger-600">*</span>
                        </label>
                        <input
                            type="text"
                            id="create-prodi-name"
                            name="name"
                            x-model="prodiName"
                            required
                            maxlength="150"
                            placeholder="Contoh: Teknik Informatika"
                            class="mt-1.5 w-full rounded-control border-[1.5px] border-ink-300 bg-surface p-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-cobalt-500 focus:outline-none"
                        >
                    </div>

                    <div class="pt-1">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input
                                type="checkbox"
                                name="is_active"
                                value="1"
                                x-model="isActive"
                                class="rounded border-ink-300 text-cobalt-600 focus:ring-cobalt-500"
                            >
                            <span class="text-sm font-medium text-ink-800">Status Aktif (dapat dipilih untuk acara & akun)</span>
                        </label>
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
                            Simpan Program Studi
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Ubah Program Studi --}}
    <div
        x-show="editModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="edit-prodi-modal-title"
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
                class="relative w-full max-w-lg rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-modal"
            >
                <div class="flex items-center justify-between">
                    <h3 id="edit-prodi-modal-title" class="font-heading text-lg font-bold text-ink-900">
                        Ubah Data Program Studi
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
                    x-bind:action="'{{ url('/admin/master/prodi') }}/' + activeProdiId"
                    class="mt-4 space-y-4"
                >
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="edit-prodi-faculty" class="block text-sm font-semibold text-ink-900">
                            Fakultas <span class="text-danger-600">*</span>
                        </label>
                        <select
                            id="edit-prodi-faculty"
                            name="faculty_id"
                            x-model="facultyId"
                            required
                            class="mt-1.5 w-full rounded-control border-[1.5px] border-ink-300 bg-surface px-3 py-2 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                        >
                            @foreach ($faculties as $fac)
                                <option value="{{ $fac->id }}">{{ $fac->name }} ({{ $fac->code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="edit-prodi-code" class="block text-sm font-semibold text-ink-900">
                                Kode Prodi (3 Digit) <span class="text-danger-600">*</span>
                            </label>
                            <input
                                type="text"
                                id="edit-prodi-code"
                                name="code"
                                x-model="prodiCode"
                                required
                                maxlength="3"
                                pattern="\d{3}"
                                class="mt-1.5 w-full font-mono font-bold rounded-control border-[1.5px] border-ink-300 bg-surface p-3 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                            >
                            <p class="mt-1 text-[11px] text-ink-500">Mengubah kode akan ditolak bila sudah dipakai NIM (F-32).</p>
                        </div>

                        <div>
                            <label for="edit-prodi-degree" class="block text-sm font-semibold text-ink-900">
                                Jenjang Pendidikan
                            </label>
                            <select
                                id="edit-prodi-degree"
                                name="degree_level"
                                x-model="degreeLevel"
                                class="mt-1.5 w-full rounded-control border-[1.5px] border-ink-300 bg-surface px-3 py-2.5 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                            >
                                <option value="S1">S1 (Sarjana)</option>
                                <option value="D3">D3 (Diploma)</option>
                                <option value="S2">S2 (Magister)</option>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label for="edit-prodi-name" class="block text-sm font-semibold text-ink-900">
                            Nama Program Studi <span class="text-danger-600">*</span>
                        </label>
                        <input
                            type="text"
                            id="edit-prodi-name"
                            name="name"
                            x-model="prodiName"
                            required
                            maxlength="150"
                            class="mt-1.5 w-full rounded-control border-[1.5px] border-ink-300 bg-surface p-3 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                        >
                    </div>

                    <div class="pt-1">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input
                                type="checkbox"
                                name="is_active"
                                value="1"
                                x-model="isActive"
                                class="rounded border-ink-300 text-cobalt-600 focus:ring-cobalt-500"
                            >
                            <span class="text-sm font-medium text-ink-800">Status Aktif</span>
                        </label>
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

    {{-- Modal Hapus Program Studi --}}
    <div
        x-show="deleteModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="delete-prodi-modal-title"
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
                        <h3 id="delete-prodi-modal-title" class="font-heading text-lg font-bold text-ink-900">
                            Hapus Program Studi?
                        </h3>
                        <p class="text-xs text-ink-500">
                            Aturan F-32: tidak dapat dihapus jika masih digunakan data pengguna, organisasi, atau acara.
                        </p>
                    </div>
                </div>

                <div class="mt-4 rounded-control border border-ink-200 bg-surface-100 p-3">
                    <p class="text-sm font-bold text-ink-900" x-text="prodiName + ' (' + prodiCode + ')'"></p>
                    <div class="mt-1 flex items-center gap-2 text-xs text-ink-600">
                        <span x-text="userCount + ' Mahasiswa'"></span>
                        <span>•</span>
                        <span x-text="orgCount + ' Organisasi'"></span>
                        <span>•</span>
                        <span x-text="eventCount + ' Acara'"></span>
                    </div>
                </div>

                <template x-if="userCount > 0 || orgCount > 0 || eventCount > 0">
                    <div class="mt-3 rounded-control border border-danger-300 bg-danger-50 p-3 text-xs text-danger-900">
                        <p class="font-semibold text-danger-800">Penghapusan akan ditolak!</p>
                        <p class="mt-0.5">Program studi ini masih terhubung dengan data lain. Gunakan opsi nonaktifkan status program studi sebagai gantinya.</p>
                    </div>
                </template>

                <form
                    method="POST"
                    x-bind:action="'{{ url('/admin/master/prodi') }}/' + activeProdiId"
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
                        x-bind:disabled="userCount > 0 || orgCount > 0 || eventCount > 0"
                        class="inline-flex min-h-11 items-center justify-center rounded-control bg-danger-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-danger-700 disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <x-icon name="trash" :size="16" class="mr-1.5" />
                        Ya, Hapus Program Studi
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

