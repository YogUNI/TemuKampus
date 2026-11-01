<section class="mx-auto w-full max-w-[1200px] px-4 py-8 sm:px-6 lg:px-8" aria-labelledby="judul-skp">
    <div class="flex items-end justify-between gap-4">
        <div>
            <h2 id="judul-skp" class="font-display text-2xl font-extrabold tracking-[-0.02em] sm:text-[30px]">Ber-SKP</h2>
            <p class="mt-1 text-sm text-ink-500 sm:text-[15px]">Acara yang memberi poin SKP.</p>
        </div>
        <a href="{{ url('/acara?skp=1') }}" class="inline-flex min-h-11 items-center text-[15px] font-semibold text-cobalt-600 underline decoration-cobalt-500/40 underline-offset-4 hover:text-cobalt-700">
            Lihat semua
        </a>
    </div>

    @if ($events->isEmpty())
        <p class="mt-4 text-sm text-ink-500">Belum ada acara ber-SKP yang sedang dibuka.</p>
    @else
        <ul class="mt-4 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($events as $event)
                <li data-reveal="{{ 60 + $loop->index * 70 }}">
                    <x-event-card :event="$event" />
                </li>
            @endforeach
        </ul>
    @endif
</section>
