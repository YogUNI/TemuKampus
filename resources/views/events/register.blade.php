@extends('layouts.app')

@section('title', __('registration.form.title') . ' — ' . $event->title)

@section('content')
<div class="mx-auto w-full max-w-[760px] px-4 py-6 sm:px-6 sm:py-10 lg:px-8 space-y-6 sm:space-y-8 pb-32 sm:pb-12">
    {{-- Navigasi Kembali --}}
    <div>
        <a href="{{ route('events.show', $event->slug) }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-cobalt-600 hover:text-cobalt-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500 rounded">
            <x-icon name="arrow-left" :size="16" />
            <span>{{ __('registration.form.back_to_event') }}</span>
        </a>
    </div>

    {{-- Judul Halaman --}}
    <div>
        <h1 class="font-display text-2xl sm:text-3xl font-bold text-ink-900 tracking-tight">
            {{ __('registration.form.title') }}
        </h1>
        <p class="mt-1.5 text-sm sm:text-base text-ink-600">
            {{ __('registration.form.subtitle') }}
        </p>
    </div>

    {{-- Alert Notifikasi / Warning --}}
    @if (session('warning'))
        <div class="rounded-card border border-warning-200 bg-warning-50 p-4 text-warning-800 flex items-start gap-3">
            <x-icon name="alert-circle" :size="20" class="mt-0.5 text-warning-600 flex-shrink-0" />
            <div class="text-sm leading-relaxed">{{ session('warning') }}</div>
        </div>
    @endif

    @if ($errors->has('registration'))
        <div class="rounded-card border border-danger-200 bg-danger-50 p-4 text-danger-800 flex items-start gap-3">
            <x-icon name="alert-circle" :size="20" class="mt-0.5 text-danger-600 flex-shrink-0" />
            <div class="text-sm leading-relaxed">{{ $errors->first('registration') }}</div>
        </div>
    @endif

    {{-- Form Pendaftaran --}}
    <form
        action="{{ route('registrations.store', $event->slug) }}"
        method="POST"
        enctype="multipart/form-data"
        x-data="registrationForm()"
        @submit="handleSubmit($event)"
        class="space-y-6 sm:space-y-8"
    >
        @csrf

        {{-- 1. Ringkasan Acara --}}
        <x-card padded="true">
            <div class="flex items-start gap-4 sm:gap-5">
                {{-- Poster Thumbnail --}}
                <div class="w-16 sm:w-20 aspect-[4/5] rounded-lg overflow-hidden bg-ink-100 border border-ink-200 flex-shrink-0">
                    <img
                        src="{{ $event->posterUrl() ?? $event->posterFallbackUrl() }}"
                        alt="{{ $event->posterAlt() }}"
                        class="w-full h-full object-cover"
                        loading="lazy"
                    />
                </div>

                <div class="flex-1 min-w-0">
                    {{-- Penyelenggara --}}
                    <div class="flex items-center gap-2 text-xs sm:text-sm font-medium text-ink-600">
                        @if ($event->organization->logo_path)
                            <img src="{{ Storage::url($event->organization->logo_path) }}" alt="{{ $event->organization->name }}" class="w-4 h-4 rounded object-cover" />
                        @endif
                        <span class="truncate">{{ $event->organization->name }}</span>
                    </div>

                    {{-- Judul Acara --}}
                    <h2 class="mt-1 font-display text-base sm:text-lg font-semibold text-ink-900 leading-snug line-clamp-2">
                        {{ $event->title }}
                    </h2>

                    {{-- Tanggal & Waktu --}}
                    <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs sm:text-sm text-ink-600">
                        <span class="inline-flex items-center gap-1.5">
                            <x-icon name="calendar" :size="14" class="text-ink-400" />
                            <span>{{ $event->start_at->translatedFormat('l, d F Y') }}</span>
                        </span>
                        <span class="inline-flex items-center gap-1.5">
                            <x-icon name="clock" :size="14" class="text-ink-400" />
                            <span>{{ $event->start_at->format('H:i') }} WIB</span>
                        </span>
                    </div>

                    {{-- Lokasi / Format --}}
                    <div class="mt-1.5 flex items-center gap-1.5 text-xs sm:text-sm text-ink-600">
                        <x-icon name="{{ $event->format->value === 'online' ? 'globe' : 'map-pin' }}" :size="14" class="text-ink-400" />
                        <span class="truncate">{{ $event->format->value === 'online' ? 'Online (Tautan pertemuan dibagikan di tiket)' : ($event->location_name ?? 'Kampus Meruya') }}</span>
                    </div>

                    {{-- Badges --}}
                    <div class="mt-3 flex flex-wrap items-center gap-2">
                        @if ($event->category)
                            <span class="inline-flex items-center rounded-full bg-ink-100 px-2.5 py-0.5 text-xs font-medium text-ink-700">
                                {{ $event->category->name }}
                            </span>
                        @endif
                        @if ($event->skp_points > 0)
                            <span class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 border border-emerald-200">
                                {{ $event->skp_points }} SKP
                            </span>
                        @endif
                        <span class="inline-flex items-center rounded-full {{ $event->is_paid ? 'bg-signal-50 text-signal-700 border border-signal-200' : 'bg-cobalt-50 text-cobalt-700 border border-cobalt-200' }} px-2.5 py-0.5 text-xs font-semibold">
                            {{ $event->is_paid ? App\Support\Rupiah::format($event->price) : 'Gratis' }}
                        </span>
                    </div>
                </div>
            </div>
        </x-card>

        {{-- 2. Data Peserta (Read-only) --}}
        <x-card padded="true">
            <div class="flex items-center justify-between gap-4">
                <div>
                    <h2 class="font-display text-lg font-semibold text-ink-900">
                        {{ __('registration.form.participant_data') }}
                    </h2>
                    <p class="mt-0.5 text-xs sm:text-sm text-ink-600">
                        {{ __('registration.form.participant_data_help') }}
                    </p>
                </div>
                <a href="{{ route('profile.show') }}" target="_blank" class="inline-flex min-h-9 items-center gap-1 text-xs sm:text-sm font-medium text-cobalt-600 hover:text-cobalt-700 hover:underline">
                    <span>{{ __('registration.form.edit_profile') }}</span>
                    <x-icon name="external-link" :size="13" />
                </a>
            </div>

            <div class="mt-4 pt-4 border-t border-ink-100 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                {{-- Nama --}}
                <div class="rounded-lg bg-canvas/60 p-3 border border-ink-100">
                    <span class="text-xs font-medium text-ink-500 uppercase tracking-wider block">{{ __('registration.form.name') }}</span>
                    <span class="font-semibold text-ink-900 mt-0.5 block truncate">{{ $user->name }}</span>
                </div>

                {{-- Email --}}
                <div class="rounded-lg bg-canvas/60 p-3 border border-ink-100">
                    <span class="text-xs font-medium text-ink-500 uppercase tracking-wider block">{{ __('registration.form.email') }}</span>
                    <span class="font-semibold text-ink-900 mt-0.5 block truncate">{{ $user->email }}</span>
                </div>

                {{-- Nomor WhatsApp --}}
                <div class="rounded-lg bg-canvas/60 p-3 border border-ink-100">
                    <span class="text-xs font-medium text-ink-500 uppercase tracking-wider block">{{ __('registration.form.phone') }}</span>
                    <span class="font-mono font-semibold text-ink-900 mt-0.5 block">{{ $user->phone ?? '–' }}</span>
                </div>

                {{-- NIM / Status --}}
                <div class="rounded-lg bg-canvas/60 p-3 border border-ink-100">
                    <span class="text-xs font-medium text-ink-500 uppercase tracking-wider block">{{ $user->isUmbStudent() ? __('registration.form.nim') : 'Tipe Akun' }}</span>
                    <span class="font-mono font-semibold text-ink-900 mt-0.5 block">
                        {{ $user->isUmbStudent() ? ($user->nim ?? '–') : __('registration.form.external_account') }}
                    </span>
                </div>

                @if ($user->isUmbStudent())
                    {{-- Program Studi & Angkatan --}}
                    <div class="rounded-lg bg-canvas/60 p-3 border border-ink-100">
                        <span class="text-xs font-medium text-ink-500 uppercase tracking-wider block">{{ __('registration.form.study_program') }}</span>
                        <span class="font-semibold text-ink-900 mt-0.5 block">
                            {{ $user->studyProgram?->name ?? '–' }}
                            @if ($user->cohort_year)
                                <span class="text-ink-600 font-normal">({{ __('registration.form.cohort') }} {{ $user->cohort_year }})</span>
                            @endif
                        </span>
                    </div>

                    {{-- Fakultas --}}
                    <div class="rounded-lg bg-canvas/60 p-3 border border-ink-100">
                        <span class="text-xs font-medium text-ink-500 uppercase tracking-wider block">{{ __('registration.form.faculty') }}</span>
                        <span class="font-semibold text-ink-900 mt-0.5 block">
                            {{ $user->studyProgram?->faculty?->name ?? '–' }}
                        </span>
                    </div>
                @endif
            </div>
        </x-card>

        {{-- 3. Bagian Pembayaran (Hanya Event Berbayar) --}}
        @if ($event->is_paid)
            <x-card padded="true" class="space-y-5">
                <div>
                    <h2 class="font-display text-lg font-semibold text-ink-900">
                        {{ __('registration.form.payment_instruction') }}
                    </h2>
                    <p class="mt-0.5 text-xs sm:text-sm text-ink-600">
                        {{ __('registration.form.transfer_exact', ['amount' => App\Support\Rupiah::format($amountDue)]) }}
                    </p>
                </div>

                {{-- Highlight Nominal Tepat --}}
                <div class="rounded-card border-2 border-dashed border-signal-500/40 bg-signal-50/40 p-4 sm:p-5">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div>
                            <span class="text-xs font-bold text-signal-700 uppercase tracking-wider block">
                                {{ __('registration.form.total_amount') }}
                            </span>
                            <div class="mt-1 font-mono text-2xl sm:text-3xl font-bold text-ink-900 tracking-tight">
                                {{ App\Support\Rupiah::format($amountDue) }}
                            </div>
                        </div>

                        {{-- Tombol Salin Nominal --}}
                        <div class="flex-shrink-0">
                            <x-button
                                type="button"
                                variant="secondary"
                                size="sm"
                                @click="copyText('{{ $amountDue }}', 'amount')"
                                class="w-full sm:w-auto"
                            >
                                <span x-show="!copiedAmount" class="inline-flex items-center gap-1.5">
                                    <x-icon name="copy" :size="15" />
                                    <span>{{ __('registration.form.copy') }} Nominal</span>
                                </span>
                                <span x-show="copiedAmount" x-cloak class="inline-flex items-center gap-1.5 text-emerald-600">
                                    <x-icon name="check" :size="15" />
                                    <span>{{ __('registration.form.copied') }}</span>
                                </span>
                            </x-button>
                        </div>
                    </div>

                    {{-- Rincian Harga Tiket & Kode Unik --}}
                    <div class="mt-3 pt-3 border-t border-signal-200/50 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-ink-600">
                        <span>{{ __('registration.form.base_price') }}: <strong>{{ App\Support\Rupiah::format($event->price) }}</strong></span>
                        @if ($event->use_unique_code && $uniqueCode > 0)
                            <span>{{ __('registration.form.unique_code') }}: <strong class="text-signal-700">+{{ $uniqueCode }}</strong></span>
                        @endif
                    </div>

                    @if ($event->use_unique_code && $uniqueCode > 0)
                        <p class="mt-2 text-xs text-ink-500">
                            {{ __('registration.form.unique_code_help', ['code' => $uniqueCode]) }}
                        </p>
                    @endif
                </div>

                {{-- Rekening Pembayaran --}}
                <div class="rounded-lg bg-canvas/70 p-4 border border-ink-200 space-y-3">
                    <span class="text-xs font-semibold text-ink-500 uppercase tracking-wider block">Rekening Tujuan Transfer</span>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="rounded bg-ink-200 px-2 py-0.5 text-xs font-bold text-ink-800 uppercase">
                                    {{ $event->payment_bank_name ?? 'Bank' }}
                                </span>
                                <span class="font-mono text-base sm:text-lg font-bold text-ink-900 tracking-wider">
                                    {{ $event->payment_account_number }}
                                </span>
                            </div>
                            <div class="text-xs sm:text-sm text-ink-600">
                                {{ __('registration.form.account_name') }}: <strong class="text-ink-900">{{ $event->payment_account_name }}</strong>
                            </div>
                        </div>

                        {{-- Tombol Salin No Rekening --}}
                        <div class="flex-shrink-0">
                            <x-button
                                type="button"
                                variant="secondary"
                                size="sm"
                                @click="copyText('{{ $event->payment_account_number }}', 'account')"
                                class="w-full sm:w-auto"
                            >
                                <span x-show="!copiedAccount" class="inline-flex items-center gap-1.5">
                                    <x-icon name="copy" :size="15" />
                                    <span>{{ __('registration.form.copy') }} Rekening</span>
                                </span>
                                <span x-show="copiedAccount" x-cloak class="inline-flex items-center gap-1.5 text-emerald-600">
                                    <x-icon name="check" :size="15" />
                                    <span>{{ __('registration.form.copied') }}</span>
                                </span>
                            </x-button>
                        </div>
                    </div>
                </div>

                {{-- QRIS (Bila ada) --}}
                @if ($event->payment_qris_path)
                    <div class="rounded-lg bg-canvas/70 p-4 border border-ink-200 flex flex-col sm:flex-row items-center gap-4">
                        <div class="w-40 h-40 bg-white p-2 rounded-lg border border-ink-200 shadow-sm flex items-center justify-center flex-shrink-0">
                            <img
                                src="{{ Storage::url($event->payment_qris_path) }}"
                                alt="QRIS {{ $event->title }}"
                                class="w-full h-full object-contain"
                            />
                        </div>
                        <div class="text-center sm:text-left">
                            <h3 class="font-display font-semibold text-sm sm:text-base text-ink-900">
                                {{ __('registration.form.qris_scan') }}
                            </h3>
                            <p class="mt-1 text-xs text-ink-600 leading-relaxed">
                                {{ __('registration.form.qris_help') }}
                            </p>
                        </div>
                    </div>
                @endif
            </x-card>

            {{-- 4. Unggah Bukti Bayar (Dropzone) --}}
            <x-card padded="true" class="space-y-4">
                <div>
                    <h2 class="font-display text-lg font-semibold text-ink-900">
                        {{ __('registration.form.proof_title') }} <span class="text-danger-500">*</span>
                    </h2>
                    <p class="mt-0.5 text-xs sm:text-sm text-ink-600">
                        {{ __('registration.form.proof_help') }}
                    </p>
                </div>

                {{-- Dropzone Area --}}
                <div class="space-y-2">
                    {{-- State: Belum ada file --}}
                    <div
                        x-show="!previewUrl"
                        @dragover.prevent="dragover = true"
                        @dragleave.prevent="dragover = false"
                        @drop.prevent="handleDrop($event)"
                        @click="$refs.fileInput.click()"
                        :class="dragover ? 'border-cobalt-500 bg-cobalt-50/50' : 'border-ink-300 hover:border-cobalt-400 bg-canvas/60 hover:bg-canvas'"
                        class="rounded-xl border-2 border-dashed p-6 sm:p-8 text-center cursor-pointer transition-colors duration-150 ease-snap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500"
                        tabindex="0"
                        @keydown.enter.prevent="$refs.fileInput.click()"
                        @keydown.space.prevent="$refs.fileInput.click()"
                    >
                        <div class="mx-auto w-12 h-12 rounded-full bg-cobalt-50 text-cobalt-600 flex items-center justify-center">
                            <x-icon name="upload" :size="22" />
                        </div>
                        <p class="mt-3 text-sm font-medium text-ink-900">
                            {{ __('registration.form.dropzone_prompt') }}
                        </p>
                        <p class="mt-1 text-xs text-ink-500">
                            JPG, PNG, atau WebP — Maks. 4 MB (Min. 300×300 px)
                        </p>
                    </div>

                    {{-- State: Sudah memilih file (Pratinjau) --}}
                    <div x-show="previewUrl" x-cloak class="rounded-xl border border-ink-200 bg-surface p-4">
                        <div class="flex items-center gap-4">
                            {{-- Image Thumbnail Preview --}}
                            <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-lg overflow-hidden bg-ink-100 border border-ink-200 flex-shrink-0">
                                <img :src="previewUrl" alt="Pratinjau Bukti" class="w-full h-full object-cover" />
                            </div>

                            <div class="flex-1 min-w-0">
                                <p class="text-sm font-semibold text-ink-900 truncate" x-text="fileName"></p>
                                <p class="text-xs text-ink-500 mt-0.5" x-text="fileSize"></p>
                                <div class="mt-2 flex items-center gap-3">
                                    <button
                                        type="button"
                                        @click="$refs.fileInput.click()"
                                        class="text-xs font-medium text-cobalt-600 hover:text-cobalt-700 hover:underline"
                                    >
                                        {{ __('registration.form.dropzone_change') }}
                                    </button>
                                    <span class="text-ink-300">/</span>
                                    <button
                                        type="button"
                                        @click="removeFile()"
                                        class="text-xs font-medium text-danger-600 hover:text-danger-700 hover:underline"
                                    >
                                        {{ __('registration.form.dropzone_remove') }}
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Hidden file input --}}
                    <input
                        type="file"
                        x-ref="fileInput"
                        name="payment_proof"
                        id="payment_proof"
                        accept="image/jpeg,image/png,image/webp"
                        class="sr-only"
                        @change="handleFiles($event.target.files)"
                    />

                    {{-- Client-side Error Message --}}
                    <div x-show="fileError" x-cloak class="text-xs sm:text-sm text-danger-600 flex items-center gap-1.5 mt-1.5">
                        <x-icon name="alert-circle" :size="15" class="flex-shrink-0" />
                        <span x-text="fileError"></span>
                    </div>

                    {{-- Server-side Error Message --}}
                    @error('payment_proof')
                        <p class="text-xs sm:text-sm text-danger-600 flex items-center gap-1.5 mt-1.5">
                            <x-icon name="alert-circle" :size="15" class="flex-shrink-0" />
                            <span>{{ $message }}</span>
                        </p>
                    @enderror
                </div>
            </x-card>
        @endif

        {{-- 5. Persetujuan Data & Aksi Submit --}}
        <x-card padded="true" class="space-y-4">
            <div class="space-y-2">
                <label class="flex items-start gap-3 cursor-pointer group select-none">
                    <input
                        type="checkbox"
                        name="consent"
                        id="consent"
                        value="1"
                        required
                        class="mt-1 h-5 w-5 rounded border-ink-300 text-cobalt-600 focus:ring-cobalt-500 cursor-pointer"
                        {{ old('consent') ? 'checked' : '' }}
                    />
                    <span class="text-xs sm:text-sm text-ink-700 leading-relaxed group-hover:text-ink-900 transition-colors">
                        Saya menyetujui data profil saya (nama, NIM, program studi, email, dan nomor WhatsApp) dibagikan kepada panitia <strong>{{ $event->organization->name }}</strong> untuk keperluan pelaksanaan acara ini.
                        <a href="{{ Route::has('legal.privacy') ? route('legal.privacy') : url('/bantuan') }}" target="_blank" class="text-cobalt-600 hover:text-cobalt-700 underline focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-cobalt-500 rounded">
                            {{ __('registration.form.privacy_policy') }}
                        </a>
                    </span>
                </label>

                @error('consent')
                    <p class="text-xs sm:text-sm text-danger-600 flex items-center gap-1.5">
                        <x-icon name="alert-circle" :size="15" class="flex-shrink-0" />
                        <span>{{ $message }}</span>
                    </p>
                @enderror
            </div>

            {{-- Tombol Submit (Sticky di mobile) --}}
            <div class="fixed bottom-0 left-0 right-0 p-4 bg-surface/95 backdrop-blur-md border-t border-ink-200 shadow-float z-30 sm:static sm:p-0 sm:bg-transparent sm:border-0 sm:shadow-none sm:pt-2">
                <div class="mx-auto max-w-[760px]">
                    <button
                        type="submit"
                        :disabled="submitting"
                        :aria-busy="submitting ? 'true' : 'false'"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-control font-medium transition-[transform,box-shadow,background-color,color] duration-150 ease-snap min-h-12 px-6 text-base bg-cobalt-500 text-white shadow-sticker hover:bg-cobalt-600 active:translate-x-0.5 active:translate-y-0.5 active:shadow-sticker-press disabled:pointer-events-none disabled:opacity-60"
                    >
                        <template x-if="!submitting">
                            <span class="inline-flex items-center gap-2">
                                <x-icon name="{{ $event->is_paid ? 'send' : 'ticket' }}" :size="18" />
                                <span>{{ $event->is_paid ? __('registration.form.submit_paid') : __('registration.form.submit_free') }}</span>
                            </span>
                        </template>
                        <template x-if="submitting">
                            <span class="inline-flex items-center gap-2">
                                <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>{{ __('registration.form.submitting') }}</span>
                            </span>
                        </template>
                    </button>
                </div>
            </div>
        </x-card>
    </form>
