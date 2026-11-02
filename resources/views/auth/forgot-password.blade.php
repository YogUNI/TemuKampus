@extends('layouts.auth')

@section('title', __('auth.forgot.title'))
@section('subtitle', __('auth.forgot.subtitle'))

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
        action="{{ route('password.email') }}"
        class="mt-5 space-y-4"
        x-data="{ loading: false }"
        x-on:submit="loading = true"
        x-init="$el.querySelector('[aria-invalid=true]')?.focus()"
    >
        @csrf

        <x-input
            name="email"
            type="email"
            variant="auth"
            :label="__('auth.forgot.email')"
            :placeholder="__('auth.email_placeholder')"
            :value="old('email')"
            autocomplete="username"
            inputmode="email"
            autofocus
            required
            :error="$errors->first('email')"
        />

        <x-button type="submit" class="w-full" size="lg" x-bind:disabled="loading" x-bind:aria-busy="loading.toString()">
            <span x-text="loading ? @js(__('auth.forgot.loading')) : @js(__('auth.forgot.submit'))">{{ __('auth.forgot.submit') }}</span>
        </x-button>

        {{-- Catatan masa berlaku tautan, sesuai desain halaman Lupa password --}}
        <div class="flex items-start gap-2.5 rounded-[12px] border border-ink-200 bg-paper px-3.5 py-3 text-[13px] leading-relaxed text-ink-600">
            <x-icon name="clock" :size="15" class="mt-0.5 shrink-0 text-ink-500" />
            <p>{{ __('auth.forgot.expiry_note') }}</p>
        </div>
    </form>

    <p class="mt-5 border-t border-ink-100 pt-4 text-center text-sm text-ink-600">
        <a href="{{ route('login') }}" class="inline-flex min-h-11 items-center px-1 font-medium text-cobalt-600 hover:text-cobalt-700">
            <x-icon name="arrow-left" :size="16" class="mr-1.5" />
            {{ __('auth.forgot.back_to_login') }}
        </a>
    </p>
@endsection