@php
    /*
     * Poster hero (docs/04-DESIGN.md §6.1): tiga poster bertumpuk miring, masuk
     * bertahap sekali per kunjungan. Selama panitia belum mengunggah poster,
     * dipakai komposisi geometris dari inisial organisasi.
     */
    $posterTones = [
        ['bg' => 'bg-cobalt-500', 'text' => 'text-white'],
        ['bg' => 'bg-ink-900', 'text' => 'text-white'],
        ['bg' => 'bg-surface', 'text' => 'text-ink-900'],
    ];
    // Geometri persis referensi: 230 px per kartu, geser 150 px, rotasi -6/0/+6.
    $posterSlots = [
        ['rotate' => -6, 'left' => '0px', 'top' => '50px', 'z' => 'z-10'],
        ['rotate' => 0, 'left' => '150px', 'top' => '0px', 'z' => 'z-20'],
        ['rotate' => 6, 'left' => '300px', 'top' => '70px', 'z' => 'z-10'],
    ];
@endphp

@if ($events->isNotEmpty())
    <div class="relative hidden h-[430px] lg:block" role="group" aria-label="Poster acara terdekat" data-reveal="120">
        {{-- Maskot: kucing + bubble chat buka-tutup (kalimat dari lang/id/home.php) --}}
        <span class="absolute -right-2 -top-3 z-30 block" data-reveal="300">
            <script>
                window.__mascotPhrases = {{ Illuminate\Support\Js::from(__('home.mascot_talk')) }};
            </script>
            <span x-data="talkBubble()" class="relative block">
                <span
                    x-show="speaking"
                    x-cloak
                    aria-hidden="true"
                    class="absolute -left-[130px] top-1 w-[126px] -rotate-3 rounded-[12px] border-[1.5px] border-ink-900 bg-surface px-2.5 py-2 text-center shadow-sticker"
                    x-transition:enter="pointer-events-none transition origin-bottom-left duration-200 ease-out"
                    x-transition:enter-start="scale-50 opacity-0"
                    x-transition:enter-end="scale-100 opacity-100"
                    x-transition:leave="pointer-events-none transition origin-bottom-left duration-150 ease-in"
                    x-transition:leave-start="opacity-100 scale-100"
                    x-transition:leave-end="opacity-0 scale-75"
                >
                    <span class="pointer-events-none absolute -right-[8px] top-5 h-3.5 w-3.5 rotate-45 border-[1.5px] border-l-0 border-b-0 border-ink-900 bg-surface" aria-hidden="true"></span>
                    <span class="block font-display text-[12px] font-extrabold leading-snug text-ink-900" x-text="phrases[i]"></span>
                </span>
                <span x-bind:class="speaking ? 'cat-speak' : ''">
                    <x-cat-mascot class="w-[118px]" />
                </span>
            </span>
        </span>

        @foreach ($events as $index => $event)
            @php
                $slot = $posterSlots[$index] ?? $posterSlots[0];
                $tone = $posterTones[$index % count($posterTones)];
                $art = $index % 3;
            @endphp

            <a
                href="{{ url('/e/'.$event->slug) }}"
                class="hero-poster {{ $slot['z'] }} absolute w-[230px] overflow-hidden rounded-[20px] border-[1.5px] border-ink-900 bg-surface shadow-[6px_6px_0_0_var(--color-ink-900)]"
                style="--tilt: {{ $slot['rotate'] }}deg; left: {{ $slot['left'] }}; top: {{ $slot['top'] }};"
                aria-label="Lihat acara {{ $event->title }}"
            >
                <span class="relative block aspect-[4/5] overflow-hidden {{ $tone['bg'] }}">
                    @if ($event->poster_path)
                        <img
                            src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($event->poster_path) }}"
                            alt="Poster {{ $event->title }}"
                            class="h-full w-full object-cover"
                            loading="lazy"
                        >
                    @else
                        {{-- Poster geometris (referensi): lingkaran signal, cincin, atau pita atas. --}}
                        @if ($art === 0)
                            <span class="absolute -right-8 -top-8 h-[130px] w-[130px] rounded-full bg-signal-500" aria-hidden="true"></span>
                            <span class="absolute left-3.5 top-4 h-[46px] w-[46px] rounded-[12px] border-[3px] border-white" aria-hidden="true"></span>
                        @elseif ($art === 1)
                            <span class="absolute -left-5 top-7 h-[200px] w-[200px] rounded-full border-[26px] border-signal-500" aria-hidden="true"></span>
                        @else
                            <span class="absolute inset-x-0 top-0 h-[46%] bg-signal-500" aria-hidden="true"></span>
                            <span class="absolute right-4 top-5 h-16 w-16 rounded-full bg-ink-900" aria-hidden="true"></span>
                        @endif
                    @endif

                    <span class="absolute inset-x-3 bottom-3 line-clamp-3 font-display text-[22px] font-extrabold leading-none tracking-[-0.02em] {{ $tone['text'] }}">
                        {{ $event->title }}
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