</div>

<script>
function registrationForm() {
    return {
        submitting: false,
        dragover: false,
        previewUrl: null,
        fileName: '',
        fileSize: '',
        fileError: '',
        copiedAmount: false,
        copiedAccount: false,

        copyText(text, target) {
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(text).then(() => {
                    this.showCopied(target);
                }).catch(() => {
                    this.fallbackCopy(text, target);
                });
            } else {
                this.fallbackCopy(text, target);
            }
        },

        fallbackCopy(text, target) {
            const textArea = document.createElement('textarea');
            textArea.value = text;
            textArea.style.position = 'fixed';
            textArea.style.left = '-999999px';
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            try {
                document.execCommand('copy');
                this.showCopied(target);
            } catch (err) {
                // Abaikan bila browser memblokir clipboard
            }
            document.body.removeChild(textArea);
        },

        showCopied(target) {
            if (target === 'amount') {
                this.copiedAmount = true;
                setTimeout(() => this.copiedAmount = false, 2000);
            } else if (target === 'account') {
                this.copiedAccount = true;
                setTimeout(() => this.copiedAccount = false, 2000);
            }
        },

        handleFiles(files) {
            this.fileError = '';
            if (!files || files.length === 0) return;
            const file = files[0];

            // Validasi format file client-side
            const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
            if (!validTypes.includes(file.type)) {
                this.fileError = 'Format berkas harus berupa gambar JPG, PNG, atau WebP.';
                this.removeFile();
                return;
            }

            // Validasi ukuran berkas maksimal 4 MB
            if (file.size > 4 * 1024 * 1024) {
                this.fileError = 'Ukuran berkas melebihi batas maksimal 4 MB.';
                this.removeFile();
                return;
            }

            this.fileName = file.name;
            this.fileSize = this.formatBytes(file.size);

            const reader = new FileReader();
            reader.onload = (e) => {
                this.previewUrl = e.target.result;
            };
            reader.readAsDataURL(file);
        },

        handleDrop(e) {
            this.dragover = false;
            const dt = e.dataTransfer;
            if (dt && dt.files && dt.files.length > 0) {
                this.$refs.fileInput.files = dt.files;
                this.handleFiles(dt.files);
            }
        },

        removeFile() {
            this.previewUrl = null;
            this.fileName = '';
            this.fileSize = '';
            if (this.$refs.fileInput) {
                this.$refs.fileInput.value = '';
            }
        },

        formatBytes(bytes) {
            if (bytes === 0) return '0 B';
            const k = 1024;
            const sizes = ['B', 'KB', 'MB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(1)) + ' ' + sizes[i];
        },

        handleSubmit(e) {
            if (this.submitting) {
                e.preventDefault();
                return;
            }
            this.submitting = true;
        }
    };
}
</script>
@endsection
