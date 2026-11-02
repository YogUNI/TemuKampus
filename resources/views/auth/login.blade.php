@extends('layouts.auth')

@section('title', __('auth.login.title'))
@section('subtitle', __('auth.login.subtitle'))

@section('content')
    @if (session('status'))
        <div role="status" class="mb-[18px] flex items-start gap-2 rounded-[12px] border-[1.5px] border-mint-700 bg-surface p-3 text-sm text-mint-700">
            <x-icon name="check" :size="16" class="mt-0.5" />
            <p>{{ session('status') }}</p>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mb-[18px] flex items-start gap-2 rounded-[12px] border-[1.5px] border-danger-500 bg-danger-100 p-3 text-sm text-danger-700">
            <x-icon name="triangle-alert" :size="16" class="mt-0.5" />
            <div>
                <p class="font-semibold">{{ __('auth.error_summary') }}</p>
                <p class="mt-0.5">{{ $errors->first() }}</p>
            </div>
        </div>
    @endif

    <form
        method="POST"
        action="{{ url('/login') }}"
        class="space-y-[var(--auth-gap,16px)]"
        x-data="{ loading: false }"
        x-on:submit="loading = true"
        x-init="$el.querySelector('[aria-invalid=true]')?.focus()"
    >
        @csrf

        <x-input
            variant="auth"
            name="email"
            type="email"
            :label="__('auth.login.email')"
            :placeholder="__('auth.email_placeholder')"
            :value="old('email')"
            autocomplete="username"
            inputmode="email"
            autofocus
            required
            :error="$errors->first('email')"
        />

        <x-password-input
            variant="auth"
            name="password"
            :label="__('auth.login.password')"
            autocomplete="current-password"
            required
            :error="$errors->first('password')"
        />

        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 pt-0.5">
            <x-checkbox
                name="remember"
                :label="__('auth.login.remember')"
                :checked="(bool) old('remember')"
            />

            <a
                href="{{ url('/forgot-password') }}"
                class="text-sm font-semibold text-cobalt-600 underline underline-offset-2 hover:text-cobalt-700"
            >{{ __('auth.login.forgot') }}</a>
        </div>

        <x-button
            type="submit"
            weight="bold"
            class="h-[var(--field-h,52px)] w-full rounded-[12px] text-base"
            x-bind:disabled="loading"
            x-bind:aria-busy="loading.toString()"
        >
            <span x-text="loading ? @js(__('auth.login.loading')) : @js(__('auth.login.submit'))">{{ __('auth.login.submit') }}</span>
        </x-button>
    </form>

    <p class="mt-6 text-center text-sm text-ink-600">
        {{ __('auth.login.no_account') }}
        <a href="{{ url('/register') }}" class="font-semibold text-cobalt-600 underline underline-offset-2 hover:text-cobalt-700">{{ __('auth.login.register_link') }}</a>
    </p>
@endsection
