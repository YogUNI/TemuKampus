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
                            $plate = ['bg-cobalt-500', 'bg-ink-900', 'bg-signal-500'][$index % 3];
                        @endphp
                        <span class="sticker-tilt inline-flex items-center gap-2.5 whitespace-nowrap rounded-full border-[1.5px] border-ink-900 bg-surface py-1.5 pl-1.5 pr-4 shadow-sticker-press" style="--tilt: {{ [-1, 1, 0][$index % 3] }}deg">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full {{ $plate }} font-display text-[11px] font-extrabold text-white">{{ $initials }}</span>
                            <span class="text-[13px] font-bold text-ink-800">{{ $name }}</span>
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-signal-500"></span>
                        </span>
                    @endforeach
                @endforeach
            </div>
        </div>

        <p class="sr-only">{{ count($organizations) }} organisasi kampus sudah menerbitkan acara di TemuKampus.</p>
    </section>
@endif
