@props(['tabs' => [], 'default' => null, 'label' => 'Tab'])

@php
    /*
     * Tabs (docs/04-DESIGN.md §7): role="tablist", roving tabindex, dan navigasi
     * panah kiri/kanan + Home/End lewat Alpine `tabs` di resources/js/app.js.
     * Panel ditulis dengan <x-tabs.panel id="...">.
     */
    $initial = $default ?? ($tabs[0]['id'] ?? '');
@endphp

<div x-data="tabs('{{ $initial }}')" {{ $attributes }}>
    <div
        role="tablist"
        aria-label="{{ $label }}"
        class="flex gap-1 overflow-x-auto rounded-control border-[1.5px] border-ink-200 bg-surface p-1"
        x-on:keydown="onKeydown($event)"
    >
        @foreach ($tabs as $tab)
            <button
                type="button"
                role="tab"
                id="tab-{{ $tab['id'] }}"
                data-tab="{{ $tab['id'] }}"
                aria-controls="panel-{{ $tab['id'] }}"
                x-on:click="select('{{ $tab['id'] }}')"
                x-bind:aria-selected="active === '{{ $tab['id'] }}' ? 'true' : 'false'"
                x-bind:tabindex="active === '{{ $tab['id'] }}' ? 0 : -1"
                x-bind:class="active === '{{ $tab['id'] }}' ? 'bg-ink-900 text-white' : 'text-ink-600 hover:bg-ink-100'"
                class="inline-flex min-h-11 items-center gap-2 whitespace-nowrap rounded-[10px] px-3.5 text-sm font-medium transition-colors duration-150"
            >
                {{ $tab['label'] }}

                @if (isset($tab['count']))
                    <span
                        class="rounded-chip px-1.5 text-xs font-semibold tabular"
                        x-bind:class="active === '{{ $tab['id'] }}' ? 'bg-white/20 text-white' : 'bg-ink-100 text-ink-600'"
                    >{{ $tab['count'] }}</span>
                @endif
            </button>
        @endforeach
    </div>

    <div class="mt-4">
        {{ $slot }}
    </div>
</div>
