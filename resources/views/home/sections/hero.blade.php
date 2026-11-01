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
                    @if ($event->poster_path)
                        <img
                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($event->poster_path) }}"
                            alt="Poster {{ $event->title }}"
                            class="h-full w-full object-cover"
                            loading="lazy"
                        >
                    @else
                        <span class="pointer-events-none absolute -right-6 -top-6 {{ $tone['mark'] }}" aria-hidden="true">
                            <x-icon name="ticket" stroke="1" :size="92" class="rotate-12" />
                        </span>
                        <span class="font-display text-4xl font-bold tracking-tight {{ $tone['text'] }}">
                            {{ $event->organization->initials() }}
                        </span>
                    @endif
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
@else
    {{-- Empty state hero bila nol event (F-15 & docs/04-DESIGN.md §6.1) --}}
    <div class="relative hidden h-[20rem] lg:flex lg:items-center lg:justify-center" aria-label="Belum ada acara">
        <div class="w-full max-w-xs rounded-card border-[1.5px] border-dashed border-ink-300 bg-surface/70 p-6 text-center shadow-sm">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-control bg-cobalt-50 text-cobalt-600">
                <x-icon name="calendar" :size="24" />
            </div>
            <h3 class="mt-3 font-display text-base font-semibold text-ink-900">Belum ada acara</h3>
            <p class="mt-1 text-xs leading-relaxed text-ink-500">
                Punya acara kampus? Ajukan organisasimu agar bisa menerbitkan acara di TemuKampus.
            </p>
            <div class="mt-4">
                @auth
                    <x-button href="{{ url('/ajukan-penyelenggara') }}" variant="secondary" size="sm">
                        Ajukan jadi penyelenggara
                    </x-button>
                @else
                    <x-button href="{{ url('/register') }}" variant="secondary" size="sm">
                        Daftar sebagai penyelenggara
                    </x-button>
                @endauth
            </div>
        </div>
    </div>
@endif
