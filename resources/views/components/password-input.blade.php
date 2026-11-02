@props([
    'name',
    'label' => null,
    'error' => null,
    'hint' => null,
    'required' => false,
    'autocomplete' => 'new-password',
    'checklist' => false,
    'value' => '',
    'variant' => 'default',
])

@php
    /*
     * Kolom password dengan tombol tampil/sembunyi (F-01, F-02) dan daftar
     * syarat yang berubah saat diketik. State Alpine ada di app.js (`passwordField`)
     * supaya aturan panjang/huruf/angka tidak ditulis dua kali.
     */
    $id = $attributes->get('id') ?? $name;

    $describedBy = collect([
        $hint ? $id.'-hint' : null,
        $checklist ? $id.'-rules' : null,
        $error ? $id.'-error' : null,
    ])->filter()->implode(' ');

    $isAuth = $variant === 'auth';

    $shape = $isAuth
        ? 'h-[var(--field-h,52px)] rounded-[12px] pl-4 pr-[6.5rem] font-medium'
        : 'min-h-11 rounded-control py-2.5 pl-3.5 pr-12';

    $border = $error
        ? 'border-danger-500'
        : ($isAuth ? 'border-ink-900 hover:border-cobalt-500' : 'border-ink-200 hover:border-ink-300');

    $classes = 'block w-full border-[1.5px] bg-surface text-base text-ink-900 placeholder:text-ink-400 transition-colors duration-150 '.$shape.' '.$border;

    // Nama kolom ikut dibacakan supaya dua tombol mata di satu halaman tidak tertukar.
    $showLabel = $label ? __('auth.password_show').': '.$label : __('auth.password_show');
    $hideLabel = $label ? __('auth.password_hide').': '.$label : __('auth.password_hide');
@endphp

<div class="space-y-1.5" x-data="passwordField(@js((string) $value))">
    @if ($label)
        <x-label :for="$id" :required="$required">{{ $label }}</x-label>
    @endif

    <div class="relative">
        <input
            id="{{ $id }}"
            name="{{ $name }}"
            type="password"
            x-bind:type="show ? 'text' : 'password'"
            x-model="value"
            autocomplete="{{ $autocomplete }}"
            @if ($required) required @endif
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->merge(['class' => $classes]) }}
        />

        @if ($isAuth)
            <button
                type="button"
                x-on:click="show = ! show"
                x-bind:aria-pressed="show.toString()"
                class="absolute inset-y-0 right-2.5 flex items-center rounded-[8px] px-2 text-sm font-semibold text-cobalt-600 transition-colors duration-150 hover:text-cobalt-700"
            >
                <span class="sr-only" x-text="show ? @js($hideLabel) : @js($showLabel)">{{ $showLabel }}</span>
                <span aria-hidden="true" x-text="show ? @js(__('auth.password_hide_short')) : @js(__('auth.password_show_short'))">{{ __('auth.password_show_short') }}</span>
            </button>
        @else
            <button
                type="button"
                x-on:click="show = !show"
                x-bind:aria-pressed="show.toString()"
                class="absolute inset-y-0 right-0 flex w-11 items-center justify-center rounded-r-control text-ink-500 transition-colors duration-150 hover:text-ink-900"
            >
                <span class="sr-only" x-text="show ? @js($hideLabel) : @js($showLabel)">{{ $showLabel }}</span>
                <span x-show="!show" aria-hidden="true"><x-icon name="eye" :size="18" /></span>
                <span x-show="show" x-cloak aria-hidden="true"><x-icon name="eye-off" :size="18" /></span>
            </button>
        @endif
    </div>

    @if ($hint)
        <p id="{{ $id }}-hint" class="text-sm text-ink-500">{{ $hint }}</p>
    @endif

    @if ($checklist)
        <ul id="{{ $id }}-rules" class="flex flex-wrap gap-x-4 gap-y-1.5 pt-1 text-sm">
            <li class="flex items-center gap-1.5" :class="hasLength ? 'text-mint-700' : 'text-ink-500'">
                <span x-show="hasLength" aria-hidden="true"><x-icon name="check" :size="14" /></span>
                <span x-show="!hasLength" x-cloak aria-hidden="true" class="h-3.5 w-3.5 rounded-full border border-ink-300"></span>
                {{ __('auth.register.rule_length') }}
            </li>
            <li class="flex items-center gap-1.5" :class="hasLetter ? 'text-mint-700' : 'text-ink-500'">
                <span x-show="hasLetter" aria-hidden="true"><x-icon name="check" :size="14" /></span>
                <span x-show="!hasLetter" x-cloak aria-hidden="true" class="h-3.5 w-3.5 rounded-full border border-ink-300"></span>
                {{ __('auth.register.rule_letter') }}
            </li>
            <li class="flex items-center gap-1.5" :class="hasNumber ? 'text-mint-700' : 'text-ink-500'">
                <span x-show="hasNumber" aria-hidden="true"><x-icon name="check" :size="14" /></span>
                <span x-show="!hasNumber" x-cloak aria-hidden="true" class="h-3.5 w-3.5 rounded-full border border-ink-300"></span>
                {{ __('auth.register.rule_number') }}
            </li>
        </ul>
    @endif

    @if ($error)
        <p id="{{ $id }}-error" class="flex items-center gap-1.5 text-sm text-danger-600">
            <x-icon name="triangle-alert" :size="16" />
            {{ $error }}
        </p>
    @endif
</div>
