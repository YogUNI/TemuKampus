<section class="mx-auto w-full max-w-[1200px] px-4 py-8 sm:px-6 lg:px-8" aria-labelledby="judul-segera">
    <div class="flex items-end justify-between gap-4" data-reveal="0">
        <h2 id="judul-segera" class="font-display text-2xl font-extrabold tracking-[-0.02em] sm:text-[30px]">Segera berlangsung</h2>
        <a href="{{ url('/acara') }}" class="inline-flex min-h-11 items-center text-[15px] font-semibold text-cobalt-600 underline decoration-cobalt-500/40 underline-offset-4 hover:text-cobalt-700">
            Lihat semua acara
        </a>
    </div>

    @if ($events->isEmpty())
        <div class="mt-4">
            <x-empty-state
                title="Belum ada acara mendatang"
                body="Kalau kamu pengurus ormawa, ajukan organisasimu agar bisa menerbitkan acara di TemuKampus."
            >
                <x-slot:action>
                    @auth
                        <x-button href="{{ url('/ajukan-penyelenggara') }}" variant="secondary" size="sm">
                            Ajukan jadi penyelenggara
                        </x-button>
                    @else
                        <x-button href="{{ url('/register') }}" variant="secondary" size="sm">
                            Daftar sebagai penyelenggara
                        </x-button>
                    @endauth
                </x-slot:action>
            </x-empty-state>
        </div>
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
