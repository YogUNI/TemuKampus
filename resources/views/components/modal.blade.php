@props(['name', 'title' => null, 'description' => null])

@php
    $titleId = $name.'-title';
    $descriptionId = $name.'-description';
@endphp

{{--
    Trigger must live inside this Alpine scope: a bare x-on:click outside any x-data
    is never initialised by Alpine. Pass it through the "trigger" slot.
--}}
<div
    x-data="modal"
    x-on:open-modal.window="if ($event.detail === '{{ $name }}') { show() }"
    x-on:close-modal.window="if ($event.detail === '{{ $name }}') { close() }"
    x-on:keydown.escape.window="open && close()"
>
    @isset($trigger)
        <div class="contents" x-on:click="show()">{{ $trigger }}</div>
    @endisset

    <div
        x-show="open"
        x-cloak
        x-transition.opacity.duration.200ms
        x-on:click.self="close()"
        class="fixed inset-0 z-50 flex items-end justify-center bg-ink-900/50 p-0 sm:items-center sm:p-6"
    >
        <div
            x-ref="panel"
            x-show="open"
            x-transition:enter="transition ease-snap duration-200"
            x-transition:enter-start="translate-y-4 opacity-0 sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="translate-y-0 opacity-100 sm:scale-100"
            x-on:keydown.tab="trapTab($event)"
            tabindex="-1"
            role="dialog"
            aria-modal="true"
            @if ($title) aria-labelledby="{{ $titleId }}" @endif
            @if ($description) aria-describedby="{{ $descriptionId }}" @endif
            {{ $attributes->merge(['class' => 'w-full max-w-lg rounded-t-sheet border-[1.5px] border-ink-200 bg-surface p-5 shadow-float sm:rounded-card sm:p-6']) }}
        >
            <div class="flex items-start justify-between gap-4">
                <div>
                    @if ($title)
                        <h2 id="{{ $titleId }}" class="font-display text-xl font-semibold text-ink-900">{{ $title }}</h2>
                    @endif

                    @if ($description)
                        <p id="{{ $descriptionId }}" class="mt-1 text-sm text-ink-500">{{ $description }}</p>
                    @endif
                </div>

                <button
                    type="button"
                    x-on:click="close()"
                    class="-m-2 inline-flex h-11 w-11 items-center justify-center rounded-control text-ink-500 hover:bg-ink-100"
                >
                    <span class="sr-only">Tutup</span>
                    <x-icon name="x" />
                </button>
            </div>

            <div class="mt-4">
                {{ $slot }}
            </div>

            @isset($footer)
                <div class="mt-6 flex flex-wrap justify-end gap-2">
                    {{ $footer }}
                </div>
            @endisset
        </div>
    </div>
</div>
