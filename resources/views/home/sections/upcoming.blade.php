<section class="mx-auto w-full max-w-[1200px] px-4 py-8 sm:px-6 lg:px-8 pb-14" aria-labelledby="judul-segera">
    <div class="flex items-baseline justify-between mb-4">
        <h2 id="judul-segera" class="font-display text-2xl sm:text-[30px] font-extrabold tracking-[-0.02em] text-ink-900">
            Segera berlangsung
        </h2>
        <a href="{{ url('/acara') }}" class="font-sans text-sm sm:text-[15px] font-semibold text-cobalt-500 underline hover:text-cobalt-600">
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
        <ul class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            @foreach ($events as $event)
                <li>
                    <x-event-card :event="$event" />
                </li>
            @endforeach
        </ul>
    @endif
</section>
