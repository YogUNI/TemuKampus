@extends('layouts.auth')

@section('title', __('auth.register.title'))
@section('subtitle', __('auth.register.subtitle'))

@section('content')
    @php
        // Markup tautan dibuat di sini (bukan input pengguna), jadi aman dirender mentah.
        $termsLink = '<a href="'.url('/syarat').'" class="font-medium text-cobalt-600 underline decoration-cobalt-200 underline-offset-2 hover:text-cobalt-700">'.__('auth.register.terms_link').'</a>';
        $privacyLink = '<a href="'.url('/privasi').'" class="font-medium text-cobalt-600 underline decoration-cobalt-200 underline-offset-2 hover:text-cobalt-700">'.__('auth.register.privacy_link').'</a>';

        $radioCard = 'peer-checked:border-ink-900 peer-checked:shadow-sticker peer-focus-visible:ring-3 peer-focus-visible:ring-cobalt-500 peer-focus-visible:ring-offset-2';
    @endphp

    <x-auth-switch active="register" />

    @if ($errors->any())
        <div role="alert" class="mt-5 flex items-start gap-2 rounded-control border-[1.5px] border-danger-500 bg-danger-100 p-3 text-sm text-danger-700">
            <x-icon name="triangle-alert" :size="16" class="mt-0.5" />
            <div>
                <p class="font-medium">{{ __('auth.error_summary') }}</p>
                <p class="mt-0.5">{{ $errors->first() }}</p>
            </div>
        </div>
    @endif

    <form
        method="POST"
        action="{{ url('/register') }}"
        class="mt-5 space-y-5"
        x-data="{ type: @js(old('account_type', 'umb')), loading: false }"
        x-on:submit="loading = true"
        x-init="$el.querySelector('[aria-invalid=true]')?.focus()"
    >
        @csrf

        {{-- Jenis akun --}}
        <fieldset>
            <legend class="text-sm font-medium text-ink-700">{{ __('auth.register.account_type') }}</legend>
            <p class="mt-1 text-sm text-ink-500">{{ __('auth.register.account_type_hint') }}</p>

            <div class="mt-2.5 grid gap-2 sm:grid-cols-2">
                <label class="cursor-pointer">
                    <input type="radio" name="account_type" value="umb" x-model="type" class="peer sr-only">
                    <span class="flex h-full items-start gap-3 rounded-card border-[1.5px] border-ink-200 bg-surface p-3 transition-[box-shadow,border-color] duration-150 hover:border-ink-300 {{ $radioCard }}">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-[9px] bg-cobalt-50 text-cobalt-600">
                            <x-icon name="graduation-cap" :size="18" />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-ink-900">{{ __('auth.register.umb') }}</span>
                            <span class="mt-0.5 block text-xs leading-relaxed text-ink-500">{{ __('auth.register.umb_hint') }}</span>
                        </span>
                    </span>
                </label>

                <label class="cursor-pointer">
                    <input type="radio" name="account_type" value="external" x-model="type" class="peer sr-only">
                    <span class="flex h-full items-start gap-3 rounded-card border-[1.5px] border-ink-200 bg-surface p-3 transition-[box-shadow,border-color] duration-150 hover:border-ink-300 {{ $radioCard }}">
                        <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-[9px] bg-ink-100 text-ink-700">
                            <x-icon name="globe" :size="18" />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold text-ink-900">{{ __('auth.register.external') }}</span>
                            <span class="mt-0.5 block text-xs leading-relaxed text-ink-500">{{ __('auth.register.external_hint') }}</span>
                        </span>
                    </span>
                </label>
            </div>

            @if ($errors->has('account_type'))
                <p class="mt-2 flex items-center gap-1.5 text-sm text-danger-600">
                    <x-icon name="triangle-alert" :size="16" /> {{ $errors->first('account_type') }}
                </p>
            @endif
        </fieldset>

        {{-- Identitas --}}
        <x-input
            name="name"
            :label="__('auth.register.name')"
            :placeholder="__('auth.register.name_placeholder')"
            :value="old('name')"
            autocomplete="name"
            required
            :error="$errors->first('name')"
        />

        <x-input
            name="email"
            type="email"
            :label="__('auth.register.email')"
            :hint="__('auth.register.email_hint')"
            :placeholder="__('auth.email_placeholder')"
            :value="old('email')"
            autocomplete="email"
            inputmode="email"
            required
            :error="$errors->first('email')"
        />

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
                name="nim"
                :label="__('auth.register.nim')"
                :hint="__('auth.register.nim_hint')"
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

            <p class="mt-1.5 flex items-center gap-1.5 text-sm" x-show="digits.length >= 5" x-cloak aria-live="polite">
                <x-icon
                    name="id-card"
                    :size="16"
                    x-bind:class="state === 'future' ? 'text-danger-600' : (state === 'known' ? 'text-cobalt-600' : 'text-ink-400')"
                />
                <span
                    x-text="preview"
                    :class="state === 'known' ? 'font-medium text-ink-700' : (state === 'future' ? 'font-medium text-danger-600' : 'text-ink-500')"
                ></span>
                <span class="ml-auto shrink-0 text-xs tabular text-ink-400" x-text="digits.length + '/11'"></span>
            </p>
        </div>

        {{-- Asal institusi (hanya akun umum) --}}
        <div x-show="type === 'external'" x-cloak>
            <x-input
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

        {{-- Keamanan --}}
        <x-password-input
            name="password"
            :label="__('auth.register.password')"
            :hint="__('auth.register.password_hint')"
            autocomplete="new-password"
            required
            checklist
            :error="$errors->first('password')"
        />

        <x-password-input
            name="password_confirmation"
            :label="__('auth.register.password_confirmation')"
            autocomplete="new-password"
            required
            :error="$errors->first('password_confirmation')"
        />

        {{-- Persetujuan --}}
        <div>
            <label for="terms" class="flex cursor-pointer items-start gap-2.5 text-sm leading-relaxed text-ink-700">
                <input
                    id="terms"
                    name="terms"
                    type="checkbox"
                    value="1"
                    required
                    class="mt-0.5 h-4.5 w-4.5 shrink-0 rounded-[5px] border-[1.5px] border-ink-300 text-cobalt-500"
                    @checked(old('terms'))
                >
                <span>{!! __('auth.register.terms', ['terms' => $termsLink, 'privacy' => $privacyLink]) !!}</span>
            </label>

            @if ($errors->has('terms'))
                <p class="mt-1.5 flex items-center gap-1.5 text-sm text-danger-600">
                    <x-icon name="triangle-alert" :size="16" /> {{ $errors->first('terms') }}
                </p>
            @endif
        </div>

        <x-button type="submit" class="w-full" x-bind:disabled="loading" x-bind:aria-busy="loading.toString()">
            <span x-text="loading ? @js(__('auth.register.loading')) : @js(__('auth.register.submit'))">{{ __('auth.register.submit') }}</span>
        </x-button>
    </form>

    <p class="mt-5 border-t border-ink-100 pt-4 text-center text-sm text-ink-600">
        {{ __('auth.register.have_account') }}
        <a href="{{ url('/login') }}" class="inline-flex min-h-11 items-center px-1 font-medium text-cobalt-600 hover:text-cobalt-700">{{ __('auth.register.login_link') }}</a>
    </p>
@endsection
