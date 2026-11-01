<section class="mx-auto w-full max-w-[1200px] px-4 py-8 sm:px-6 lg:px-8 pb-14" aria-labelledby="judul-skp">
    <div class="flex items-baseline justify-between mb-4">
        <div>
            <h2 id="judul-skp" class="font-display text-2xl sm:text-[30px] font-extrabold tracking-[-0.02em] text-ink-900">
                Ber-SKP
            </h2>
            <p class="mt-1 text-sm text-ink-500">Acara yang memberi poin SKP resmi.</p>
        </div>
        <a href="{{ url('/acara?skp=1') }}" class="font-sans text-sm sm:text-[15px] font-semibold text-cobalt-500 underline hover:text-cobalt-600">
            Lihat semua
        </a>
    </div>

    @if ($events->isEmpty())
        <p class="mt-4 text-sm text-ink-500">Belum ada acara ber-SKP yang sedang dibuka.</p>
    @else
        <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach ($events as $event)
                <li>
                    <x-event-card :event="$event" />
                </li>
            @endforeach
        </ul>
    @endif
</section>
