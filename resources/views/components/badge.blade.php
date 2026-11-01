@props(['tone' => 'neutral', 'icon' => null])

@php
    /*
     * Badge semantik (docs/04-DESIGN.md §2, referensi Beranda desktop):
     * tinggi 24 px, radius 8 px, teks 12 px tebal. Signal tidak pernah berisi
     * teks putih — selalu Ink di atasnya.
     */
    $tones = [
        'mint' => 'border-[1.5px] border-mint-700 bg-surface text-mint-700',
        'ink' => 'bg-ink-900 text-white',
        'cobalt' => 'bg-cobalt-500 text-white',
        'signal' => 'bg-signal-500 text-ink-900',
        'danger' => 'bg-danger-100 text-danger-600',
        'outline' => 'border-[1.5px] border-ink-900 bg-surface text-ink-900',
        'neutral' => 'border-[1.5px] border-ink-500 bg-surface text-ink-600',
    ];

    $classes = 'inline-flex h-6 items-center gap-1 rounded-[8px] px-2 text-xs font-bold '
        .($tones[$tone] ?? $tones['neutral']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if ($icon)
        <x-icon :name="$icon" :size="14" />
    @endif
    {{ $slot }}
</span>
