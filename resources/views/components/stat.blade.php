@props(['label', 'value', 'hint' => null, 'icon' => null, 'tone' => 'default'])

@php
    /*
     * Kartu statistik panel (docs/04-DESIGN.md §6.7): angka besar memakai font
     * display + tabular agar tidak "melompat" saat nilainya berubah.
     */
    $tones = [
        'default' => 'border-ink-200 bg-surface',
        'highlight' => 'border-ink-900 bg-surface shadow-sticker',
        'muted' => 'border-ink-200 bg-paper',
    ];
@endphp

<div {{ $attributes->merge(['class' => 'rounded-card border-[1.5px] p-4 '.($tones[$tone] ?? $tones['default'])]) }}>
    <div class="flex items-center gap-2 text-sm text-ink-500">
        @if ($icon)
            <x-icon :name="$icon" :size="16" />
        @endif
        <span>{{ $label }}</span>
    </div>

    <p class="mt-1.5 font-display text-3xl font-semibold leading-none tracking-tight tabular">
        {{ $value }}
    </p>

    @if ($hint)
        <p class="mt-2 text-xs text-ink-500">{{ $hint }}</p>
    @endif
</div>
