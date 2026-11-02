@extends('layouts.auth')

@section('title', __('auth.register.title'))
@section('subtitle', __('auth.register.subtitle'))
@section('form_width', 'max-w-[560px]')
@section('panel_side', 'right')

@section('content')
    @php
        // Markup tautan dibuat di sini (bukan input pengguna), jadi aman dirender mentah.
        $termsLink = '<a href="'.url('/syarat').'" class="font-semibold text-cobalt-600 underline underline-offset-2 hover:text-cobalt-700">'.__('auth.register.terms_link').'</a>';
        $privacyLink = '<a href="'.url('/privasi').'" class="font-semibold text-cobalt-600 underline underline-offset-2 hover:text-cobalt-700">'.__('auth.register.privacy_link').'</a>';

        $chip = 'inline-flex h-10 items-center rounded-full border-[1.5px] border-ink-900 bg-surface px-4 text-sm font-semibold text-ink-900 transition-colors duration-150 '
            .'peer-checked:bg-ink-900 peer-checked:text-white '
            .'peer-focus-visible:ring-2 peer-focus-visible:ring-cobalt-500 peer-focus-visible:ring-offset-2';

        $pair = 'grid gap-[var(--auth-gap,16px)] sm:grid-cols-2';
    @endphp

    @if ($errors->any())
        <div role="alert" class="mb-[var(--auth-gap,16px)] flex items-start gap-2 rounded-[12px] border-[1.5px] border-danger-500 bg-danger-100 p-2.5 text-sm text-danger-700">
            <x-icon name="triangle-alert" :size="16" class="mt-0.5" />
            <div>
                <p class="font-semibold">{{ __('auth.error_summary') }}</p>
                <p class="mt-0.5">{{ $errors->first() }}</p>
            </div>
        </div>
    @endif

    <form
        method="POST"
        action="{{ url('/register') }}"
        class="space-y-[var(--auth-gap,16px)]"
        x-data="{ type: @js(old('account_type', 'umb')), loading: false }"
        x-on:submit="loading = true"
        x-init="$el.querySelector('[aria-invalid=true]')?.focus()"
    >
        @csrf

        {{-- Jenis akun sebagai chip: dua pilihan, bukan kartu besar. --}}
        <fieldset>
            <legend class="sr-only">{{ __('auth.register.account_type') }}</legend>

            <div class="flex flex-wrap gap-2">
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
                <p class="mt-2 flex items-center gap-1.5 text-sm text-danger-600">
                    <x-icon name="triangle-alert" :size="16" /> {{ $errors->first('account_type') }}
                </p>
            @endif
        </fieldset>

        {{-- Identitas: dua kolom supaya form Daftar muat tanpa gulir di laptop. --}}
        <div class="{{ $pair }}">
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

        <div class="{{ $pair }}">
            {{-- NIM dengan pratinjau program studi (hanya akun UMB) --}}
            <div
                x-show="type === 'umb'"
                x-cloak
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
                    x-model="value"
                    x-bind:required="type === 'umb'"
                    x-bind:disabled="type !== 'umb'"
                    :error="$errors->first('nim')"
                />

                {{-- Pratinjau prodi & angkatan, mengikuti kotak mint di referensi. --}}
                <div
                    class="mt-1.5 flex items-center gap-2 rounded-[10px] border-[1.5px] px-2.5 py-1.5 text-sm font-semibold"
                    x-show="digits.length >= 5"
                    x-cloak
                    aria-live="polite"
                    x-bind:class="state === 'known'
                        ? 'border-mint-700 bg-surface text-mint-700'
                        : (state === 'future' ? 'border-danger-500 bg-danger-100 text-danger-600' : 'border-ink-200 bg-surface text-ink-500')"
                >
                    <x-icon name="id-card" :size="15" class="shrink-0" />
                    <span x-text="preview"></span>
                    <span class="ml-auto shrink-0 text-xs font-medium tabular text-ink-400" x-text="digits.length + '/11'"></span>
                </div>

                {{-- Petunjuk hanya tampil sebelum NIM cukup panjang. --}}
                <p class="mt-1 text-xs text-ink-500" x-show="digits.length < 5">{{ __('auth.register.nim_hint') }}</p>
            </div>

            {{-- Asal institusi (hanya akun umum) --}}
            <div x-show="type === 'external'" x-cloak>
                <x-input
                    variant="auth"
                    name="institution_name"
                    :label="__('auth.register.institution')"
                    :placeholder="__('auth.register.institution_placeholder')"
                    :value="old('institution_name')"
                    autocomplete="organization"
                    x-bind:required="type === 'external'"
                    x-bind:disabled="type !== 'external'"
                    :error="$errors->first('institution_name')"
                />
            </div>

            <x-input
                variant="auth"
                name="phone"
                type="tel"
                :label="__('auth.register.phone')"
                :hint="__('auth.register.phone_optional')"
                :placeholder="__('auth.register.phone_placeholder')"
                :value="old('phone')"
                autocomplete="tel"
                inputmode="tel"
                :error="$errors->first('phone')"
            />
        </div>

        <div class="{{ $pair }}">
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

        <div>
            <x-checkbox name="terms" id="terms" value="1" required :checked="(bool) old('terms')">
                <span class="text-[13px]">{!! __('auth.register.terms', ['terms' => $termsLink, 'privacy' => $privacyLink]) !!}</span>
            </x-checkbox>

            @if ($errors->has('terms'))
                <p class="mt-1.5 flex items-center gap-1.5 text-sm text-danger-600">
                    <x-icon name="triangle-alert" :size="16" /> {{ $errors->first('terms') }}
                </p>
            @endif
        </div>

        <x-button
            type="submit"
            weight="bold"
            class="h-[var(--field-h,52px)] w-full rounded-[12px] text-base"
            x-bind:disabled="loading"
            x-bind:aria-busy="loading.toString()"
        >
            <span x-text="loading ? @js(__('auth.register.loading')) : @js(__('auth.register.submit'))">{{ __('auth.register.submit') }}</span>
        </x-button>
    </form>

    <p class="mt-4 text-center text-sm text-ink-600">
        {{ __('auth.register.have_account') }}
        <a href="{{ url('/login') }}" class="font-semibold text-cobalt-600 underline underline-offset-2 hover:text-cobalt-700">{{ __('auth.register.login_link') }}</a>
    </p>
@endsection
