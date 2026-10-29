@extends('layouts.app')

@section('title', __('profile.title'))

@section('content')
<div class="mx-auto max-w-4xl px-4 py-8 sm:px-6 lg:px-8">

    {{-- Breadcrumb & Judul Halaman --}}
    <div class="mb-6">
        <nav aria-label="Breadcrumb" class="mb-2 text-xs text-ink-500">
            <ol class="flex items-center gap-1.5">
                <li><a href="{{ url('/') }}" class="hover:text-cobalt-600">Beranda</a></li>
                <li aria-hidden="true">/</li>
                <li class="font-medium text-ink-700" aria-current="page">Profil</li>
            </ol>
        </nav>
        <h1 class="font-display text-2xl font-bold tracking-tight text-ink-900 sm:text-3xl">
            {{ __('profile.title') }}
        </h1>
        <p class="mt-1 text-sm text-ink-600">
            {{ __('profile.subtitle') }}
        </p>
    </div>

    {{-- Flash Status Toast/Banner --}}
    @if (session('status'))
        <div role="status" class="mb-6 flex items-start gap-3 rounded-control border-[1.5px] border-mint-500 bg-mint-100 p-4 text-sm text-mint-700 shadow-sticker">
            <x-icon name="check" :size="18" class="mt-0.5 shrink-0" />
            <p class="font-medium">{{ session('status') }}</p>
        </div>
    @endif

    {{-- Flash Warning Alert (mis. diarahkan dari rute pendaftaran saat profil belum lengkap) --}}
    @if (session('warning'))
        <div role="alert" class="mb-6 flex items-start gap-3 rounded-control border-[1.5px] border-amber-400 bg-amber-100 p-4 text-sm text-amber-900 shadow-sticker">
            <x-icon name="triangle-alert" :size="18" class="mt-0.5 shrink-0 text-amber-700" />
            <p class="font-medium">{{ session('warning') }}</p>
        </div>
    @endif

    {{-- Flash Validation Error Alert --}}
    @if ($errors->any())
        <div role="alert" class="mb-6 flex items-start gap-3 rounded-control border-[1.5px] border-danger-500 bg-danger-100 p-4 text-sm text-danger-700 shadow-sticker">
            <x-icon name="triangle-alert" :size="18" class="mt-0.5 shrink-0" />
            <div>
                <p class="font-semibold">{{ __('auth.error_summary') }}</p>
                <p class="mt-1">{{ $errors->first() }}</p>
            </div>
        </div>
    @endif

    @php
        $completion = $user->profileCompletionDetails();
        $totalItems = count($completion);
        $completedItems = collect($completion)->where('complete', true)->count();
        $isComplete = $user->isProfileComplete();
        $initials = mb_substr((string) $user->name, 0, 2);
    @endphp

    <div class="space-y-6">

        {{-- Kartu Kelengkapan Profil (F-05, FR-AUTH-008) --}}
        <section aria-labelledby="completion-heading" class="rounded-control border border-ink-200 bg-surface p-6 shadow-card">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-center gap-4">
                    <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-ink-900 font-display text-lg font-bold uppercase text-white shadow-sticker">
                        {{ $initials }}
                    </span>
                    <div>
                        <span class="block text-xs font-semibold uppercase tracking-wider text-ink-500">
                            {{ __('profile.completion.title') }}
                        </span>
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 id="completion-heading" class="font-display text-lg font-bold text-ink-900">
                                {{ $user->name }}
                            </h2>
                            @if ($isComplete)
                                <x-badge tone="mint" icon="check">
                                    {{ __('profile.completion.complete_badge') }}
                                </x-badge>
                            @else
                                <x-badge tone="neutral" icon="triangle-alert">
                                    {{ __('profile.completion.incomplete_badge') }}
                                </x-badge>
                            @endif
                        </div>
                        <p class="text-xs text-ink-500">{{ $user->email }}</p>
                    </div>
                </div>

                <div class="text-left sm:text-right">
                    <p class="text-xs font-semibold uppercase tracking-wider text-ink-500">
                        {{ __('profile.completion.progress', ['complete' => $completedItems, 'total' => $totalItems]) }}
                    </p>
                    <div class="mt-1.5 h-2 w-36 overflow-hidden rounded-full bg-ink-100">
                        <div class="h-full bg-cobalt-500 transition-all duration-300" style="width: {{ ($completedItems / $totalItems) * 100 }}%"></div>
                    </div>
                </div>
            </div>

            <hr class="my-5 border-ink-100">

            <div>
                <p class="text-xs text-ink-600">{{ __('profile.completion.hint') }}</p>
                <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                    @foreach ($completion as $key => $item)
                        <li class="flex items-center justify-between rounded-[8px] border border-ink-100 bg-paper/60 px-3 py-2 text-xs">
                            <div class="flex items-center gap-2">
                                @if ($item['complete'])
                                    <x-icon name="check" :size="16" class="text-mint-600 shrink-0" />
                                    <span class="font-medium text-ink-800">{{ $item['label'] }}</span>
                                @else
                                    <x-icon name="triangle-alert" :size="16" class="text-amber-600 shrink-0" />
                                    <span class="text-ink-600">{{ $item['label'] }}</span>
                                @endif
                            </div>

                            @if (! $item['complete'] && $item['action_route'])
                                <a href="{{ $item['action_route'] }}" class="inline-flex min-h-11 items-center font-medium text-cobalt-600 underline hover:text-cobalt-700">
                                    {{ $item['action_label'] }}
                                </a>
                            @elseif (! $item['complete'] && $item['target_id'])
                                <a href="#{{ $item['target_id'] }}" class="inline-flex min-h-11 items-center font-medium text-cobalt-600 underline hover:text-cobalt-700">
                                    {{ $item['action_label'] }}
                                </a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>

        {{-- Form Informasi Pribadi --}}
        <section aria-labelledby="personal-heading" class="rounded-control border border-ink-200 bg-surface p-6 shadow-card">
            <div class="mb-5">
                <h2 id="personal-heading" class="font-display text-lg font-bold text-ink-900">
                    {{ __('profile.personal.title') }}
                </h2>
                <p class="mt-0.5 text-xs text-ink-600">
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

                {{-- Nama Lengkap (Editable) --}}
                <x-input
                    id="name"
                    name="name"
                    type="text"
                    :label="__('profile.personal.name')"
                    :value="old('name', $user->name)"
                    required
                    maxlength="120"
                    :error="$errors->updateProfileInformation->first('name') ?: $errors->first('name')"
                />

                {{-- Nomor WhatsApp (Editable) --}}
                <div>
                    <x-input
                        id="phone"
                        name="phone"
                        type="tel"
                        inputmode="tel"
                        :label="__('profile.personal.phone')"
                        :value="old('phone', $user->phone)"
                        placeholder="081234567890"
                        :hint="__('profile.personal.phone_hint')"
                        :error="$errors->updateProfileInformation->first('phone') ?: $errors->first('phone')"
                    />
                </div>

                {{-- Asal Institusi (Hanya akun eksternal) --}}
                @if ($user->account_type === \App\Enums\AccountType::External)
                    <x-input
                        id="institution_name"
                        name="institution_name"
                        type="text"
                        :label="__('profile.personal.institution_name')"
                        :value="old('institution_name', $user->institution_name)"
                        required
                        maxlength="150"
                        :error="$errors->updateProfileInformation->first('institution_name') ?: $errors->first('institution_name')"
                    />
                @endif

                {{-- Read-Only Section: Akun & NIM --}}
                <div class="mt-4 rounded-[10px] border border-ink-150 bg-paper/50 p-4">
                    <p class="mb-3 text-xs font-semibold uppercase tracking-wider text-ink-500">Informasi identitas akun (tetap)</p>

                    <div class="grid gap-3 sm:grid-cols-2">
                        {{-- Jenis Akun --}}
                        <div>
                            <span class="block text-xs font-medium text-ink-500">{{ __('profile.personal.account_type') }}</span>
                            <span class="mt-0.5 inline-block text-sm font-semibold text-ink-900">
                                {{ $user->account_type->label() }}
                            </span>
                        </div>

                        {{-- Email --}}
                        <div>
                            <span class="block text-xs font-medium text-ink-500">{{ __('profile.personal.email') }}</span>
                            <span class="mt-0.5 inline-block text-sm font-semibold text-ink-900">
                                {{ $user->email }}
                            </span>
                            <p class="mt-0.5 text-[11px] text-ink-500">{{ __('profile.personal.email_hint') }}</p>
                        </div>

                        {{-- Mahasiswa UMB: NIM, Prodi, Fakultas, Angkatan --}}
                        @if ($user->account_type === \App\Enums\AccountType::Umb)
                            <div>
                                <span class="block text-xs font-medium text-ink-500">{{ __('profile.personal.nim') }}</span>
                                <span class="mt-0.5 inline-block font-mono text-sm font-bold tracking-wider text-ink-900">
                                    {{ $user->nim ?? '-' }}
                                </span>
                                <p class="mt-0.5 text-[11px] text-ink-500">{{ __('profile.personal.nim_hint') }}</p>
                            </div>

                            <div>
                                <span class="block text-xs font-medium text-ink-500">{{ __('profile.personal.study_program') }}</span>
                                <span class="mt-0.5 inline-block text-sm font-semibold text-ink-900">
                                    {{ $user->studyProgram?->name ?? 'Prodi belum terdata' }}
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
                        @endif
                    </div>
                </div>

                <div class="pt-2">
                    <x-button type="submit" variant="primary" x-bind:disabled="loading">
                        <span x-text="loading ? @js(__('profile.personal.saving')) : @js(__('profile.personal.save'))">
                            {{ __('profile.personal.save') }}
                        </span>
                    </x-button>
                </div>
            </form>
        </section>

        {{-- Form Keamanan & Password --}}
        <section aria-labelledby="security-heading" class="rounded-control border border-ink-200 bg-surface p-6 shadow-card">
            <div class="mb-5">
                <h2 id="security-heading" class="font-display text-lg font-bold text-ink-900">
                    {{ __('profile.security.title') }}
                </h2>
                <p class="mt-0.5 text-xs text-ink-600">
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

                {{-- Password Saat Ini --}}
                <x-password-input
                    name="current_password"
                    :label="__('profile.security.current_password')"
                    autocomplete="current-password"
                    required
                    :error="$errors->updatePassword->first('current_password') ?: $errors->first('current_password')"
                />

                {{-- Password Baru --}}
                <x-password-input
                    name="password"
                    :label="__('profile.security.new_password')"
                    autocomplete="new-password"
                    required
                    :hint="__('profile.security.password_hint')"
                    :error="$errors->updatePassword->first('password') ?: $errors->first('password')"
                />

                {{-- Konfirmasi Password Baru --}}
                <x-password-input
                    name="password_confirmation"
                    :label="__('profile.security.new_password_confirmation')"
                    autocomplete="new-password"
                    required
                    :error="$errors->updatePassword->first('password_confirmation') ?: $errors->first('password_confirmation')"
                />

                <div class="pt-2">
                    <x-button type="submit" variant="secondary" x-bind:disabled="loading">
                        <span x-text="loading ? @js(__('profile.security.saving')) : @js(__('profile.security.save'))">
                            {{ __('profile.security.save') }}
                        </span>
                    </x-button>
                </div>
            </form>
        </section>

        {{-- Informasi Penghapusan Akun (F-05, BR Privasi) --}}
        <section aria-label="Informasi penghapusan akun" class="rounded-control border border-dashed border-ink-200 bg-paper/40 p-4 text-xs text-ink-600">
            <div class="flex items-center gap-2">
                <x-icon name="info" :size="16" class="text-ink-400 shrink-0" />
                <p>{{ __('profile.account_actions.delete_hint') }}</p>
            </div>
        </section>

    </div>
</div>
@endsection
