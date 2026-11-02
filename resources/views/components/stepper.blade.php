@props(['steps', 'current' => 0])

@php
    /*
     * Stepper (docs/04-DESIGN.md §7): penomoran hanya dipakai karena urutannya
     * nyata. Langkah yang sudah dilewati = Cobalt bercentang, langkah aktif
     * diberi cincin Cobalt muda, langkah berikutnya = lingkaran kosong.
     * Garis penghubung menyala sampai langkah aktif.
     */
    $last = count($steps) - 1;
@endphp

<ol {{ $attributes->merge(['class' => 'flex w-full items-start']) }} aria-label="Tahapan">
    @foreach ($steps as $index => $label)
        @php
            $isDone = $index < $current;
            $isCurrent = $index === $current;
            $isReached = $index <= $current;
            $nextReached = ($index + 1) <= $current;
        @endphp

        <li class="relative flex flex-1 flex-col items-center text-center" @if ($isCurrent) aria-current="step" @endif>
            {{-- Garis penghubung ke langkah sebelumnya --}}
            @if ($index > 0)
                <span
                    aria-hidden="true"
                    @class([
                        'absolute left-0 top-[15px] h-[2px] w-1/2 -translate-y-1/2',
                        'bg-cobalt-500' => $isReached,
                        'bg-ink-200' => ! $isReached,
                    ])
                ></span>
            @endif

            {{-- Garis penghubung ke langkah berikutnya --}}
            @if ($index < $last)
                <span
                    aria-hidden="true"
                    @class([
                        'absolute right-0 top-[15px] h-[2px] w-1/2 -translate-y-1/2',
                        'bg-cobalt-500' => $nextReached,
                        'bg-ink-200' => ! $nextReached,
                    ])
                ></span>
            @endif

            <span
                @class([
                    'relative z-10 flex h-[30px] w-[30px] shrink-0 items-center justify-center rounded-full text-[11px] font-bold tabular',
                    'bg-cobalt-500 text-white ring-4 ring-cobalt-100' => $isCurrent,
                    'bg-cobalt-500 text-white' => $isDone,
                    'border-2 border-ink-300 bg-paper text-ink-400' => ! $isReached,
                ])
            >
                @if ($isReached)
                    <x-icon name="check" :size="14" />
                @else
                    {{ $index + 1 }}
                @endif
            </span>

            <span
                @class([
                    'mt-2 text-[13px] leading-tight',
                    'font-bold text-ink-900' => $isCurrent,
                    'font-semibold text-ink-700' => $isDone,
                    'text-ink-400' => ! $isReached,
                ])
            >{{ $label }}</span>
        </li>
    @endforeach
</ol>
