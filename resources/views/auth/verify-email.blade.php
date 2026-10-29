@extends('layouts.auth')

@section('title', __('auth.verify.title'))
@section('subtitle', __('auth.verify.subtitle'))

@section('content')
    @if (session('status') === 'verification-link-sent')
        <div role="status" class="flex items-start gap-2 rounded-control border-[1.5px] border-mint-500 bg-mint-100 p-3 text-sm text-mint-700">
            <x-icon name="check" :size="16" class="mt-0.5" />
            <p>{{ __('auth.verify.sent') }}</p>
        </div>
    @endif

    <div class="mt-4 rounded-control border border-ink-200 bg-ink-50 p-4 text-sm text-ink-700">
        <p class="leading-relaxed">
            {{ __('auth.verify.notice') }}
        </p>
        @if (auth()->user()?->email)
            <p class="mt-2 font-medium text-ink-900">
                {{ auth()->user()->email }}
            </p>
        @endif
    </div>

    <form
        method="POST"
        action="{{ route('verification.send') }}"
        class="mt-6"
        x-data="{ loading: false }"
        x-on:submit="loading = true"
    >
        @csrf

        <x-button type="submit" class="w-full" x-bind:disabled="loading" x-bind:aria-busy="loading.toString()">
            <x-icon name="mail" :size="18" class="mr-2" />
            <span x-text="loading ? @js(__('auth.verify.resend_loading')) : @js(__('auth.verify.resend_button'))">{{ __('auth.verify.resend_button') }}</span>
        </x-button>
    </form>

    <p class="mt-4 text-center text-xs leading-relaxed text-ink-500">
        {{ __('auth.verify.check_spam') }}
    </p>

    <div class="mt-6 border-t border-ink-100 pt-4 text-center">
        <form method="POST" action="{{ route('logout') }}" class="inline">
            @csrf
            <button type="submit" class="inline-flex min-h-11 items-center px-2 text-sm font-medium text-ink-600 hover:text-ink-900">
                <x-icon name="log-out" :size="16" class="mr-1.5" />
                {{ __('auth.verify.logout_button') }}
            </button>
        </form>
    </div>
@endsection

