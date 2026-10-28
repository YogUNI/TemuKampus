@props(['type' => 'info', 'duration' => 5000])

@php
    $tones = [
        'success' => 'border-mint-500 bg-mint-100 text-mint-700',
        'error' => 'border-danger-500 bg-danger-100 text-danger-600',
        'info' => 'border-ink-200 bg-surface text-ink-900',
    ];

    $icons = [
        'success' => 'check',
        'error' => 'triangle-alert',
        'info' => 'info',
    ];

    $classes = 'pointer-events-auto flex items-start gap-3 rounded-control border-[1.5px] px-4 py-3 shadow-float '
        .($tones[$type] ?? $tones['info']);
@endphp

<div
    x-data="toast({{ (int) $duration }})"
    x-show="open"
    x-cloak
    x-transition:enter="transition ease-snap duration-200"
    x-transition:enter-start="translate-y-3 opacity-0"
    x-transition:enter-end="translate-y-0 opacity-100"
    role="status"
    aria-live="polite"
    {{ $attributes->merge(['class' => $classes]) }}
>
    <x-icon :name="$icons[$type] ?? 'info'" class="mt-0.5" />

    <p class="flex-1 text-sm">{{ $slot }}</p>

    <button
        type="button"
        x-on:click="dismiss()"
        class="-m-2 inline-flex h-11 w-11 items-center justify-center rounded-control text-current hover:bg-ink-100/60"
    >
        <span class="sr-only">Tutup</span>
        <x-icon name="x" :size="16" />
    </button>
</div>
