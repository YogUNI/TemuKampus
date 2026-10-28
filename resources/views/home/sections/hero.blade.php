@php
    /*
     * Poster hero (docs/04-DESIGN.md §6.1): tiga poster bertumpuk miring, masuk
     * bertahap sekali per kunjungan. Selama panitia belum mengunggah poster,
     * dipakai komposisi geometris dari inisial organisasi.
     */
    $posterTones = [
        ['bg' => 'bg-cobalt-500', 'text' => 'text-white', 'mark' => 'text-white/15'],
        ['bg' => 'bg-ink-900', 'text' => 'text-white', 'mark' => 'text-white/15'],
        ['bg' => 'bg-mint-100', 'text' => 'text-mint-700', 'mark' => 'text-mint-500/30'],
    ];
    $posterSlots = [
        ['tilt' => -6, 'left' => '0rem', 'top' => '2.75rem', 'z' => 'z-10'],
        ['tilt' => 2, 'left' => '5.5rem', 'top' => '0rem', 'z' => 'z-20'],
        ['tilt' => 8, 'left' => '11rem', 'top' => '3.25rem', 'z' => 'z-10'],
    ];
@endphp

@if ($events->isNotEmpty())
    <div class="relative hidden h-[20rem] lg:block" role="group" aria-label="Poster acara terdekat">
        @foreach ($events as $index => $event)
            @php
                $slot = $posterSlots[$index] ?? $posterSlots[0];
                $tone = $posterTones[$index % count($posterTones)];
            @endphp

            <a
                href="{{ url('/e/'.$event->slug) }}"
                class="hero-poster {{ $slot['z'] }} absolute w-44 overflow-hidden rounded-card border-[1.5px] border-ink-900 bg-surface"
                style="--tilt: {{ $slot['tilt'] }}deg; left: {{ $slot['left'] }}; top: {{ $slot['top'] }};"
                aria-label="Lihat acara {{ $event->title }}"
            >
                <span class="relative flex aspect-[4/5] items-center justify-center overflow-hidden {{ $tone['bg'] }}">
                    <span class="pointer-events-none absolute -right-6 -top-6 {{ $tone['mark'] }}" aria-hidden="true">
                        <x-icon name="ticket" stroke="1" :size="92" class="rotate-12" />
                    </span>
                    <span class="font-display text-4xl font-bold tracking-tight {{ $tone['text'] }}">
                        {{ $event->organization->initials() }}
                    </span>
                </span>

                <span class="block px-2.5 py-2">
                    <span class="line-clamp-2 text-xs font-medium leading-snug text-ink-900">{{ $event->title }}</span>
                    <span class="mt-1 block text-[11px] text-ink-500">
                        {{ $event->start_at?->translatedFormat('j M') }}
                    </span>
                </span>
            </a>
        @endforeach
    </div>
@endif
