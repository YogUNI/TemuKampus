@extends('layouts.app')

@section('title', __('registration.form.title').' — '.$event->title)

@section('content')
    @php
        $ro = 'flex h-[52px] items-center rounded-[12px] border-[1.5px] border-ink-200 bg-paper px-4 text-base font-medium text-ink-700';
        $fieldLabel = 'block text-sm font-semibold text-ink-700';
        $card = 'rounded-card border-[1.5px] border-ink-200 bg-surface p-5 sm:p-6';
        $cardTitle = 'font-display text-[20px] font-extrabold tracking-[-0.02em] text-ink-900';
        $hint = 'mt-2 text-[13px] leading-relaxed text-ink-500';
    @endphp

    <div class="mx-auto w-full max-w-[1200px] px-4 pb-16 pt-6 sm:px-6 lg:px-8">

        {{-- Kepala halaman --}}
        <a href="{{ route('events.show', $event->slug) }}" class="text-sm text-ink-500 hover:text-cobalt-600">
            {{ $event->title }}
        </a>
        <h1 class="mb-6 mt-1.5 font-display text-[32px] font-extrabold leading-[1.05] tracking-[-0.03em] sm:text-[40px]">
            {{ __('registration.form.title') }}
        </h1>

        {{-- Peringatan & galat --}}
        @if (session('warning'))
            <div class="mb-5 flex items-start gap-3 rounded-[12px] border-[1.5px] border-amber-700 bg-amber-100 p-4 text-sm text-amber-700">
                <x-icon name="triangle-alert" :size="18" class="mt-0.5 shrink-0" />
                <p class="leading-relaxed">{{ session('warning') }}</p>
            </div>
        @endif

        @if ($errors->has('registration'))
            <div class="mb-5 flex items-start gap-3 rounded-[12px] border-[1.5px] border-danger-500 bg-danger-100 p-4 text-sm text-danger-700">
                <x-icon name="triangle-alert" :size="18" class="mt-0.5 shrink-0" />
                <p class="leading-relaxed">{{ $errors->first('registration') }}</p>
            </div>
        @endif

        @if ($errors->any() && ! $errors->has('registration'))
            <div class="mb-5 flex items-start gap-3 rounded-[12px] border-[1.5px] border-danger-500 bg-danger-100 p-4 text-sm text-danger-700">
                <x-icon name="triangle-alert" :size="18" class="mt-0.5 shrink-0" />
                <div>
                    <p class="font-semibold">{{ __('auth.error_summary') }}</p>
                    <p class="mt-0.5">{{ $errors->first() }}</p>
                </div>
            </div>
        @endif

        <form
            action="{{ route('registrations.store', $event->slug) }}"
            method="POST"
            enctype="multipart/form-data"
            x-data="registrationForm()"
            x-on:submit="handleSubmit($event)"
            class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_380px] lg:items-start lg:gap-8"
        >
            @csrf

            {{-- Kolom kiri: data, pembayaran, bukti bayar --}}
            <div class="grid gap-5">

                {{-- 1. Datamu --}}
                <section class="{{ $card }}" aria-labelledby="judul-datamu">
                    <div class="flex items-start justify-between gap-4">
                        <h2 id="judul-datamu" class="{{ $cardTitle }}">{{ __('registration.form.participant_data') }}</h2>
                        <a
                            href="{{ route('profile.show') }}"
                            target="_blank"
                            class="inline-flex min-h-9 items-center gap-1 text-[13px] font-semibold text-cobalt-600 hover:text-cobalt-700"
                        >
                            {{ __('registration.form.edit_profile') }}
                            <x-icon name="external-link" :size="13" />
                        </a>
                    </div>

                    <div class="mt-3.5 grid gap-3.5 sm:grid-cols-2">
                        <div>
                            <span class="{{ $fieldLabel }}">{{ __('registration.form.name') }}</span>
                            <div class="mt-1.5 {{ $ro }} truncate">{{ $user->name }}</div>
                        </div>

                        <div>
                            <span class="{{ $fieldLabel }}">{{ $user->isUmbStudent() ? __('registration.form.nim') : 'Tipe akun' }}</span>
                            <div class="mt-1.5 {{ $ro }} truncate">
                                {{ $user->isUmbStudent() ? ($user->nim ?? '–') : __('registration.form.external_account') }}
                            </div>
                        </div>

                        @if ($user->isUmbStudent())
                            <div>
                                <span class="{{ $fieldLabel }}">{{ __('registration.form.study_program') }}</span>
                                <div class="mt-1.5 {{ $ro }} truncate">
                                    {{ $user->studyProgram?->name ?? '–' }}@if ($user->cohort_year), {{ $user->cohort_year }}@endif
                                </div>
                            </div>
                        @endif

                        <div>
                            <span class="{{ $fieldLabel }}">{{ __('registration.form.phone') }}</span>
                            <div class="mt-1.5 {{ $ro }} truncate">{{ $user->phone ?? '–' }}</div>
                        </div>

                        <div class="sm:col-span-2">
                            <span class="{{ $fieldLabel }}">{{ __('registration.form.email') }}</span>
                            <div class="mt-1.5 {{ $ro }} truncate">{{ $user->email }}</div>
                        </div>
                    </div>

                    <p class="{{ $hint }}">{{ __('registration.form.participant_data_help') }}</p>
                </section>

                {{-- 2. Pembayaran (hanya acara berbayar) --}}
                @if ($event->is_paid)
                    <section class="{{ $card }}" aria-labelledby="judul-pembayaran">
                        <h2 id="judul-pembayaran" class="{{ $cardTitle }}">{{ __('registration.form.payment_instruction') }}</h2>

                        <div class="mt-3.5 grid gap-5 sm:grid-cols-[minmax(0,1fr)_200px]">
                            <div>
                                <p class="text-sm text-ink-500">{{ __('registration.form.total_amount') }}</p>
                                <p class="mt-1 font-display text-[38px] font-extrabold leading-[1.1] tracking-[-0.02em] tabular sm:text-[46px]">
                                    {{ \App\Support\Rupiah::format($amountDue) }}
                                </p>

                                @if ($event->use_unique_code && $uniqueCode > 0)
                                    <p class="mt-1 text-[13px] leading-relaxed text-ink-500">
                                        {{ __('registration.form.unique_code_help', ['code' => $uniqueCode]) }}
                                    </p>
                                @endif

                                <input type="hidden" name="unique_code" value="{{ $uniqueCode > 0 ? $uniqueCode : '' }}">

                                {{-- Rekening tujuan + salin --}}
                                <div class="mt-3.5 flex items-center gap-2 rounded-[12px] border-[1.5px] border-ink-200 bg-paper px-4 py-2.5">
                                    <div class="min-w-0 flex-1">
                                        <p class="truncate text-[15px] font-semibold text-ink-900">
                                            {{ $event->payment_bank_name ?: __('registration.form.bank') }}
                                            {{ $event->payment_account_number ?: '—' }}
                                        </p>
                                    </div>

                                    @if ($event->payment_account_number)
                                        <button
                                            type="button"
                                            x-on:click="copyText('{{ $event->payment_account_number }}', 'account')"
                                            class="shrink-0 text-sm font-semibold text-cobalt-600 hover:text-cobalt-700"
                                        >
                                            <span x-show="!copiedAccount">{{ __('registration.form.copy') }}</span>
                                            <span x-show="copiedAccount" x-cloak>{{ __('registration.form.copied') }}</span>
                                        </button>
                                    @endif
                                </div>

                                @if ($event->payment_account_name)
                                    <p class="{{ $hint }}">a.n. {{ $event->payment_account_name }}</p>
                                @endif

                                <button
                                    type="button"
                                    x-on:click="copyText('{{ $amountDue }}', 'amount')"
                                    class="mt-2 inline-flex min-h-9 items-center gap-1.5 text-[13px] font-semibold text-cobalt-600 hover:text-cobalt-700"
                                >
                                    <x-icon name="copy" :size="14" />
                                    <span x-show="!copiedAmount">{{ __('registration.form.copy') }} nominal</span>
                                    <span x-show="copiedAmount" x-cloak>{{ __('registration.form.copied') }}</span>
                                </button>
                            </div>

                            {{-- QRIS --}}
                            @if ($event->payment_qris_path)
                                <div class="flex flex-col items-center gap-2 rounded-[14px] border-[1.5px] border-ink-200 bg-surface p-3">
                                    <img
                                        src="{{ \Illuminate\Support\Facades\Storage::url($event->payment_qris_path) }}"
                                        alt="QRIS {{ $event->title }}"
                                        class="h-[168px] w-[168px] object-contain"
                                    >
                                    <p class="text-center text-xs leading-relaxed text-ink-500">{{ __('registration.form.qris_help') }}</p>
                                </div>
                            @else
                                <div class="flex flex-col items-center justify-center gap-2 rounded-[14px] border-[1.5px] border-dashed border-ink-200 bg-paper p-3 text-center">
                                    <x-icon name="qr-code" :size="28" class="text-ink-400" />
                                    <p class="text-xs leading-relaxed text-ink-500">{{ __('registration.form.qris_scan') }}</p>
                                </div>
                            @endif
                        </div>
                    </section>
                @endif

                {{-- 3. Bukti bayar (hanya acara berbayar) --}}
                @if ($event->is_paid)
                <section class="{{ $card }}" aria-labelledby="judul-bukti">
                    <h2 id="judul-bukti" class="{{ $cardTitle }}">
                        {{ __('registration.form.proof_title') }} <span class="text-danger-600">*</span>
                    </h2>

                    <div class="mt-3.5">
                        <input
                            type="file"
                            name="payment_proof"
                            accept="image/jpeg,image/png,image/webp"
                            x-ref="fileInput"
                            x-on:change="handleFiles($event.target.files)"
                            class="sr-only"
                            @if (! $event->is_paid) @endif
                        >

                        {{-- Dropzone kosong --}}
                        <div
                            x-show="!previewUrl"
                            x-on:dragover.prevent="dragover = true"
                            x-on:dragleave.prevent="dragover = false"
                            x-on:drop.prevent="handleDrop($event)"
                            x-on:click="$refs.fileInput.click()"
                            x-bind:class="dragover ? 'border-cobalt-500 bg-cobalt-50' : 'border-ink-900 bg-paper hover:bg-ink-50'"
                            class="cursor-pointer rounded-[16px] border-2 border-dashed px-6 py-7 text-center transition-colors duration-150"
                            tabindex="0"
                            role="button"
                            x-on:keydown.enter.prevent="$refs.fileInput.click()"
                            x-on:keydown.space.prevent="$refs.fileInput.click()"
                        >
                            <p class="text-[15px] font-bold text-ink-900">{{ __('registration.form.dropzone_prompt') }}</p>
                            <p class="mt-1 text-[13px] text-ink-500">JPG, PNG, atau WebP, maksimal 4 MB.</p>
                        </div>

                        {{-- Pratinjau berkas --}}
                        <div x-show="previewUrl" x-cloak class="flex items-center gap-4 rounded-[16px] border-[1.5px] border-ink-200 bg-surface p-4">
                            <div class="h-16 w-16 shrink-0 overflow-hidden rounded-[10px] border-[1.5px] border-ink-200 bg-ink-100">
                                <img :src="previewUrl" alt="Pratinjau bukti bayar" class="h-full w-full object-cover">
                            </div>

                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-ink-900" x-text="fileName"></p>
                                <p class="text-xs text-ink-500" x-text="fileSize"></p>
                            </div>

                            <button
                                type="button"
                                x-on:click="removeFile()"
                                class="shrink-0 rounded-[10px] border-[1.5px] border-ink-200 px-3 py-1.5 text-xs font-semibold text-ink-700 hover:border-ink-900"
                            >
                                {{ __('registration.form.dropzone_remove') }}
                            </button>
                        </div>

                        <p x-show="fileError" x-cloak class="mt-2 flex items-center gap-1.5 text-sm text-danger-600">
                            <x-icon name="triangle-alert" :size="15" />
                            <span x-text="fileError"></span>
                        </p>

                        @error('payment_proof')
                            <p class="mt-2 flex items-center gap-1.5 text-sm text-danger-600">
                                <x-icon name="triangle-alert" :size="15" /> {{ $message }}
                            </p>
                        @enderror

                        <p class="{{ $hint }}">{{ __('registration.form.proof_help') }}</p>
                    </div>
                </section>
                @endif

                {{-- 4. Persetujuan --}}
                <div class="px-1">
                    <x-checkbox name="consent" id="consent" value="1" required :checked="(bool) old('consent')">
                        <span class="text-[15px] leading-relaxed">
                            {{ __('registration.form.consent_label', ['org' => $event->organization->name]) }}
                        </span>
                    </x-checkbox>

                    @error('consent')
                        <p class="mt-2 flex items-center gap-1.5 text-sm text-danger-600">
                            <x-icon name="triangle-alert" :size="15" /> {{ $message }}
                        </p>
                    @enderror
                </div>
            </div>

            {{-- Kolom kanan: ringkasan tiket + kirim --}}
            <aside class="grid gap-4 lg:sticky lg:top-24">
                <div class="ticket-shape shadow-ticket rounded-ticket border-[1.5px] border-ink-900 bg-surface p-6">
                    {{-- Poster mini --}}
                    <div class="relative flex h-[130px] items-end overflow-hidden rounded-[14px] {{ $event->poster_path ? '' : 'bg-cobalt-500' }}">
                        @if ($event->poster_path)
                            <img src="{{ $event->posterUrl() }}" alt="{{ $event->posterAlt() }}" class="h-full w-full object-cover">
                        @else
                            <span class="pointer-events-none absolute -right-8 -top-8 h-[110px] w-[110px] rounded-full bg-signal-500" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute left-3.5 top-4 h-10 w-10 rounded-[10px] border-[3px] border-white" aria-hidden="true"></span>
                            <span class="absolute inset-x-3.5 bottom-3 line-clamp-2 font-display text-[20px] font-extrabold leading-none tracking-[-0.02em] text-white">
                                {{ $event->title }}
                            </span>
                        @endif
                    </div>

                    <p class="mt-3.5 text-[17px] font-bold leading-snug text-ink-900">{{ $event->title }}</p>
                    <p class="text-sm text-ink-500">
                        {{ $event->start_at?->translatedFormat('D, j M Y, H.i') }} WIB
                    </p>

                    <div class="mt-4 border-t-2 border-dashed border-ink-200 pt-4 text-[15px]">
                        <div class="flex items-center justify-between gap-3">
                            <span class="text-ink-500">Harga</span>
                            <span class="font-bold text-ink-900">{{ $event->is_paid ? \App\Support\Rupiah::format($event->price) : 'Gratis' }}</span>
                        </div>

                        @if ($event->is_paid && $event->use_unique_code && $uniqueCode > 0)
                            <div class="mt-1.5 flex items-center justify-between gap-3">
                                <span class="text-ink-500">Kode unik</span>
                                <span class="font-bold text-ink-900">Rp {{ number_format($uniqueCode, 0, ',', '.') }}</span>
                            </div>
                        @endif

                        <div class="mt-2.5 flex items-center justify-between gap-3 border-t-[1.5px] border-ink-200 pt-2.5">
                            <span class="font-display text-[20px] font-extrabold tracking-[-0.02em] text-ink-900">Total</span>
                            <span class="font-display text-[22px] font-extrabold tracking-[-0.02em] text-ink-900 tabular">
                                {{ $event->is_paid ? \App\Support\Rupiah::format($amountDue) : 'Gratis' }}
                            </span>
                        </div>
                    </div>
                </div>

                <x-button
                    type="submit"
                    weight="bold"
                    class="h-[52px] w-full rounded-[12px] text-base"
                    x-bind:disabled="submitting"
                    x-bind:aria-busy="submitting.toString()"
                >
                    <span x-show="!submitting">{{ $event->is_paid ? __('registration.form.submit_paid') : __('registration.form.submit_free') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('registration.form.submitting') }}</span>
                </x-button>

                <p class="text-center text-xs leading-relaxed text-ink-500">
                    {{ __('registration.form.idempotency_info') }}
                </p>
            </aside>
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
