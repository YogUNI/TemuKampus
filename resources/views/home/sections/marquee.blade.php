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
                    @foreach ($organizations as $name)
                        <span class="flex items-center gap-2.5 whitespace-nowrap text-sm font-semibold text-ink-600">
                            <span class="h-1.5 w-1.5 shrink-0 rounded-full bg-signal-500"></span>
                            {{ $name }}
                        </span>
                    @endforeach
                @endforeach
            </div>
        </div>

        <p class="sr-only">{{ count($organizations) }} organisasi kampus sudah menerbitkan acara di TemuKampus.</p>
    </section>
@endif
