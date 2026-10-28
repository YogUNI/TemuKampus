@props([
    'label' => null,
    'name',
    'error' => null,
    'hint' => null,
    'required' => false,
])

@php
    $id = $attributes->get('id') ?? $name;

    $describedBy = collect([
        $hint ? $id.'-hint' : null,
        $error ? $id.'-error' : null,
    ])->filter()->implode(' ');

    $classes = 'block w-full min-h-11 appearance-none rounded-control border-[1.5px] bg-surface py-2.5 pl-3.5 pr-10 text-base text-ink-900 transition-colors duration-150 disabled:cursor-not-allowed disabled:bg-ink-100 disabled:text-ink-500 '
        .($error ? 'border-danger-500' : 'border-ink-200 hover:border-ink-300');
@endphp

<div class="space-y-1.5">
    @if ($label)
        <x-label :for="$id" :required="$required">{{ $label }}</x-label>
    @endif

    <div class="relative">
        <select
            id="{{ $id }}"
            name="{{ $name }}"
            @if ($required) required @endif
            @if ($error) aria-invalid="true" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->merge(['class' => $classes]) }}
        >
            {{ $slot }}
        </select>

        <x-icon
            name="chevron-down"
            class="pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-ink-500"
        />
    </div>

    @if ($hint)
        <p id="{{ $id }}-hint" class="text-sm text-ink-500">{{ $hint }}</p>
    @endif

    @if ($error)
        <p id="{{ $id }}-error" class="flex items-center gap-1.5 text-sm text-danger-600">
            <x-icon name="triangle-alert" :size="16" />
            {{ $error }}
        </p>
    @endif
</div>
