{{-- "Baru ditambahkan": tiga acara yang paling baru dipublikasikan (F-15). --}}
<section class="mx-auto w-full max-w-[1200px] px-4 py-8 sm:px-6 lg:px-8" aria-labelledby="judul-terbaru">
    <div class="flex items-end justify-between gap-4" data-reveal="0">
        <div>
            <h2 id="judul-terbaru" class="font-display text-2xl font-extrabold tracking-[-0.02em] sm:text-[30px]">
                Baru ditambahkan
            </h2>
            <p class="mt-1 text-sm text-ink-500 sm:text-[15px]">Acara yang baru saja terbit dari panitia kampus.</p>
        </div>

        <a
            href="{{ url('/acara?urut=terbaru') }}"
            class="inline-flex min-h-11 shrink-0 items-center text-[15px] font-semibold text-cobalt-600 underline decoration-cobalt-500/40 underline-offset-4 hover:text-cobalt-700"
        >
            Lihat semua
        </a>
    </div>

    @if ($events->isEmpty())
        <div class="mt-4">
            <x-empty-state
                title="Belum ada acara baru"
                body="Begitu panitia menerbitkan acara, daftarnya muncul di sini lebih dulu."
            />
        </div>
    @else
        <ul class="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($events as $event)
                <li data-reveal="{{ 60 + $loop->index * 70 }}">
                    <x-event-card :event="$event" />
                </li>
            @endforeach
        </ul>
    @endif
</section>
