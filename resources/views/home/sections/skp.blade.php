<section class="mx-auto w-full max-w-[1200px] px-4 py-8 sm:px-6 lg:px-8" aria-labelledby="judul-skp">
    <div class="flex items-end justify-between gap-4">
        <div>
            <h2 id="judul-skp" class="font-display text-xl font-semibold tracking-tight">Ber-SKP</h2>
            <p class="mt-1 text-sm text-ink-500">Acara yang memberi poin SKP.</p>
        </div>
        <a href="{{ url('/acara?skp=1') }}" class="inline-flex min-h-11 items-center text-sm font-medium text-cobalt-600 hover:text-cobalt-700">
            Lihat semua
        </a>
    </div>

    @if ($events->isEmpty())
        <p class="mt-4 text-sm text-ink-500">Belum ada acara ber-SKP yang sedang dibuka.</p>
    @else
        <ul class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($events as $event)
                <li>
                    <x-event-card :event="$event" />
                </li>
            @endforeach
        </ul>
    @endif
</section>
