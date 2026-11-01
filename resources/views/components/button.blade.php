@props([
    'variant' => 'primary',
    'size' => 'md',
    'weight' => null,
    'loading' => false,
    'loadingLabel' => 'Mengirim…',
    'href' => null,
    'type' => 'button',
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-control transition-[transform,box-shadow,background-color,color] duration-150 ease-snap disabled:pointer-events-none disabled:opacity-60';

    // Bobot huruf sebagai prop supaya tidak bergantung pada urutan utilitas.
    $weights = [
        'medium' => 'font-medium',
        'semibold' => 'font-semibold',
        'bold' => 'font-bold',
    ];

    $fontWeight = $weights[$weight ?? 'medium'] ?? $weights['medium'];

    $sizes = [
        // Target sentuh ≥ 44 px di mobile, boleh lebih rapat di desktop (DESIGN §5, §11).
        'sm' => 'min-h-11 px-3 text-sm sm:min-h-9',
        'md' => 'min-h-11 px-4 text-sm sm:text-base',
        'lg' => 'min-h-12 px-6 text-base',
    ];

    $variants = [
        'primary' => 'bg-cobalt-500 text-white shadow-sticker hover:bg-cobalt-600 active:translate-x-0.5 active:translate-y-0.5 active:shadow-sticker-press',
        'secondary' => 'border-[1.5px] border-ink-900 bg-surface text-ink-900 hover:bg-ink-100 active:translate-x-0.5 active:translate-y-0.5',
        'ghost' => 'text-cobalt-600 hover:bg-cobalt-50 active:bg-cobalt-100',
        'danger' => 'border-[1.5px] border-danger-500 bg-surface text-danger-600 hover:bg-danger-100 active:translate-x-0.5 active:translate-y-0.5',
    ];

    $classes = trim($base.' '.$fontWeight.' '.($sizes[$size] ?? $sizes['md']).' '.($variants[$variant] ?? $variants['primary']));
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button
        type="{{ $type }}"
        @disabled($loading)
        aria-busy="{{ $loading ? 'true' : 'false' }}"
        {{ $attributes->merge(['class' => $classes]) }}
    >
        @if ($loading)
            <span class="sr-only">{{ $slot }}</span>
            <span aria-hidden="true">{{ $loadingLabel }}</span>
        @else
            {{ $slot }}
        @endif
    </button>
@endif
