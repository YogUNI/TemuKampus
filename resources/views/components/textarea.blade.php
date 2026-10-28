@props(['label', 'name', 'error' => null, 'hint' => null, 'required' => false, 'rows' => 4])

@php
    /*
     * Textarea mengikuti aturan yang sama dengan x-input: label selalu terlihat,
     * galat di bawah field, dihubungkan lewat aria-describedby (DESIGN §7, §11).
     */
    $id = $attributes->get('id') ?? $name;
    $describedBy = trim(($hint ? $id.'-hint ' : '').($error ? $id.'-error' : ''));

    $classes = 'w-full min-h-11 rounded-control border-[1.5px] bg-surface px-3.5 py-2.5 text-base text-ink-900 '
        .'placeholder:text-ink-400 transition-colors duration-150 focus:outline-none disabled:cursor-not-allowed disabled:bg-ink-100 '
        .($error
            ? 'border-danger-500 focus:border-danger-600'
            : 'border-ink-200 hover:border-ink-300 focus:border-cobalt-500');
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'flex flex-col gap-1.5']) }}>
    <x-label :for="$id" :required="$required">{{ $label }}</x-label>

    <textarea
        id="{{ $id }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        @if ($required) required aria-required="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        @if ($error) aria-invalid="true" @endif
        {{ $attributes->except(['id', 'class'])->merge(['class' => $classes]) }}
    >{{ $slot ?? '' }}</textarea>

    @if ($hint)
        <p id="{{ $id }}-hint" class="text-xs text-ink-500">{{ $hint }}</p>
    @endif

    @if ($error)
        <p id="{{ $id }}-error" class="flex items-center gap-1.5 text-xs font-medium text-danger-700">
            <x-icon name="triangle-alert" :size="14" />
            {{ $error }}
        </p>
    @endif
</div>
