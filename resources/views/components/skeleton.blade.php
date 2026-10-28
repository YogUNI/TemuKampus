@props(['lines' => 3])

{{-- Kerangka memuat (docs/04-DESIGN.md §7): bentuk tenang, tanpa animasi mencolok. --}}
<div {{ $attributes->merge(['class' => 'space-y-2']) }} aria-hidden="true">
    @for ($i = 1; $i <= $lines; $i++)
        <div @class(['skeleton h-3.5', 'w-2/3' => $i === $lines, 'w-full' => $i !== $lines])></div>
    @endfor
</div>
