@props(['tone' => 'neutral', 'icon' => null])

@php
    /*
     * Tones follow docs/04-DESIGN.md §2 (badge event). Signal never carries white
     * text: it always uses Ink on top.
     */
    $tones = [
        'mint' => 'border border-mint-500 bg-surface text-mint-700',
        'ink' => 'bg-ink-900 text-white',
        'cobalt' => 'bg-cobalt-500 text-white',
        'signal' => 'bg-signal-500 text-ink-900',
        'danger' => 'bg-danger-100 text-danger-600',
        'outline' => 'border border-ink-900 bg-surface text-ink-900',
        'neutral' => 'border border-ink-500 bg-surface text-ink-500',
    ];

    $classes = 'inline-flex items-center gap-1.5 rounded-badge px-2 py-0.5 text-sm font-medium '
        .($tones[$tone] ?? $tones['neutral']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if ($icon)
        <x-icon :name="$icon" :size="14" />
    @endif
    {{ $slot }}
</span>
