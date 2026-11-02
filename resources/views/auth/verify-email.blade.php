@extends('layouts.auth')

@section('title', __('auth.verify.title'))
@section('subtitle', __('auth.verify.subtitle'))

@section('content')
    {{-- Banner sukses: kode baru terkirim (V2.4) atau tautan lama Fortify --}}
    @if (session('status') === 'verification-code-sent')
        <div role="status" class="flex items-start gap-2 rounded-[12px] border-[1.5px] border-mint-500 bg-mint-100 p-3 text-sm text-mint-700">
            <x-icon name="check" :size="16" class="mt-0.5 shrink-0" />
            <p>{{ __('auth.verify.code_sent') }}</p>
        </div>
    @elseif (session('status') === 'verification-link-sent')
        <div role="status" class="flex items-start gap-2 rounded-[12px] border-[1.5px] border-mint-500 bg-mint-100 p-3 text-sm text-mint-700">
            <x-icon name="check" :size="16" class="mt-0.5 shrink-0" />
            <p>{{ __('auth.verify.sent') }}</p>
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

    {{-- Keterangan: kode dikirim ke email --}}
    <div class="mt-5 flex items-start gap-3 rounded-[16px] border-[1.5px] border-ink-200 bg-surface p-4">
        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] bg-cobalt-500 text-white" aria-hidden="true">
            <x-icon name="mail" :size="18" />
        </span>
        <div class="min-w-0 text-sm">
            <p class="font-medium text-ink-900">{{ __('auth.verify.code_sent_to') }}</p>
            <p class="mt-0.5 break-all font-display text-[15px] font-extrabold text-ink-900">{{ auth()->user()?->email }}</p>
            <p class="mt-2 flex items-center gap-1.5 text-[13px] text-ink-500">
                <x-icon name="clock" :size="14" class="shrink-0" />
                {{ __('auth.verify.code_expiry_hint') }}
            </p>
        </div>
    </div>

    {{-- Form kode 6 angka --}}
    <form
        method="POST"
        action="{{ route('verification.code.verify') }}"
        class="mt-5 space-y-4"
        x-data="{ loading: false, digits: '' }"
        x-on:submit="loading = true"
        x-init="$el.querySelector('[aria-invalid=true]')?.focus()"
    >
        @csrf

        <div class="space-y-1.5">
            <label for="verification-code" class="block text-sm font-semibold text-ink-900">
                {{ __('auth.verify.code_label') }}
            </label>
            <input
                id="verification-code"
                name="code"
                type="text"
                inputmode="numeric"
                pattern="[0-9]*"
                maxlength="6"
                autocomplete="one-time-code"
                placeholder="000000"
                required
                x-model="digits"
                x-on:input="digits = digits.replace(/\D/g, '').slice(0, 6); if (digits.length === 6) $el.form.requestSubmit()"
                class="block h-16 w-full rounded-[12px] border-[1.5px] border-ink-900 bg-surface text-center font-display text-[26px] font-extrabold tracking-[0.35em] text-ink-900 placeholder:text-ink-300 focus:outline-none focus:ring-2 focus:ring-cobalt-500 {{ $errors->first('code') ? 'border-danger-500' : '' }}"
            >
            @if ($errors->first('code'))
                <p id="verification-code-error" class="flex items-center gap-1.5 text-sm text-danger-600">
                    <x-icon name="triangle-alert" :size="16" />
                    {{ $errors->first('code') }}
                </p>
            @endif
        </div>

        <x-button type="submit" class="w-full" size="lg" x-bind:disabled="loading" x-bind:aria-busy="loading.toString()">
            <span x-text="loading ? @js(__('auth.verify.code_loading')) : @js(__('auth.verify.code_submit'))">
                {{ __('auth.verify.code_submit') }}
            </span>
        </x-button>

        <p class="text-center text-xs leading-relaxed text-ink-500">
            {{ __('auth.verify.alternative') }}
        </p>
    </form>

    {{-- Kirim ulang kode dengan jeda 60 detik di sisi klien; server tetap throttled --}}
    <form
        method="POST"
        action="{{ route('verification.code.resend') }}"
        class="mt-2"
        x-data="{ cd: 0, tick: null, sending: false }"
        x-init="
            const until = Number(sessionStorage.getItem('tk_code_resend') || 0);
            cd = Math.max(0, Math.ceil((until - Date.now()) / 1000));
            if (cd > 0) tick = setInterval(() => { cd = Math.max(0, cd - 1); if (cd <= 0) { clearInterval(tick); sessionStorage.removeItem('tk_code_resend'); } }, 1000);
        "
        x-on:submit="
            sessionStorage.setItem('tk_code_resend', String(Date.now() + 60000));
            cd = 60;
            sending = true;
        "
    >
        @csrf

        <button
            type="submit"
            :disabled="cd > 0 || sending"
            x-bind:aria-busy="sending.toString()"
            class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-[12px] border-[1.5px] border-ink-900 px-4 text-sm font-semibold text-ink-900 transition-colors duration-150 hover:bg-ink-100 disabled:cursor-not-allowed disabled:opacity-60"
        >
            <span x-show="cd <= 0 && !sending">{{ __('auth.verify.code_resend') }}</span>
            <span x-show="sending && cd <= 0">{{ __('auth.verify.code_resend_loading') }}</span>
            <span x-show="cd > 0" x-text="'{{ __('auth.verify.code_cooldown', ['seconds' => '60']) }}'">Kirim ulang dalam 60 detik</span>
        </button>
    </form>

    <div class="mt-6 border-t border-ink-100 pt-4">
        <p class="text-center text-xs leading-relaxed text-ink-500">
            {{ __('auth.verify.browse_note') }}
        </p>
        <div class="mt-2 text-center">
            <form method="POST" action="{{ route('logout') }}" class="inline">
                @csrf
                <button type="submit" class="inline-flex min-h-11 items-center px-2 text-sm font-medium text-ink-600 hover:text-ink-900">
                    <x-icon name="log-out" :size="16" class="mr-1.5" />
                    {{ __('auth.verify.logout_button') }}
                </button>
            </form>
        </div>
    </div>
@endsection