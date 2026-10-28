@props(['steps', 'current' => 0])

@php
    /*
     * Stepper (docs/04-DESIGN.md §7): penomoran hanya dipakai karena urutannya
     * nyata. Langkah selesai = centang, langkah aktif = Cobalt + aria-current.
     */
    $last = count($steps) - 1;
@endphp

<ol {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-x-1.5 gap-y-2']) }} aria-label="Tahapan">
    @foreach ($steps as $index => $label)
        @php
            $isDone = $index < $current;
            $isCurrent = $index === $current;
        @endphp

        <li class="flex items-center gap-2" @if ($isCurrent) aria-current="step" @endif>
            <span @class([
                'flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-[1.5px] text-xs font-semibold tabular',
                'border-mint-700 bg-mint-100 text-mint-700' => $isDone,
                'border-cobalt-500 bg-cobalt-500 text-white' => $isCurrent,
                'border-ink-200 bg-surface text-ink-400' => ! $isDone && ! $isCurrent,
            ])>
                @if ($isDone)
                    <x-icon name="check" :size="14" />
                @else
                    {{ $index + 1 }}
                @endif
            </span>

            <span @class([
                'text-sm',
                'font-semibold text-ink-900' => $isCurrent,
                'text-ink-600' => ! $isCurrent,
            ])>{{ $label }}</span>
        </li>

        @if ($index < $last)
            <li aria-hidden="true" class="h-px w-5 bg-ink-200 sm:w-8"></li>
        @endif
    @endforeach
</ol>
