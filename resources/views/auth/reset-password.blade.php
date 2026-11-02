@extends('layouts.auth')

@section('title', __('auth.reset.title'))
@section('subtitle', __('auth.reset.subtitle'))

@section('content')
    @if (session('status'))
        <div role="status" class="flex items-start gap-2 rounded-[12px] border-[1.5px] border-mint-500 bg-mint-100 p-3 text-sm text-mint-700">
            <x-icon name="check" :size="16" class="mt-0.5 shrink-0" />
            <p>{{ session('status') }}</p>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="flex items-start gap-2 rounded-[12px] border-[1.5px] border-danger-500 bg-danger-100 p-3 text-sm text-danger-700 {{ session('status') ? 'mt-3' : '' }}">
            <x-icon name="triangle-alert" :size="16" class="mt-0.5 shrink-0" />
            <div>
                <p class="font-medium">{{ __('auth.error_summary') }}</p>
                <p class="mt-0.5">{{ $errors->first() }}</p>
            </div>
        </div>
    @endif

    <form
        method="POST"
        action="{{ route('password.update') }}"
        class="mt-5 space-y-4"
        x-data="{ loading: false }"
        x-on:submit="loading = true"
        x-init="$el.querySelector('[aria-invalid=true]')?.focus()"
    >
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') ?? request()->route('token') }}">

        <x-input
            name="email"
            type="email"
            variant="auth"
            :label="__('auth.reset.email')"
            :placeholder="__('auth.email_placeholder')"
            :value="old('email', $request->email ?? request()->email)"
            autocomplete="username"
            inputmode="email"
            required
            :error="$errors->first('email')"
        />

        <x-password-input
            name="password"
            variant="auth"
            :label="__('auth.reset.password')"
            autocomplete="new-password"
            :checklist="true"
            required
            :error="$errors->first('password')"
        />

        <x-password-input
            name="password_confirmation"
            variant="auth"
            :label="__('auth.reset.password_confirmation')"
            autocomplete="new-password"
            required
            :error="$errors->first('password_confirmation')"
        />

        <x-button type="submit" class="w-full" size="lg" x-bind:disabled="loading" x-bind:aria-busy="loading.toString()">
            <span x-text="loading ? @js(__('auth.reset.loading')) : @js(__('auth.reset.submit'))">{{ __('auth.reset.submit') }}</span>
        </x-button>

        <div class="flex items-start gap-2.5 rounded-[12px] border border-ink-200 bg-paper px-3.5 py-3 text-[13px] leading-relaxed text-ink-600">
            <x-icon name="shield-check" :size="15" class="mt-0.5 shrink-0 text-ink-500" />
            <p>{{ __('auth.reset.security_note') }}</p>
        </div>
    </form>

    <p class="mt-5 border-t border-ink-100 pt-4 text-center text-sm text-ink-600">
        <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center px-1 font-medium text-cobalt-600 hover:text-cobalt-700">
            <x-icon name="arrow-left" :size="16" class="mr-1.5" />
            {{ __('auth.reset.back_to_login') }}
        </a>
    </p>
@endsection