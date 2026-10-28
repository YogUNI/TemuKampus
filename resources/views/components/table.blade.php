@props(['columns' => [], 'caption' => null])

@php
    /*
     * Tabel panitia (docs/04-DESIGN.md §5, §7): header lengket di desktop dan
     * berubah menjadi daftar kartu di bawah 768 px. Tiap sel wajib punya
     * `label` (lihat x-td) supaya labelnya muncul di tampilan kartu.
     */
@endphp

<div {{ $attributes->merge(['class' => 'overflow-x-auto rounded-card border-[1.5px] border-ink-200 bg-surface']) }}>
    <table class="table-cards">
        @if ($caption)
            <caption class="sr-only">{{ $caption }}</caption>
        @endif

        <thead>
            <tr>
                @foreach ($columns as $column)
                    @php
                        $label = is_array($column) ? $column['label'] : $column;
                        $align = is_array($column) ? ($column['align'] ?? 'left') : 'left';
                    @endphp
                    <th scope="col" @class(['text-right' => $align === 'right'])>{{ $label }}</th>
                @endforeach
            </tr>
        </thead>

        <tbody>
            {{ $slot }}
        </tbody>
    </table>
</div>
