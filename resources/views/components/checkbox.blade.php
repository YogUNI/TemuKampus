@props([
    'name',
    'label' => null,
    'checked' => false,
    'value' => '1',
    'required' => false,
    'id' => null,
])

@php
    /*
     * Kotak centang bergaya referensi: 20 px, border Ink 1,5 px, radius 6 px,
     * berisi Cobalt + tanda centang saat dicentang. Input aslinya tetap ada
     * (sr-only) supaya keyboard dan pembaca layar bekerja normal.
     */
    $id = $id ?? $name;
@endphp

<label for="{{ $id }}" class="flex cursor-pointer items-start gap-2.5 text-sm leading-relaxed text-ink-700">
    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="checkbox"
        value="{{ $value }}"
        @checked($checked)
        @if ($required) required @endif
        {{ $attributes->merge(['class' => 'peer sr-only']) }}
    >

    <span class="check-box mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-[6px] border-[1.5px] border-ink-900 bg-surface transition-colors duration-150" aria-hidden="true">
        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round" class="text-white">
            <path d="M5 12l5 5 9-10" />
        </svg>
    </span>

    <span>{{ $label ?? $slot }}</span>
</label>
