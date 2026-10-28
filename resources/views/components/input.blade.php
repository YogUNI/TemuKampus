@props([
    'label' => null,
    'name',
    'error' => null,
    'hint' => null,
    'required' => false,
    'type' => 'text',
])

@php
    $id = $attributes->get('id') ?? $name;

    $describedBy = collect([
        $hint ? $id.'-hint' : null,
        $error ? $id.'-error' : null,
    ])->filter()->implode(' ');

    $classes = 'block w-full min-h-11 rounded-control border-[1.5px] bg-surface px-3.5 py-2.5 text-base text-ink-900 placeholder:text-ink-400 transition-colors duration-150 disabled:cursor-not-allowed disabled:bg-ink-100 disabled:text-ink-500 '
        .($error ? 'border-danger-500' : 'border-ink-200 hover:border-ink-300');
@endphp

<div class="space-y-1.5">
    @if ($label)
        <x-label :for="$id" :required="$required">{{ $label }}</x-label>
    @endif

    <input
        id="{{ $id }}"
        name="{{ $name }}"
        type="{{ $type }}"
        @if ($required) required @endif
        @if ($error) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge(['class' => $classes]) }}
    />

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
