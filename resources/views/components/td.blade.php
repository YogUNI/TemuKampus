@props(['label' => '', 'align' => 'left'])

{{--
    Sel tabel: `label` dipakai sebagai judul baris saat tabel berubah menjadi
    kartu di mobile (lihat .table-cards di resources/css/app.css).
--}}
<td data-label="{{ $label }}" @class(['text-right tabular' => $align === 'right'])>
    {{ $slot }}
</td>
