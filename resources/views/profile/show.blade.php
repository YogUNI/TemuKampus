@extends('layouts.app')

@section('title', __('profile.title'))

@section('content')
    @php
        $completion = $user->profileCompletionDetails();
        $totalItems = count($completion);
        $completedItems = collect($completion)->where('complete', true)->count();
        $isComplete = $user->isProfileComplete();
        $initials = mb_substr((string) $user->name, 0, 2);
        $percent = $totalItems > 0 ? (int) round(($completedItems / $totalItems) * 100) : 100;
        $canOpenPanel = $user->can('access-organizer-area');
    @endphp

    <div class="mx-auto w-full max-w-[1120px] px-4 pb-20 pt-8 sm:px-6 lg:px-8">

        {{-- Kepala halaman --}}
        <header>
            <nav aria-label="Breadcrumb" class="mb-2 text-xs text-ink-500">
                <ol class="flex items-center gap-1.5">
                    <li><a href="{{ url('/') }}" class="hover:text-cobalt-600">Beranda</a></li>
                    <li aria-hidden="true">/</li>
                    <li class="font-medium text-ink-700" aria-current="page">Profil</li>
                </ol>
            </nav>
            <h1 class="font-display text-[30px] font-extrabold tracking-[-0.03em] text-ink-900 sm:text-[36px]">
                {{ __('profile.title') }}
            </h1>
            <p class="mt-1.5 text-[15px] leading-relaxed text-ink-500">
                {{ __('profile.subtitle') }}
            </p>
        </header>

        {{-- Banner sukses / peringatan / galat --}}
        @if (session('status'))
            <div role="status" class="mt-5 flex items-start gap-3 rounded-[12px] border-[1.5px] border-mint-500 bg-mint-100 p-4 text-sm text-mint-700">
                <x-icon name="check" :size="18" class="mt-0.5 shrink-0" />
                <p class="font-medium">{{ session('status') }}</p>
            </div>
        @endif

        @if (session('warning'))
            <div role="alert" class="mt-5 flex items-start gap-3 rounded-[12px] border-[1.5px] border-amber-400 bg-amber-100 p-4 text-sm text-amber-900">
                <x-icon name="triangle-alert" :size="18" class="mt-0.5 shrink-0 text-amber-700" />
                <p class="font-medium">{{ session('warning') }}</p>
            </div>
        @endif

        @if ($errors->any() && ! $errors->hasBag('updatePassword'))
            <div role="alert" class="mt-5 flex items-start gap-3 rounded-[12px] border-[1.5px] border-danger-500 bg-danger-100 p-4 text-sm text-danger-700">
                <x-icon name="triangle-alert" :size="18" class="mt-0.5 shrink-0" />
                <div>
                    <p class="font-semibold">{{ __('auth.error_summary') }}</p>
                    <p class="mt-1">{{ $errors->first() }}</p>
                </div>
            </div>
        @endif

        {{-- Kartu identitas --}}
        <section aria-label="Identitas akun" class="mt-6 flex flex-col gap-6 rounded-[20px] border-[1.5px] border-ink-900 bg-surface p-6 shadow-sticker sm:p-7 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex min-w-0 items-center gap-4">
                <span class="flex h-16 w-16 shrink-0 items-center justify-center rounded-[18px] border-[1.5px] border-ink-900 bg-cobalt-500 font-display text-[22px] font-extrabold uppercase text-white" aria-hidden="true">
                    {{ $initials }}
                </span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-display text-[24px] font-extrabold tracking-[-0.02em] text-ink-900">{{ $user->name }}</h2>
                        <x-badge tone="outline">{{ $user->role->label() }}</x-badge>
                    </div>
                    <p class="mt-0.5 truncate text-sm text-ink-500">{{ $user->email }}</p>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @if ($isComplete)
                            <x-badge tone="mint" icon="check">{{ __('profile.completion.complete_badge') }}</x-badge>
                        @else
                            <x-badge tone="neutral" icon="triangle-alert">{{ __('profile.completion.incomplete_badge') }}</x-badge>
                        @endif
                        @if ($user->hasVerifiedEmail())
                            <x-badge tone="mint" icon="shield-check">{{ __('profile.account.email_verified') }}</x-badge>
                        @else
                            <x-badge tone="signal" icon="shield-alert">
                                <a href="{{ route('verification.notice') }}" class="hover:underline">{{ __('profile.account.email_unverified') }}</a>
                            </x-badge>
                        @endif
                    </div>
                </div>
            </div>

            <div class="shrink-0 lg:w-[260px]">
                <div class="flex items-end justify-between">
                    <p class="text-xs font-semibold text-ink-500">
                        {{ __('profile.completion.progress', ['complete' => $completedItems, 'total' => $totalItems]) }}
                    </p>
                    <p class="font-display text-xl font-extrabold text-ink-900">{{ $percent }}%</p>
                </div>
                <div class="mt-1.5 h-2.5 overflow-hidden rounded-full border-[1.5px] border-ink-900 bg-paper">
                    <div class="{{ $isComplete ? 'bg-mint-500' : 'bg-cobalt-500' }} h-full rounded-full transition-all duration-300" style="width: {{ $percent }}%"></div>
                </div>
            </div>
        </section>

        <div class="mt-6 grid items-start gap-6 lg:grid-cols-[minmax(0,1fr)_340px]">

            {{-- Kolom utama: data akun + keamanan --}}
            <div class="space-y-6">

                {{-- Informasi pribadi --}}
                <section aria-labelledby="personal-heading" class="rounded-[20px] border-[1.5px] border-ink-200 bg-surface p-6 sm:p-7">
                    <div class="mb-5">
                        <h2 id="personal-heading" class="font-display text-lg font-extrabold text-ink-900">
                            {{ __('profile.personal.title') }}
                        </h2>
                        <p class="mt-0.5 text-sm text-ink-500">
                            {{ __('profile.personal.subtitle') }}
                        </p>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('profile.update') }}"
                        class="space-y-4"
                        x-data="{ loading: false }"
                        x-on:submit="loading = true"
                    >
                        @csrf
                        @method('PUT')

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <x-input
                                    id="name"
                                    name="name"
                                    :label="__('profile.personal.name')"
                                    :value="old('name', $user->name)"
                                    required
                                    :error="$errors->first('name')"
                                />
                            </div>

                            <div class="sm:col-span-2">
                                <x-input
                                    name="email"
                                    type="email"
                                    :label="__('profile.personal.email')"
                                    :value="$user->email"
                                    disabled
                                    :hint="__('profile.personal.email_hint')"
                                />
                            </div>

                            <div class="sm:col-span-2">
                                <x-input
                                    id="phone"
                                    name="phone"
                                    type="tel"
                                    inputmode="tel"
                                    :label="__('profile.personal.phone')"
                                    :value="old('phone', $user->phone)"
                                    :placeholder="'081234567890'"
                                    :hint="__('profile.personal.phone_hint')"
                                    :error="$errors->first('phone')"
                                />
                            </div>

                            @if ($user->account_type->isUmb())
                                {{-- Identitas UMB: hanya bisa diubah lewat admin — dibaca dari NIM --}}
                                <div class="sm:col-span-2 grid gap-3 rounded-[12px] border-[1.5px] border-ink-200 bg-paper p-4 sm:grid-cols-3">
                                    <div>
                                        <span class="block text-xs font-medium text-ink-500">{{ __('profile.personal.nim') }}</span>
                                        <span class="mt-0.5 inline-block font-display text-sm font-extrabold tracking-wider text-ink-900">
                                            {{ $user->nim ?? '-' }}
                                        </span>
                                        <p class="mt-0.5 text-[11px] text-ink-500">{{ __('profile.personal.nim_hint') }}</p>
                                    </div>
                                    <div>
                                        <span class="block text-xs font-medium text-ink-500">{{ __('profile.personal.study_program') }}</span>
                                        <span class="mt-0.5 inline-block text-sm font-semibold text-ink-900">
                                            {{ $user->studyProgram?->name ?? '-' }}
                                        </span>
                                        @if ($user->studyProgram?->faculty)
                                            <span class="block text-[11px] text-ink-500">
                                                {{ $user->studyProgram->faculty->name }}
                                            </span>
                                        @endif
                                    </div>
                                    <div>
                                        <span class="block text-xs font-medium text-ink-500">{{ __('profile.personal.cohort_year') }}</span>
                                        <span class="mt-0.5 inline-block text-sm font-semibold text-ink-900">
                                            {{ $user->cohort_year ?? '-' }}
                                        </span>
                                    </div>
                                </div>
                            @else
                                <div class="sm:col-span-2">
                                    <x-input
                                        id="institution_name"
                                        name="institution_name"
                                        :label="__('profile.personal.institution_name')"
                                        :value="old('institution_name', $user->institution_name)"
                                        :error="$errors->first('institution_name')"
                                    />
                                </div>
                            @endif
                        </div>

                        <div class="pt-1">
                            <x-button type="submit" x-bind:disabled="loading" x-bind:aria-busy="loading.toString()">
                                <span x-text="loading ? @js(__('profile.personal.saving')) : @js(__('profile.personal.save'))">
                                    {{ __('profile.personal.save') }}
                                </span>
                            </x-button>
                        </div>
                    </form>
                </section>

                {{-- Keamanan & password --}}
                <section aria-labelledby="security-heading" class="rounded-[20px] border-[1.5px] border-ink-200 bg-surface p-6 sm:p-7">
                    <div class="mb-5">
                        <h2 id="security-heading" class="font-display text-lg font-extrabold text-ink-900">
                            {{ __('profile.security.title') }}
                        </h2>
                        <p class="mt-0.5 text-sm text-ink-500">
                            {{ __('profile.security.subtitle') }}
                        </p>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('profile.password.update') }}"
                        class="space-y-4"
                        x-data="{ loading: false }"
                        x-on:submit="loading = true"
                    >
                        @csrf
                        @method('PUT')

                        @if ($errors->updatePassword->any())
                            <div role="alert" class="flex items-start gap-3 rounded-[12px] border-[1.5px] border-danger-500 bg-danger-100 p-4 text-sm text-danger-700">
                                <x-icon name="triangle-alert" :size="18" class="mt-0.5 shrink-0" />
                                <div>
                                    <p class="font-semibold">{{ __('auth.error_summary') }}</p>
                                    <p class="mt-1">{{ $errors->updatePassword->first() }}</p>
                                </div>
                            </div>
                        @endif

                        <div class="grid gap-4 sm:grid-cols-2">
                            <div class="sm:col-span-2">
                                <x-password-input
                                    name="current_password"
                                    :label="__('profile.security.current_password')"
                                    autocomplete="current-password"
                                    required
                                    :error="$errors->updatePassword->first('current_password') ?: $errors->first('current_password')"
                                />
                            </div>

                            <x-password-input
                                name="password"
                                :label="__('profile.security.new_password')"
                                autocomplete="new-password"
                                :checklist="true"
                                required
                                :error="$errors->updatePassword->first('password') ?: $errors->first('password')"
                            />

                            <x-password-input
                                name="password_confirmation"
                                :label="__('profile.security.new_password_confirmation')"
                                autocomplete="new-password"
                                required
                                :error="$errors->updatePassword->first('password_confirmation') ?: $errors->first('password_confirmation')"
                            />
                        </div>

                        <div class="pt-1">
                            <x-button type="submit" variant="secondary" x-bind:disabled="loading" x-bind:aria-busy="loading.toString()">
                                <span x-text="loading ? @js(__('profile.security.saving')) : @js(__('profile.security.save'))">
                                    {{ __('profile.security.save') }}
                                </span>
                            </x-button>
                        </div>
                    </form>
                </section>
            </div>

            {{-- Kolom samping: kelengkapan + ringkasan akun --}}
            <aside class="space-y-6 lg:sticky lg:top-24">
                {{-- Kelengkapan profil --}}
                <section aria-labelledby="completion-heading" class="rounded-[20px] border-[1.5px] border-ink-200 bg-surface p-5">
                    <div class="flex items-center justify-between gap-2">
                        <h2 id="completion-heading" class="font-display text-base font-extrabold text-ink-900">
                            {{ __('profile.completion.title') }}
                        </h2>
                        @if ($isComplete)
                            <x-badge tone="mint" icon="check">{{ __('profile.completion.complete_badge') }}</x-badge>
                        @else
                            <x-badge tone="neutral" icon="triangle-alert">{{ __('profile.completion.incomplete_badge') }}</x-badge>
                        @endif
                    </div>

                    <p class="mt-1.5 text-[13px] leading-relaxed text-ink-500">
                        {{ __('profile.completion.hint') }}
                    </p>

                    <ul class="mt-4 space-y-2">
                        @foreach ($completion as $item)
                            <li class="flex items-center justify-between gap-2 rounded-[10px] border border-ink-100 bg-paper/70 px-3 py-2 text-[13px]">
                                <span class="flex items-center gap-2">
                                    @if ($item['complete'])
                                        <x-icon name="check-circle" :size="16" class="shrink-0 text-mint-600" aria-hidden="true" />
                                    @else
                                        <x-icon name="x-circle" :size="16" class="shrink-0 text-ink-300" aria-hidden="true" />
                                    @endif
                                    <span class="{{ $item['complete'] ? 'font-medium text-ink-900' : 'text-ink-600' }}">
                                        {{ $item['label'] }}
                                    </span>
                                </span>
                                @if (! $item['complete'] && $item['action_route'])
                                    <a href="{{ $item['action_route'] }}" class="font-semibold text-cobalt-600 hover:text-cobalt-700">
                                        {{ $item['action_label'] }}
                                    </a>
                                @elseif (! $item['complete'] && $item['target_id'])
                                    <a href="#{{ $item['target_id'] }}" class="font-semibold text-cobalt-600 hover:text-cobalt-700">
                                        {{ $item['action_label'] }}
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </section>

                {{-- Ringkasan akun --}}
                <section aria-labelledby="account-heading" class="rounded-[20px] border-[1.5px] border-ink-200 bg-surface p-5">
                    <h2 id="account-heading" class="font-display text-base font-extrabold text-ink-900">
                        {{ __('profile.account.title') }}
                    </h2>

                    <dl class="mt-3 space-y-3 text-sm">
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-ink-500">{{ __('profile.account.type') }}</dt>
                            <dd class="font-semibold text-ink-900">{{ $user->account_type->label() }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-ink-500">{{ __('profile.account.registered_since') }}</dt>
                            <dd class="font-semibold text-ink-900">{{ $user->created_at?->translatedFormat('d F Y') ?? '-' }}</dd>
                        </div>
                        <div class="flex items-center justify-between gap-3">
                            <dt class="text-ink-500">{{ __('profile.account.email_status') }}</dt>
                            <dd>
                                @if ($user->hasVerifiedEmail())
                                    <x-badge tone="mint" icon="check">{{ __('profile.account.email_verified') }}</x-badge>
                                @else
                                    <a href="{{ route('verification.notice') }}" class="font-semibold text-cobalt-600 hover:text-cobalt-700">
                                        {{ __('profile.account.email_unverified_cta') }}
                                    </a>
                                @endif
                            </dd>
                        </div>
                    </dl>

                    <div class="mt-4 border-t border-ink-100 pt-4">
                        @if ($canOpenPanel)
                            <a href="{{ route('organizer.dashboard') }}" class="group inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-[12px] border-[1.5px] border-ink-900 bg-ink-900 px-4 text-sm font-bold text-white transition-colors duration-150 hover:bg-ink-800">
                                <x-icon name="gauge" :size="16" />
                                {{ __('profile.account.panel_link') }}
                                <x-icon name="arrow-right" :size="14" class="transition-transform duration-150 group-hover:translate-x-0.5" />
                            </a>
                        @else
                            <p class="text-[13px] leading-relaxed text-ink-500">
                                {{ __('profile.account.apply_hint') }}
                            </p>
                            <a href="{{ route('applications.create') }}" class="mt-2 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-[12px] border-[1.5px] border-ink-900 px-4 text-sm font-bold text-ink-900 transition-colors duration-150 hover:bg-ink-100">
                                {{ __('profile.account.apply_link') }}
                            </a>
                        @endif
                    </div>
                </section>

                {{-- Penghapusan akun --}}
                <section aria-label="Informasi penghapusan akun" class="rounded-[16px] border border-dashed border-ink-200 bg-paper/50 p-4 text-xs leading-relaxed text-ink-600">
                    <div class="flex items-start gap-2">
                        <x-icon name="info" :size="16" class="mt-0.5 shrink-0 text-ink-400" />
                        <p>{{ __('profile.account_actions.delete_hint') }}</p>
                    </div>
                </section>
            </aside>
        </div>
    </div>
@endsection