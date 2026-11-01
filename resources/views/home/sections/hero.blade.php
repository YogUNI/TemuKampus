@php
    /*
     * Poster hero fan cards (Arah visual & docs/04-DESIGN.md §6.1):
     * 3 kartu bertumpuk miring (rotasi -6deg, 0deg, 6deg) dengan bayangan tegas 6px 6px 0 var(--ink).
     * Masing-masing kartu memiliki komposisi geometris tebal dan judul acara.
     */
    $geometricStyles = [
        [
            'bg' => 'bg-cobalt-500',
            'textColor' => 'text-white',
            'shapes' => '<div class="absolute -right-7 -top-7 h-32 w-32 rounded-full bg-signal-500"></div><div class="absolute left-3.5 top-4.5 h-11 w-11 rounded-xl border-[3px] border-white"></div>',
        ],
        [
            'bg' => 'bg-ink-900',
            'textColor' => 'text-white',
            'shapes' => '<div class="absolute -left-5 top-7 h-48 w-48 rounded-full border-[26px] border-signal-500"></div>',
        ],
        [
            'bg' => 'bg-white',
            'textColor' => 'text-ink-900',
            'shapes' => '<div class="absolute inset-x-0 top-0 h-[46%] bg-signal-500"></div><div class="absolute right-4 top-5 h-16 w-16 rounded-full bg-ink-900"></div>',
        ],
    ];

    $fanSlots = [
        ['left' => '0px', 'top' => '50px', 'rotate' => '-rotate-6', 'z' => 'z-10'],
        ['left' => '150px', 'top' => '0px', 'rotate' => 'rotate-0', 'z' => 'z-20'],
        ['left' => '300px', 'top' => '70px', 'rotate' => 'rotate-6', 'z' => 'z-10'],
    ];
@endphp

@if ($events->isNotEmpty())
    <div class="fan relative hidden h-[430px] w-[540px] lg:block shrink-0" role="group" aria-label="Poster acara terdekat">
        @foreach ($events as $index => $event)
            @php
                $slot = $fanSlots[$index] ?? $fanSlots[0];
                $geo = $geometricStyles[$index % count($geometricStyles)];
            @endphp

            <a
                href="{{ url('/e/'.$event->slug) }}"
                class="hero-poster {{ $slot['z'] }} {{ $slot['rotate'] }} absolute w-[230px] overflow-hidden rounded-[20px] border-[1.5px] border-ink-900 bg-white shadow-[6px_6px_0_var(--color-ink-900)] transition-all duration-300 ease-snap hover:rotate-0 hover:scale-105 hover:z-30 block"
                style="left: {{ $slot['left'] }}; top: {{ $slot['top'] }};"
                aria-label="Lihat acara {{ $event->title }}"
            >
                <div class="relative aspect-[4/5] w-full overflow-hidden {{ $geo['bg'] }} {{ $geo['textColor'] }}">
                    @if ($event->poster_path)
                        <img
                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($event->poster_path) }}"
                            alt="Poster {{ $event->title }}"
                            class="h-full w-full object-cover"
                            loading="lazy"
                        >
                    @else
                        {!! $geo['shapes'] !!}
                        <span class="absolute inset-0 flex items-center justify-center font-display text-5xl font-bold tracking-tight opacity-90">
                            {{ $event->organization->initials() }}
                        </span>
                        <b class="absolute bottom-3 left-3 right-3 font-display text-[18px] font-extrabold leading-none tracking-[-0.02em] line-clamp-1">
                            {{ $event->title }}
                        </b>
                    @endif
                </div>

                <div class="p-3 bg-white">
                    <p class="line-clamp-1 font-sans text-xs font-semibold text-ink-900">{{ $event->title }}</p>
                    <p class="mt-0.5 text-[11px] text-ink-500">{{ $event->start_at?->translatedFormat('D, j M, H.i') }} WIB</p>
                </div>
            </a>
        @endforeach
    </div>
@else
    {{-- Empty state hero bila nol event (F-15 & docs/04-DESIGN.md §6.1) --}}
    <div class="relative hidden h-[430px] w-[540px] lg:flex lg:items-center lg:justify-center" aria-label="Belum ada acara">
        <div class="w-full max-w-sm rounded-[20px] border-[1.5px] border-dashed border-ink-300 bg-white p-8 text-center shadow-[4px_4px_0_var(--color-ink-200)]">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-cobalt-50 text-cobalt-600">
                <x-icon name="calendar" :size="28" />
            </div>
            <h3 class="mt-4 font-display text-lg font-bold text-ink-900">Belum ada acara</h3>
            <p class="mt-1.5 text-sm leading-relaxed text-ink-500">
                Punya acara kampus? Ajukan organisasimu agar bisa menerbitkan acara di TemuKampus.
            </p>
            <div class="mt-5">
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
