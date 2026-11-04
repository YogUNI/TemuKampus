{{--
    Marquee organisasi: memperlihatkan skala kampus tanpa section baru.
    Daftar digandakan dua kali agar gulirannya menyambung mulus; salinan kedua
    disembunyikan dari pembaca layar.
--}}
@if (count($organizations) > 0)
    <section class="border-y-[1.5px] border-ink-200 bg-surface py-3.5" aria-labelledby="judul-organisasi-marquee">
        <h2 id="judul-organisasi-marquee" class="sr-only">Organisasi yang aktif di TemuKampus</h2>

        <div class="marquee" aria-hidden="true">
            <div class="marquee__track">
                @foreach ([0, 1] as $pass)
                    @foreach ($organizations as $index => $name)
                        @php
                            $words = collect(preg_split('/\s+/u', trim($name)))->filter();
                            $initials = strtoupper($words->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode(''));
                            $ticket = [
                                ['bg' => 'bg-surface',        'text' => 'text-ink-900',      'plate' => 'bg-cobalt-500',       'accent' => 'text-cobalt-600'],
                                ['bg' => 'bg-cobalt-500',     'text' => 'text-white',        'plate' => 'bg-white/25',         'accent' => 'text-white'],
                                ['bg' => 'bg-ink-900',        'text' => 'text-white',        'plate' => 'bg-signal-500',       'accent' => 'text-signal-400'],
                                ['bg' => 'bg-signal-100',     'text' => 'text-signal-700',   'plate' => 'bg-cobalt-500',       'accent' => 'text-cobalt-700'],
                            ][$index % 4];
                            $tilt = [-2, 1, -1, 2][$index % 4];
                        @endphp
                        <span class="sticker-tilt relative inline-flex items-stretch overflow-hidden rounded-[12px] border-[1.5px] border-ink-900 shadow-sticker-press" style="--tilt: {{ $tilt }}deg">
                            {{-- Lubang takik di kedua ujung --}}
                            <span class="pointer-events-none absolute -left-1 top-1/2 z-10 h-2.5 w-2.5 -translate-y-1/2 rounded-full border-[1.5px] border-ink-300 bg-surface" aria-hidden="true"></span>
                            <span class="pointer-events-none absolute -right-1 top-1/2 z-10 h-2.5 w-2.5 -translate-y-1/2 rounded-full border-[1.5px] border-ink-300 bg-surface" aria-hidden="true"></span>

                            {{-- Kepala tiket: inisial + nama --}}
                            <span class="flex items-center gap-2 py-1.5 pl-3 pr-2.5 {{ $ticket['bg'] }}">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full {{ $ticket['plate'] }} font-display text-[10px] font-extrabold text-white">{{ $initials }}</span>
                                <span class="whitespace-nowrap text-[13px] font-extrabold {{ $ticket['text'] }}">{{ $name }}</span>
                            </span>

                            {{-- Sobekan tiket: perforasi + bintang --}}
                            <span class="relative flex w-7 items-center justify-center border-l-[1.5px] border-dashed border-ink-900 {{ $ticket['bg'] }}">
                                <span class="{{ $ticket['accent'] }}"><x-icon name="star" :size="11" /></span>
                            </span>
                        </span>
                    @endforeach
                @endforeach
            </div>
        </div>

        <p class="sr-only">{{ count($organizations) }} organisasi kampus sudah menerbitkan acara di TemuKampus.</p>
    </section>
@endif
