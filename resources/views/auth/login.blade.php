@extends('layouts.auth')

@section('title', __('auth.login.title'))
@section('subtitle', __('auth.login.subtitle'))

@section('content')
    <x-auth-switch active="login" />

    @if (session('status'))
        <div role="status" class="mt-5 flex items-start gap-2 rounded-control border-[1.5px] border-mint-500 bg-mint-100 p-3 text-sm text-mint-700">
            <x-icon name="check" :size="16" class="mt-0.5" />
            <p>{{ session('status') }}</p>
        </div>
    @endif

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
        action="{{ url('/login') }}"
        class="mt-5 space-y-4"
        x-data="{ loading: false }"
        x-on:submit="loading = true"
        x-init="$el.querySelector('[aria-invalid=true]')?.focus()"
    >
        @csrf

        <x-input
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
            name="password"
            :label="__('auth.login.password')"
            autocomplete="current-password"
            required
            :error="$errors->first('password')"
        />

        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
            <label for="remember" class="flex min-h-11 cursor-pointer items-center gap-2.5 text-sm text-ink-700">
                <input
                    id="remember"
                    name="remember"
                    type="checkbox"
                    class="h-4.5 w-4.5 rounded-[5px] border-[1.5px] border-ink-300 text-cobalt-500"
                    @checked(old('remember'))
                >
                {{ __('auth.login.remember') }}
            </label>

            <a href="{{ url('/forgot-password') }}" class="inline-flex min-h-11 items-center text-sm font-medium text-cobalt-600 hover:text-cobalt-700">
                {{ __('auth.login.forgot') }}
            </a>
        </div>

        <x-button type="submit" class="w-full" x-bind:disabled="loading" x-bind:aria-busy="loading.toString()">
            <span x-text="loading ? @js(__('auth.login.loading')) : @js(__('auth.login.submit'))">{{ __('auth.login.submit') }}</span>
        </x-button>
    </form>

    <p class="mt-5 border-t border-ink-100 pt-4 text-center text-sm text-ink-600">
        {{ __('auth.login.no_account') }}
        <a href="{{ url('/register') }}" class="inline-flex min-h-11 items-center px-1 font-medium text-cobalt-600 hover:text-cobalt-700">{{ __('auth.login.register_link') }}</a>
    </p>

    <p class="mt-3 text-center text-xs leading-relaxed text-ink-500">{{ __('auth.login.help') }}</p>
@endsection
