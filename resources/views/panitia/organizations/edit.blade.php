@extends('layouts.panel')

@section('title', 'Ubah Profil ' . $organization->name)

@section('content')
<div class="mx-auto w-full max-w-4xl p-4 sm:p-6 lg:p-8">

    {{-- Breadcrumb & Back Link --}}
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-sm text-ink-500">
            <a href="{{ url('/panitia') }}" class="hover:text-cobalt-600">Panitia</a>
            <span aria-hidden="true">/</span>
            <span class="font-medium text-ink-900 truncate max-w-xs">{{ $organization->name }}</span>
            <span aria-hidden="true">/</span>
            <span class="text-ink-600">Ubah Profil</span>
        </nav>

        <a
            href="{{ route('organizations.show', $organization) }}"
            target="_blank"
            rel="noopener"
            class="inline-flex items-center gap-1.5 text-sm font-medium text-cobalt-600 hover:text-cobalt-700 hover:underline"
        >
            <span>Lihat profil publik</span>
            <x-icon name="external-link" :size="14" />
        </a>
    </div>

    {{-- Flash Status Notifikasi --}}
    @if (session('status') || session('success'))
        <div class="mb-6 flex items-center gap-3 rounded-card border border-mint-200 bg-mint-50 p-4 text-mint-900 shadow-xs" role="status">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-control bg-mint-500 text-white">
                <x-icon name="check" :size="18" />
            </span>
            <div>
                <p class="font-medium">{{ session('status') ?? session('success') }}</p>
            </div>
        </div>
    @endif

    @if (session('error'))
        <div class="mb-6 flex items-center gap-3 rounded-card border border-danger-200 bg-danger-50 p-4 text-danger-900 shadow-xs" role="alert">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-control bg-danger-500 text-white">
                <x-icon name="circle-x" :size="18" />
            </span>
            <div>
                <p class="font-medium">{{ session('error') }}</p>
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-6 flex items-start gap-3 rounded-card border border-danger-200 bg-danger-50 p-4 text-sm text-danger-900 shadow-xs">
            <x-icon name="triangle-alert" :size="18" class="mt-0.5 shrink-0 text-danger-700" />
            <div>
                <p class="font-semibold">Terjadi kesalahan pada pengisian formulir:</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5 text-xs">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    {{-- Header Halaman --}}
    <div class="mb-8">
        <h1 class="font-display text-2xl font-bold tracking-tight text-ink-900 sm:text-3xl">
            Ubah Profil Organisasi
        </h1>
        <p class="mt-1 text-sm text-ink-600 sm:text-base">
            Perbarui nama, logo, deskripsi, dan informasi kontak publik organisasi Anda.
        </p>
        <a
            href="{{ route('organizer.organization.members.index', $organization) }}"
            class="mt-3 inline-flex min-h-10 items-center gap-1.5 rounded-control border-[1.5px] border-ink-900 bg-surface px-3 py-1.5 text-sm font-semibold text-ink-900 shadow-sticker-press transition hover:bg-ink-100"
        >
            <x-icon name="users" :size="15" />
            {{ __('organization.members.learn_more') }}
        </a>
    </div>

    <form
        action="{{ route('organizer.organization.update', $organization) }}"
        method="post"
        enctype="multipart/form-data"
        class="space-y-8"
        x-data="{
            charCount: {{ mb_strlen(old('description', $organization->description ?? '')) }},
            logoPreview: null,
            previewLogo(event) {
                const file = event.target.files[0];
                if (file) {
                    this.logoPreview = URL.createObjectURL(file);
                }
            }
        }"
    >
        @csrf
        @method('put')

        {{-- Kartu 1: Informasi Tetap (Read-Only) --}}
        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-xs sm:p-7">
            <h2 class="font-display text-lg font-semibold text-ink-900">
                Informasi Sistem (Read-Only)
            </h2>
            <p class="mt-1 text-xs text-ink-500 sm:text-sm">
                Informasi di bawah ini dikelola oleh sistem dan administrator TemuKampus demi stabilitas tautan dan validitas kelembagaan.
            </p>

            <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
                {{-- Slug / URL Publik --}}
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold uppercase tracking-wider text-ink-500">
                        Tautan Publik Organisasi
                    </label>
                    <div class="mt-1 flex items-center rounded-control border border-ink-200 bg-ink-50 px-3.5 py-2.5 text-sm text-ink-700">
                        <span class="text-ink-400 select-none">temukampus.test/o/</span>
                        <span class="font-medium text-ink-900">{{ $organization->slug }}</span>
                    </div>
                    <p class="mt-1.5 text-xs text-ink-500">
                        Slug tidak berubah otomatis saat nama diubah agar tautan yang sudah disebarkan tidak rusak.
                    </p>
                </div>

                {{-- Tipe Organisasi --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-ink-500">
                        Tipe Organisasi
                    </label>
                    <div class="mt-1 flex items-center gap-2 rounded-control border border-ink-200 bg-ink-50 px-3.5 py-2.5 text-sm text-ink-700">
                        <span class="font-medium text-ink-900">{{ $organization->type->label() }}</span>
                    </div>
                </div>

                {{-- Status --}}
                <div>
                    <label class="block text-xs font-semibold uppercase tracking-wider text-ink-500">
                        Status Organisasi
                    </label>
                    <div class="mt-1 flex items-center gap-2 rounded-control border border-ink-200 bg-ink-50 px-3.5 py-2 text-sm">
                        <x-badge :tone="$organization->isActive() ? 'mint' : 'danger'">
                            {{ $organization->status->label() }}
                        </x-badge>
                    </div>
                </div>

                {{-- Fakultas / Prodi jika ada --}}
                @if ($organization->faculty)
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-ink-500">
                            Fakultas
                        </label>
                        <div class="mt-1 rounded-control border border-ink-200 bg-ink-50 px-3.5 py-2.5 text-sm font-medium text-ink-900">
                            {{ $organization->faculty->name }}
                        </div>
                    </div>
                @endif

                @if ($organization->studyProgram)
                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-ink-500">
                            Program Studi
                        </label>
                        <div class="mt-1 rounded-control border border-ink-200 bg-ink-50 px-3.5 py-2.5 text-sm font-medium text-ink-900">
                            {{ $organization->studyProgram->name }}
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Kartu 2: Identitas & Deskripsi --}}
        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-xs sm:p-7">
            <h2 class="font-display text-lg font-semibold text-ink-900">
                Identitas Organisasi
            </h2>
            <p class="mt-1 text-xs text-ink-500 sm:text-sm">
                Nama resmi dan penjelasan singkat tentang organisasi Anda.
            </p>

            <div class="mt-5 space-y-5">
                {{-- Nama Organisasi --}}
                <div>
                    <label for="name" class="block text-sm font-semibold text-ink-900">
                        Nama Organisasi <span class="text-danger-600">*</span>
                    </label>
                    <input
                        type="text"
                        name="name"
                        id="name"
                        required
                        value="{{ old('name', $organization->name) }}"
                        class="mt-1.5 block w-full min-h-11 rounded-control border-[1.5px] px-3.5 py-2.5 text-sm text-ink-900 transition-colors focus:border-cobalt-500 focus:outline-none focus:ring-2 focus:ring-cobalt-500/20 @error('name') border-danger-500 bg-danger-50/30 @else border-ink-200 bg-surface @enderror"
                        placeholder="Contoh: Himpunan Mahasiswa Teknik Informatika"
                    >
                    @error('name')
                        <p class="mt-1.5 text-xs font-medium text-danger-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Deskripsi --}}
                <div>
                    <div class="flex items-center justify-between">
                        <label for="description" class="block text-sm font-semibold text-ink-900">
                            Deskripsi Singkat
                        </label>
                        <span class="text-xs text-ink-500" x-text="`${charCount}/1000`"></span>
                    </div>
                    <textarea
                        name="description"
                        id="description"
                        rows="4"
                        maxlength="1000"
                        x-on:input="charCount = $event.target.value.length"
                        class="mt-1.5 block w-full rounded-control border-[1.5px] px-3.5 py-2.5 text-sm text-ink-900 transition-colors focus:border-cobalt-500 focus:outline-none focus:ring-2 focus:ring-cobalt-500/20 @error('description') border-danger-500 bg-danger-50/30 @else border-ink-200 bg-surface @enderror"
                        placeholder="Jelaskan secara singkat mengenai bidang, kegiatan, atau visi organisasi Anda..."
                    >{{ old('description', $organization->description) }}</textarea>
                    <p class="mt-1.5 text-xs text-ink-500">Maksimal 1.000 karakter teks biasa.</p>
                    @error('description')
                        <p class="mt-1.5 text-xs font-medium text-danger-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        {{-- Kartu 3: Logo Organisasi --}}
        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-xs sm:p-7">
            <h2 class="font-display text-lg font-semibold text-ink-900">
                Logo Organisasi
            </h2>
            <p class="mt-1 text-xs text-ink-500 sm:text-sm">
                Format JPG, PNG, atau WebP. Maksimal 1 MB dengan dimensi minimal 256x256 piksel.
            </p>

            <div class="mt-5 flex flex-col gap-6 sm:flex-row sm:items-center">
                {{-- Pratinjau Logo --}}
                <div class="relative shrink-0">
                    <template x-if="logoPreview">
                        <img
                            x-bind:src="logoPreview"
                            alt="Pratinjau logo baru"
                            class="h-28 w-28 rounded-card border-[1.5px] border-cobalt-500 object-cover bg-surface shadow-xs"
                        >
                    </template>
                    <template x-if="!logoPreview">
                        <div>
                            @if ($organization->logo_path)
                                <img
                                    src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($organization->logo_path) }}"
                                    alt="Logo {{ $organization->name }}"
                                    class="h-28 w-28 rounded-card border-[1.5px] border-ink-200 object-cover bg-surface shadow-xs"
                                >
                            @else
                                <div
                                    class="flex h-28 w-28 items-center justify-center rounded-card border-[1.5px] border-ink-200 bg-cobalt-500 font-display text-3xl font-bold tracking-tight text-white shadow-xs"
                                    aria-hidden="true"
                                >
                                    <span>{{ $organization->initials() }}</span>
                                </div>
                            @endif
                        </div>
                    </template>
                </div>

                {{-- Input File --}}
                <div class="flex-1">
                    <label for="logo" class="block text-sm font-semibold text-ink-900">
                        Unggah Logo Baru
                    </label>
                    <input
                        type="file"
                        name="logo"
                        id="logo"
                        accept="image/jpeg,image/png,image/webp"
                        x-on:change="previewLogo($event)"
                        class="mt-2 block w-full text-sm text-ink-600 file:mr-4 file:rounded-control file:border-0 file:bg-cobalt-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-cobalt-700 hover:file:bg-cobalt-100"
                    >
                    <p class="mt-1.5 text-xs text-ink-500">
                        Gambar akan dipotong otomatis menjadi persegi (1:1) dan dikonversi ke format WebP untuk performa maksimal.
                    </p>
                    @error('logo')
                        <p class="mt-1.5 text-xs font-medium text-danger-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        {{-- Kartu 4: Kontak Publik & Media Sosial --}}
        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-xs sm:p-7">
            <h2 class="font-display text-lg font-semibold text-ink-900">
                Kontak Publik
            </h2>
            <p class="mt-1 text-xs text-ink-500 sm:text-sm">
                Informasi ini akan ditampilkan pada profil publik agar calon peserta dapat menghubungi panitia.
            </p>

            <div class="mt-5 grid grid-cols-1 gap-5 sm:grid-cols-2">
                {{-- Instagram Handle --}}
                <div>
                    <label for="instagram" class="block text-sm font-semibold text-ink-900">
                        Akun Instagram
                    </label>
                    <div class="mt-1.5 flex rounded-control border-[1.5px] border-ink-200 bg-surface shadow-xs focus-within:border-cobalt-500 focus-within:ring-2 focus-within:ring-cobalt-500/20">
                        <span class="inline-flex items-center px-3 text-sm text-ink-400 select-none bg-ink-50 border-r border-ink-200 rounded-l-[10px]">
                            &#64;
                        </span>
                        <input
                            type="text"
                            name="instagram"
                            id="instagram"
                            value="{{ old('instagram', $organization->instagram) }}"
                            maxlength="30"
                            class="block w-full min-h-11 border-0 bg-transparent px-3.5 py-2.5 text-sm text-ink-900 focus:outline-none"
                            placeholder="username_organisasi"
                        >
                    </div>
                    <p class="mt-1.5 text-xs text-ink-500">Tanpa simbol &#64; (maks. 30 karakter).</p>
                    @error('instagram')
                        <p class="mt-1.5 text-xs font-medium text-danger-600">{{ $message }}</p>
                    @enderror
                </div>

                {{-- Contact Email --}}
                <div>
                    <label for="contact_email" class="block text-sm font-semibold text-ink-900">
                        Email Kontak Resmi
                    </label>
                    <input
                        type="email"
                        name="contact_email"
                        id="contact_email"
                        value="{{ old('contact_email', $organization->contact_email) }}"
                        class="mt-1.5 block w-full min-h-11 rounded-control border-[1.5px] px-3.5 py-2.5 text-sm text-ink-900 transition-colors focus:border-cobalt-500 focus:outline-none focus:ring-2 focus:ring-cobalt-500/20 @error('contact_email') border-danger-500 bg-danger-50/30 @else border-ink-200 bg-surface @enderror"
                        placeholder="kontak@organisasi.com"
                    >
                    <p class="mt-1.5 text-xs text-ink-500">Email resmi yang dapat dihubungi publik.</p>
                    @error('contact_email')
                        <p class="mt-1.5 text-xs font-medium text-danger-600">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        {{-- Tombol Aksi --}}
        <div class="flex flex-wrap items-center justify-end gap-3 pt-4 border-t border-ink-200">
            <a
                href="{{ route('organizations.show', $organization) }}"
                class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-200 bg-surface px-5 py-2.5 text-sm font-medium text-ink-700 transition-colors hover:bg-ink-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500"
            >
                Batal
            </a>

            <button
                type="submit"
                class="inline-flex min-h-11 items-center justify-center rounded-control bg-cobalt-500 px-6 py-2.5 text-sm font-medium text-white shadow-sticker transition-colors hover:bg-cobalt-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500"
            >
                Simpan Perubahan
            </button>
        </div>
    </form>
</div>
@endsection

