@props(['as' => 'div', 'padded' => true, 'highlight' => false])

@php
    $classes = 'rounded-card border-[1.5px] border-ink-200 bg-surface '
        .($highlight ? 'shadow-sticker-signal ' : '')
        .($padded ? 'p-4 sm:p-6' : '');
@endphp

<{{ $as }} {{ $attributes->merge(['class' => trim($classes)]) }}>
    {{ $slot }}
</{{ $as }}>
