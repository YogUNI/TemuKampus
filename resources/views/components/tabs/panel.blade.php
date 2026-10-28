@props(['id', 'labelledby' => null])

{{--
    Panel tab. Berada di dalam scope Alpine x-tabs, jadi cukup membaca `active`.
--}}
<div
    id="panel-{{ $id }}"
    role="tabpanel"
    aria-labelledby="{{ $labelledby ?? 'tab-'.$id }}"
    x-show="active === '{{ $id }}'"
    x-cloak
    tabindex="0"
    class="focus-visible:outline-none"
>
    {{ $slot }}
</div>
