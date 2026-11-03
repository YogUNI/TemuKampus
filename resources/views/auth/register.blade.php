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

        $card = 'flex h-full items-start gap-3 rounded-[14px] border-[1.5px] border-ink-200 bg-surface p-3.5 text-left transition-colors duration-150 '
            .'hover:border-ink-400 peer-checked:border-ink-900 peer-checked:bg-cobalt-50 '
            .'peer-focus-visible:ring-2 peer-focus-visible:ring-cobalt-500 peer-focus-visible:ring-offset-2';

        $pair = 'grid gap-[var(--auth-gap,16px)] sm:grid-cols-2';

        // Tipe organisasi yang boleh diusulkan sendiri (kampus hanya lewat admin).
        $organizationTypes = collect(\App\Enums\OrganizationType::cases())
            ->reject(fn ($type) => $type === \App\Enums\OrganizationType::Kampus)
            ->values();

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
        x-data="{
            peran: @js(old('peran', $peran ?? 'peserta')),
            type: @js(old('account_type', 'umb')),
            orgType: @js(old('organization_type', '')),
            loading: false,
        }"
        x-on:submit="loading = true"
        x-init="$el.querySelector('[aria-invalid=true]')?.focus()"
    >
        @csrf

        {{-- Pintu masuk (V2.6): peserta atau perwakilan ormawa — satu akun, dua alur. --}}
        <fieldset>
            <legend class="mb-2 text-sm font-semibold text-ink-900">{{ __('auth.register.peran') }}</legend>

            <div class="grid gap-2 sm:grid-cols-2">
                <label class="cursor-pointer">
                    <input type="radio" name="peran" value="peserta" x-model="peran" class="peer sr-only">
                    <span class="{{ $card }}">
                        <x-icon name="ticket" :size="18" class="mt-0.5 shrink-0 text-cobalt-600" />
                        <span>
                            <span class="block text-sm font-bold text-ink-900">{{ __('auth.register.peran_peserta') }}</span>
                            <span class="mt-0.5 block text-[12px] leading-snug text-ink-500">{{ __('auth.register.peran_peserta_hint') }}</span>
                        </span>
                    </span>
                </label>

                <label class="cursor-pointer">
                    <input type="radio" name="peran" value="penyelenggara" x-model="peran" class="peer sr-only">
                    <span class="{{ $card }}">
                        <x-icon name="building" :size="18" class="mt-0.5 shrink-0 text-cobalt-600" />
                        <span>
                            <span class="block text-sm font-bold text-ink-900">{{ __('auth.register.peran_penyelenggara') }}</span>
                            <span class="mt-0.5 block text-[12px] leading-snug text-ink-500">{{ __('auth.register.peran_penyelenggara_hint') }}</span>
                        </span>
                    </span>
                </label>
            </div>

            @if ($errors->has('peran'))
                <p class="mt-2 flex items-center gap-1.5 text-sm text-danger-600">
                    <x-icon name="triangle-alert" :size="16" /> {{ $errors->first('peran') }}
                </p>
            @endif
        </fieldset>

        {{-- Catatan jalur penyelenggara: ditinjau admin, tetap satu akun. --}}
        <div
            x-show="peran === 'penyelenggara'"
            x-cloak
            class="flex items-start gap-2.5 rounded-[12px] border-[1.5px] border-cobalt-500 bg-cobalt-50 p-3 text-[13px] leading-relaxed text-ink-700"
        >
            <x-icon name="shield-check" :size="16" class="mt-0.5 shrink-0 text-cobalt-600" />
            <p>{{ __('auth.register.organizer_notice') }}</p>
        </div>

        {{-- Identitas pengurus: dua kolom supaya form Daftar muat tanpa gulir di laptop. --}}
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

        {{-- ---------------------------------------------------------------- --}}
        {{-- Jalur peserta: jenis akun + NIM / institusi                       --}}
        {{-- ---------------------------------------------------------------- --}}
        <div x-show="peran === 'peserta'" class="space-y-[var(--auth-gap,16px)]">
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
                        x-bind:required="type === 'umb' && peran === 'peserta'"
                        x-bind:disabled="peran !== 'peserta' || type !== 'umb'"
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
                        x-bind:required="type === 'external' && peran === 'peserta'"
                        x-bind:disabled="peran !== 'peserta' || type !== 'external'"
                        :error="$errors->first('institution_name')"
                    />
                </div>
            </div>
        </div>

        {{-- ---------------------------------------------------------------- --}}
        {{-- Jalur penyelenggara: identitas organisasi (form pendek)            --}}
        {{-- ---------------------------------------------------------------- --}}
        <div x-show="peran === 'penyelenggara'" x-cloak class="space-y-[var(--auth-gap,16px)]">
            <div class="rounded-[14px] border-[1.5px] border-ink-200 bg-paper/60 p-3.5">
                <p class="mb-3 text-xs font-semibold text-ink-600">{{ __('auth.register.organization_section') }}</p>

                <div class="space-y-3">
                    <x-input
                        variant="auth"
                        name="organization_name"
                        :label="__('auth.register.organization_name')"
                        :placeholder="__('auth.register.organization_name_placeholder')"
                        :value="old('organization_name')"
                        autocomplete="organization"
                        x-bind:required="peran === 'penyelenggara'"
                        x-bind:disabled="peran !== 'penyelenggara'"
                        :error="$errors->first('organization_name')"
                    />

                    <div class="{{ $pair }}">
                        <div class="space-y-1.5">
                            <label for="organization_type" class="block text-sm font-medium text-ink-900">
                                {{ __('auth.register.organization_type') }}
                            </label>
                            <div class="relative">
                                <select
                                    id="organization_type"
                                    name="organization_type"
                                    x-model="orgType"
                                    x-bind:disabled="peran !== 'penyelenggara'"
                                    class="block h-[var(--field-h,52px)] w-full appearance-none rounded-[12px] border-[1.5px] bg-surface px-4 pr-10 text-base font-medium text-ink-900 transition-colors duration-150 hover:border-cobalt-500 focus:outline-none focus:ring-2 focus:ring-cobalt-500 {{ $errors->first('organization_type') ? 'border-danger-500' : 'border-ink-900' }}"
                                >
                                    <option value="">{{ __('auth.register.organization_type_placeholder') }}</option>
                                    @foreach ($organizationTypes as $type)
                                        <option value="{{ $type->value }}" @selected(old('organization_type') === $type->value)>
                                            {{ $type->label() }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-ink-500">
                                    <x-icon name="chevron-down" :size="18" />
                                </span>
                            </div>
                            @if ($errors->first('organization_type'))
                                <p class="flex items-center gap-1.5 text-sm text-danger-600">
                                    <x-icon name="triangle-alert" :size="16" /> {{ $errors->first('organization_type') }}
                                </p>
                            @endif
                        </div>

                        <div class="space-y-1.5" x-show="['hima', 'bem_fakultas'].includes(orgType)">
                            <label for="faculty_id" class="block text-sm font-medium text-ink-900">
                                {{ __('auth.register.faculty') }}
                            </label>
                            <div class="relative">
                                <select
                                    id="faculty_id"
                                    name="faculty_id"
                                    x-bind:disabled="peran !== 'penyelenggara' || ! ['hima', 'bem_fakultas'].includes(orgType)"
                                    class="block h-[var(--field-h,52px)] w-full appearance-none rounded-[12px] border-[1.5px] bg-surface px-4 pr-10 text-base font-medium text-ink-900 transition-colors duration-150 hover:border-cobalt-500 focus:outline-none focus:ring-2 focus:ring-cobalt-500 {{ $errors->first('faculty_id') ? 'border-danger-500' : 'border-ink-900' }}"
                                >
                                    <option value="">{{ __('auth.register.faculty_placeholder') }}</option>
                                    @foreach ($faculties as $faculty)
                                        <option value="{{ $faculty->id }}" @selected((int) old('faculty_id') === $faculty->id)>
                                            {{ $faculty->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <span class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-ink-500">
                                    <x-icon name="chevron-down" :size="18" />
                                </span>
                            </div>
                            @if ($errors->first('faculty_id'))
                                <p class="flex items-center gap-1.5 text-sm text-danger-600">
                                    <x-icon name="triangle-alert" :size="16" /> {{ $errors->first('faculty_id') }}
                                </p>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Kontak & kredensial: dipakai kedua jalur --}}
        <div class="{{ $pair }}">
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

            {{-- NIM opsional untuk pengurus: kalau diisi, akun terhubung ke prodi. --}}
            <div x-show="peran === 'penyelenggara'" x-cloak>
                <x-input
                    variant="auth"
                    name="nim"
                    :label="__('auth.register.nim_optional')"
                    :value="old('nim')"
                    inputmode="numeric"
                    maxlength="11"
                    autocomplete="off"
                    pattern="[0-9]*"
                    x-bind:disabled="peran !== 'penyelenggara'"
                    :hint="__('auth.register.nim_optional_hint')"
                    :error="$errors->first('nim')"
                />
            </div>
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
            <span x-text="loading
                ? @js(__('auth.register.loading'))
                : (peran === 'penyelenggara' ? @js(__('auth.register.submit_organizer')) : @js(__('auth.register.submit')))">
                {{ __('auth.register.submit') }}
            </span>
        </x-button>
    </form>

    <p class="mt-4 text-center text-sm text-ink-600">
        {{ __('auth.register.have_account') }}
        <a href="{{ url('/login') }}" class="font-semibold text-cobalt-600 underline underline-offset-2 hover:text-cobalt-700">{{ __('auth.register.login_link') }}</a>
    </p>
@endsection