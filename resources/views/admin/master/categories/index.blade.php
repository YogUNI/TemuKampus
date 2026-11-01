@extends('layouts.panel')

@section('title', 'Master Data Kategori Acara')
@section('context', 'Superadmin')

@section('content')
<div
    class="space-y-6"
    x-data="{
        createModalOpen: false,
        editModalOpen: false,
        deleteModalOpen: false,
        activeCategoryId: null,
        categoryName: '',
        categorySortOrder: 0,
        eventCount: 0,
        openCreateModal() {
            this.categoryName = '';
            this.categorySortOrder = 0;
            this.createModalOpen = true;
            this.$nextTick(() => {
                const el = document.getElementById('create-category-name');
                if (el) el.focus();
            });
        },
        openEditModal(id, name, sortOrder) {
            this.activeCategoryId = id;
            this.categoryName = name;
            this.categorySortOrder = sortOrder;
            this.editModalOpen = true;
            this.$nextTick(() => {
                const el = document.getElementById('edit-category-name');
                if (el) el.focus();
            });
        },
        openDeleteModal(id, name, events) {
            this.activeCategoryId = id;
            this.categoryName = name;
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
                Master Data Kategori Acara
            </h1>
            <p class="mt-1 text-sm text-ink-600">
                Kelola kategori taksonomi dan urutan filter acara kampus (F-32).
            </p>
        </div>

        <button
            type="button"
            x-on:click="openCreateModal()"
            class="inline-flex min-h-11 items-center justify-center gap-2 rounded-control bg-cobalt-500 px-4 py-2 text-sm font-semibold text-white shadow-sticker transition hover:bg-cobalt-600 focus:outline-none focus:ring-2 focus:ring-cobalt-500"
        >
            <x-icon name="plus" :size="16" />
            Tambah Kategori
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
        <form method="GET" action="{{ route('admin.master.categories.index') }}" class="flex flex-col gap-3 sm:flex-row sm:items-center">
            <div class="relative min-w-[240px] flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-ink-400">
                    <x-icon name="search" :size="16" />
                </span>
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari nama atau slug kategori..."
                    aria-label="Cari kategori"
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
                        href="{{ route('admin.master.categories.index') }}"
                        class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-3 py-2 text-sm font-semibold text-ink-700 hover:bg-ink-100"
                    >
                        Reset
                    </a>
                @endif
            </div>
        </form>
    </div>

    {{-- Tabel Kategori --}}
    @if ($categories->isEmpty())
        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-12 text-center shadow-card">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-surface-100 text-ink-400">
                <x-icon name="layers" :size="24" />
            </div>
            <h3 class="mt-4 font-heading text-base font-bold text-ink-900">
                Tidak ada kategori ditemukan
            </h3>
            <p class="mt-1 text-sm text-ink-500">
                {{ $search !== '' ? 'Coba ubah kata kunci pencarian.' : 'Belum ada data kategori yang tersimpan.' }}
            </p>
        </div>
    @else
        <div class="overflow-hidden rounded-card border-[1.5px] border-ink-200 bg-surface shadow-card">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-ink-200 text-left text-sm">
                    <thead class="bg-surface-100 text-xs font-semibold uppercase tracking-wider text-ink-500">
                        <tr>
                            <th scope="col" class="px-6 py-3.5">Urutan</th>
                            <th scope="col" class="px-6 py-3.5">Nama Kategori</th>
                            <th scope="col" class="px-6 py-3.5">Slug URL</th>
                            <th scope="col" class="px-6 py-3.5">Jumlah Acara</th>
                            <th scope="col" class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-ink-200 bg-surface">
                        @foreach ($categories as $cat)
                            <tr class="transition-colors hover:bg-surface-100/60">
                                <td class="px-6 py-4 whitespace-nowrap font-mono text-xs font-semibold text-ink-700">
                                    {{ $cat->sort_order }}
                                </td>
                                <td class="px-6 py-4 font-semibold text-ink-900">
                                    {{ $cat->name }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap font-mono text-xs text-ink-500">
                                    {{ $cat->slug }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-ink-600">
                                    <span class="rounded bg-surface-200 px-2 py-0.5 font-medium text-ink-700">
                                        {{ $cat->events_count }} Acara
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <button
                                            type="button"
                                            x-on:click="openEditModal({{ $cat->id }}, '{{ addslashes($cat->name) }}', {{ $cat->sort_order }})"
                                            class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-3 py-1.5 text-xs font-semibold text-ink-800 shadow-sticker transition hover:bg-surface-100"
                                        >
                                            <x-icon name="pencil" :size="13" class="mr-1 text-ink-500" />
                                            Ubah
                                        </button>
                                        <button
                                            type="button"
                                            x-on:click="openDeleteModal({{ $cat->id }}, '{{ addslashes($cat->name) }}', {{ $cat->events_count }})"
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

            @if ($categories->hasPages())
                <div class="border-t border-ink-200 p-4">
                    {{ $categories->links() }}
                </div>
            @endif
        </div>
    @endif

    {{-- Modal Tambah Kategori --}}
    <div
        x-show="createModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="create-cat-modal-title"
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
                    <h3 id="create-cat-modal-title" class="font-heading text-lg font-bold text-ink-900">
                        Tambah Kategori Baru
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

                <form method="POST" action="{{ route('admin.master.categories.store') }}" class="mt-4 space-y-4">
                    @csrf

                    <div>
                        <label for="create-category-name" class="block text-sm font-semibold text-ink-900">
                            Nama Kategori <span class="text-danger-600">*</span>
                        </label>
                        <input
                            type="text"
                            id="create-category-name"
                            name="name"
                            x-model="categoryName"
                            required
                            maxlength="60"
                            placeholder="Contoh: Workshop & Pelatihan"
                            class="mt-1.5 w-full rounded-control border-[1.5px] border-ink-300 bg-surface p-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-cobalt-500 focus:outline-none"
                        >
                        <p class="mt-1 text-xs text-ink-500">Slug URL akan dihasilkan secara otomatis (F-32).</p>
                    </div>

                    <div>
                        <label for="create-category-sort" class="block text-sm font-semibold text-ink-900">
                            Urutan Tampil (Sort Order)
                        </label>
                        <input
                            type="number"
                            id="create-category-sort"
                            name="sort_order"
                            x-model="categorySortOrder"
                            min="0"
                            class="mt-1.5 w-full font-mono rounded-control border-[1.5px] border-ink-300 bg-surface p-3 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                        >
                        <p class="mt-1 text-xs text-ink-500">Angka lebih kecil tampil lebih awal pada filter katalog.</p>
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
                            Simpan Kategori
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal Ubah Kategori --}}
    <div
        x-show="editModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="edit-cat-modal-title"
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
                    <h3 id="edit-cat-modal-title" class="font-heading text-lg font-bold text-ink-900">
                        Ubah Data Kategori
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
                    x-bind:action="'{{ url('/admin/master/kategori') }}/' + activeCategoryId"
                    class="mt-4 space-y-4"
                >
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="edit-category-name" class="block text-sm font-semibold text-ink-900">
                            Nama Kategori <span class="text-danger-600">*</span>
                        </label>
                        <input
                            type="text"
                            id="edit-category-name"
                            name="name"
                            x-model="categoryName"
                            required
                            maxlength="60"
                            class="mt-1.5 w-full rounded-control border-[1.5px] border-ink-300 bg-surface p-3 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                        >
                    </div>

                    <div>
                        <label for="edit-category-sort" class="block text-sm font-semibold text-ink-900">
                            Urutan Tampil (Sort Order)
                        </label>
                        <input
                            type="number"
                            id="edit-category-sort"
                            name="sort_order"
                            x-model="categorySortOrder"
                            min="0"
                            class="mt-1.5 w-full font-mono rounded-control border-[1.5px] border-ink-300 bg-surface p-3 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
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

    {{-- Modal Hapus Kategori --}}
    <div
        x-show="deleteModalOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-y-auto"
        role="dialog"
        aria-modal="true"
        aria-labelledby="delete-cat-modal-title"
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
                        <h3 id="delete-cat-modal-title" class="font-heading text-lg font-bold text-ink-900">
                            Hapus Kategori?
                        </h3>
                        <p class="text-xs text-ink-500">
                            Aturan F-32: tidak dapat dihapus bila masih digunakan oleh acara.
                        </p>
                    </div>
                </div>

                <div class="mt-4 rounded-control border border-ink-200 bg-surface-100 p-3">
                    <p class="text-sm font-bold text-ink-900" x-text="categoryName"></p>
                    <div class="mt-1 text-xs text-ink-600">
                        <span x-text="eventCount + ' Acara terkait'"></span>
                    </div>
                </div>

                <template x-if="eventCount > 0">
                    <div class="mt-3 rounded-control border border-danger-300 bg-danger-50 p-3 text-xs text-danger-900">
                        <p class="font-semibold text-danger-800">Penghapusan akan ditolak!</p>
                        <p class="mt-0.5">Kategori ini masih digunakan oleh acara. Alihkan atau perbarui acara ke kategori lain terlebih dahulu.</p>
                    </div>
                </template>

                <form
                    method="POST"
                    x-bind:action="'{{ url('/admin/master/kategori') }}/' + activeCategoryId"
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
                        x-bind:disabled="eventCount > 0"
                        class="inline-flex min-h-11 items-center justify-center rounded-control bg-danger-600 px-4 py-2 text-sm font-semibold text-white transition hover:bg-danger-700 disabled:opacity-50 disabled:cursor-not-allowed"
                    >
                        <x-icon name="trash" :size="16" class="mr-1.5" />
                        Ya, Hapus Kategori
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

