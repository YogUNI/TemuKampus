@extends('layouts.auth')

@section('title', __('auth.register.title'))
@section('subtitle', __('auth.register.subtitle'))
@section('form_width', 'max-w-[480px]')
@section('panel_side', 'right')

@section('content')
    @php
        // Markup tautan dibuat di sini (bukan input pengguna), jadi aman dirender mentah.
        $termsLink = '<a href="'.url('/syarat').'" class="font-semibold text-cobalt-600 underline underline-offset-2 hover:text-cobalt-700">'.__('auth.register.terms_link').'</a>';
        $privacyLink = '<a href="'.url('/privasi').'" class="font-semibold text-cobalt-600 underline underline-offset-2 hover:text-cobalt-700">'.__('auth.register.privacy_link').'</a>';

        $chip = 'inline-flex h-9 items-center justify-center rounded-full px-4 text-xs font-bold transition-all duration-150 '
            .'text-ink-600 hover:text-ink-900 peer-checked:bg-ink-900 peer-checked:text-white peer-checked:shadow-xs '
            .'peer-focus-visible:ring-2 peer-focus-visible:ring-cobalt-500 peer-focus-visible:ring-offset-2';
    @endphp

    @if ($errors->any())
        <div role="alert" class="mb-3 flex items-start gap-2 rounded-[12px] border-[1.5px] border-danger-500 bg-danger-100 p-2.5 text-xs text-danger-700">
            <x-icon name="triangle-alert" :size="15" class="mt-0.5 shrink-0" />
            <div>
                <p class="font-semibold">{{ __('auth.error_summary') }}</p>
                <p class="mt-0.5">{{ $errors->first() }}</p>
            </div>
        </div>
    @endif

    <form
        method="POST"
        action="{{ url('/register') }}"
        class="space-y-3"
        x-data="{
            peran: 'peserta',
            type: @js(old('account_type', 'umb')),
            loading: false,
        }"
        x-on:submit="loading = true"
        x-init="$el.querySelector('[aria-invalid=true]')?.focus()"
    >
        @csrf
        <input type="hidden" name="peran" value="peserta">

        {{-- Pemilihan Tipe Akun Peserta: Mahasiswa UMB vs Peserta luar UMB --}}
        <fieldset class="pb-0.5">
            <legend class="sr-only">{{ __('auth.register.account_type') }}</legend>

            <div class="inline-flex items-center gap-1 rounded-full border-[1.5px] border-ink-200 bg-surface p-1 shadow-xs">
                <label class="cursor-pointer">
                    <input type="radio" name="account_type" value="umb" x-model="type" class="peer sr-only">
                    <span class="{{ $chip }}">{{ __('auth.register.umb') }}</span>
                </label>

                <label class="cursor-pointer">
                    <input type="radio" name="account_type" value="external" x-model="type" class="peer sr-only">
                    <span class="{{ $chip }}">{{ __('auth.register.external') }}</span>
                </label>
            </div>

            @if ($errors->has('account_type'))
                <p class="mt-1.5 flex items-center gap-1.5 text-xs text-danger-600">
                    <x-icon name="triangle-alert" :size="14" /> {{ $errors->first('account_type') }}
                </p>
            @endif
        </fieldset>

        {{-- Baris 1: Nama Lengkap & Email (2 Kolom) --}}
        <div class="grid gap-3 sm:grid-cols-2">
            <x-input
                variant="auth"
                name="name"
                :label="__('auth.register.name')"
                :placeholder="__('auth.register.name_placeholder')"
                :value="old('name')"
                autocomplete="name"
                required
                :error="$errors->first('name')"
            />

            <x-input
                variant="auth"
                name="email"
                type="email"
                :label="__('auth.register.email')"
                :placeholder="__('auth.email_placeholder')"
                :value="old('email')"
                autocomplete="email"
                inputmode="email"
                required
                :error="$errors->first('email')"
            />
        </div>

        {{-- Baris 2: NIM / Asal Institusi & Nomor WhatsApp (2 Kolom) --}}
        <div class="grid gap-3 sm:grid-cols-2 items-start">
            {{-- Kolom Kiri: NIM (Mahasiswa UMB) atau Institusi (Peserta Luar UMB) --}}
            <div>
                {{-- Mahasiswa UMB --}}
                <div
                    x-show="type === 'umb'"
                    x-data="nimPreview(@js($programs), @js([
                        'unknown' => __('auth.register.nim_unknown'),
                        'future' => __('auth.register.nim_future'),
                        'preview' => __('auth.register.nim_preview'),
                    ]), @js(old('nim', '')))"
                >
                    <x-input
                        variant="auth"
                        name="nim"
                        :label="__('auth.register.nim')"
                        :value="old('nim')"
                        inputmode="numeric"
                        maxlength="11"
                        autocomplete="off"
                        pattern="[0-9]*"
                        placeholder="Contoh: 41524010001"
                        x-model="value"
                        x-bind:required="type === 'umb' && peran === 'peserta'"
                        x-bind:disabled="peran !== 'peserta' || type !== 'umb'"
                        :error="$errors->first('nim')"
                    />

                    {{-- Pratinjau prodi & angkatan, mengikuti kotak mint di referensi. --}}
                    <div
                        class="mt-1 flex items-center gap-1.5 rounded-[8px] border-[1.5px] px-2 py-0.5 text-xs font-semibold"
                        x-show="digits.length >= 5"
                        x-cloak
                        aria-live="polite"
                        x-bind:class="state === 'known'
                            ? 'border-mint-700 bg-surface text-mint-700'
                            : (state === 'future' ? 'border-danger-500 bg-danger-100 text-danger-600' : 'border-ink-200 bg-surface text-ink-500')"
                    >
                        <x-icon name="id-card" :size="13" class="shrink-0" />
                        <span class="truncate" x-text="preview"></span>
                        <span class="ml-auto shrink-0 font-mono text-[11px] text-ink-400" x-text="digits.length + '/11'"></span>
                    </div>

                    {{-- Petunjuk hanya tampil sebelum NIM cukup panjang. --}}
                    <p class="mt-1 text-[11px] text-ink-400" x-show="digits.length < 5">{{ __('auth.register.nim_hint') }}</p>
                </div>

                {{-- Peserta Luar UMB --}}
                <div x-show="type === 'external'" x-cloak>
                    <x-input
                        variant="auth"
                        name="institution_name"
                        :label="__('auth.register.institution')"
                        :placeholder="__('auth.register.institution_placeholder')"
                        :value="old('institution_name')"
                        autocomplete="organization"
                        x-bind:required="type === 'external' && peran === 'peserta'"
                        x-bind:disabled="peran !== 'peserta' || type !== 'external'"
                        :error="$errors->first('institution_name')"
                    />
                    <p class="mt-1 text-[11px] text-ink-400">Nama universitas, sekolah, atau instansi.</p>
                </div>
            </div>

            {{-- Kolom Kanan: Nomor WhatsApp --}}
            <div>
                <x-input
                    variant="auth"
                    name="phone"
                    type="tel"
                    :label="__('auth.register.phone')"
                    :placeholder="__('auth.register.phone_placeholder')"
                    :value="old('phone')"
                    autocomplete="tel"
                    inputmode="tel"
                    :error="$errors->first('phone')"
                />
                <p class="mt-1 text-[11px] text-ink-400">{{ __('auth.register.phone_optional') }}</p>
            </div>
        </div>

        {{-- Baris 3: Password & Konfirmasi Password (2 Kolom) --}}
        <div class="grid gap-3 sm:grid-cols-2 items-start">
            <x-password-input
                variant="auth"
                name="password"
                :label="__('auth.register.password')"
                autocomplete="new-password"
                required
                checklist
                :error="$errors->first('password')"
            />

            <x-password-input
                variant="auth"
                name="password_confirmation"
                :label="__('auth.register.password_confirmation')"
                autocomplete="new-password"
                required
                :error="$errors->first('password_confirmation')"
            />
        </div>

        {{-- Checkbox Persetujuan Syarat & Kebijakan Privasi --}}
        <div class="pt-0.5">
            <x-checkbox name="terms" id="terms" value="1" required :checked="(bool) old('terms')">
                <span class="text-xs text-ink-700 leading-snug">{!! __('auth.register.terms', ['terms' => $termsLink, 'privacy' => $privacyLink]) !!}</span>
            </x-checkbox>

            @if ($errors->has('terms'))
                <p class="mt-1 flex items-center gap-1.5 text-xs text-danger-600">
                    <x-icon name="triangle-alert" :size="14" /> {{ $errors->first('terms') }}
                </p>
            @endif
        </div>

        {{-- Tombol Buat Akun --}}
        <x-button
            type="submit"
            weight="bold"
            class="h-[var(--field-h,50px)] w-full rounded-[12px] text-base font-bold shadow-sticker transition-all duration-150 hover:bg-cobalt-600 active:translate-x-0.5 active:translate-y-0.5"
            x-bind:disabled="loading"
            x-bind:aria-busy="loading.toString()"
        >
            <span x-text="loading ? @js(__('auth.register.loading')) : @js(__('auth.register.submit'))">
                {{ __('auth.register.submit') }}
            </span>
        </x-button>
    </form>

    {{-- Link Pindah ke Halaman Masuk --}}
    <p class="mt-3.5 text-center text-sm text-ink-600">
        {{ __('auth.register.have_account') }}
        <a href="{{ url('/login') }}" class="font-semibold text-cobalt-600 underline underline-offset-2 hover:text-cobalt-700">{{ __('auth.register.login_link') }}</a>
    </p>
@endsection
