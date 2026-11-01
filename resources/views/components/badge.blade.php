@props(['tone' => 'neutral', 'icon' => null])

@php
    /*
     * Tones follow docs/04-DESIGN.md §2 (badge event). Signal never carries white
     * text: it always uses Ink on top.
     */
    $tones = [
        'mint' => 'border-[1.5px] border-mint-700 bg-white text-mint-700',
        'ink' => 'bg-ink-900 text-white',
        'cobalt' => 'bg-cobalt-500 text-white',
        'signal' => 'bg-signal-500 text-ink-900 font-bold',
        'danger' => 'border-[1.5px] border-danger-600 bg-danger-100 text-danger-700',
        'outline' => 'border-[1.5px] border-ink-900 bg-white text-ink-900',
        'neutral' => 'border-[1.5px] border-ink-400 bg-white text-ink-600',
    ];

    $classes = 'inline-flex h-6 items-center gap-1.5 rounded-badge px-2 text-xs font-bold leading-none tracking-tight '
        .($tones[$tone] ?? $tones['neutral']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if ($icon)
        <x-icon :name="$icon" :size="14" />
    @endif
    {{ $slot }}
</span>
