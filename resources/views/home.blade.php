@extends('layouts.app')

@section('title', 'Beranda')

@section('content')
    <section class="mx-auto w-full max-w-[1200px] px-4 pb-4 pt-10 sm:px-6 sm:pt-14 lg:px-8">
        <div class="max-w-2xl">
            <h1 class="font-display text-3xl leading-tight tracking-tight sm:text-4xl">
                Event kampus UMB,<br class="hidden sm:block"> tanpa cari-cari di grup WA.
            </h1>
            <p class="mt-4 text-base leading-relaxed text-ink-600">
                Lihat jadwal, cek syarat, daftar sekali jalan. Tiket dan status pembayaran ada di satu tempat.
            </p>
        </div>

        <form method="get" action="{{ url('/acara') }}" role="search" class="mt-6 flex max-w-xl items-center gap-2">
            <label for="cari-beranda" class="sr-only">Cari acara</label>
            <div class="relative flex-1">
                <span class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-ink-400">
                    <x-icon name="search" :size="18" />
                </span>
                <input
                    id="cari-beranda"
                    name="q"
                    type="search"
                    placeholder="Cari acara, organisasi, atau topik"
                    class="h-12 w-full rounded-control border-[1.5px] border-ink-200 bg-surface pl-10 pr-3 text-base text-ink-900 placeholder:text-ink-400 focus:border-cobalt-500 focus:outline-none"
                >
            </div>
            <x-button type="submit" class="shrink-0">Cari</x-button>
        </form>
    </section>

    <section class="mx-auto w-full max-w-[1200px] px-4 py-8 sm:px-6 lg:px-8" aria-labelledby="judul-segera">
        <div class="flex items-end justify-between gap-4">
            <h2 id="judul-segera" class="font-display text-xl font-semibold tracking-tight">Segera berlangsung</h2>
            <a href="{{ url('/acara') }}" class="inline-flex min-h-11 items-center text-sm font-medium text-cobalt-600 hover:text-cobalt-700">Lihat semua</a>
        </div>

        @if ($upcoming->isEmpty())
            <div class="mt-4">
                <x-empty-state
                    title="Belum ada acara mendatang"
                    body="Kalau kamu pengurus ormawa, ajukan organisasimu agar bisa menerbitkan acara di TemuKampus."
                >
                    <x-slot:action>
                        <x-button href="{{ url('/ajukan-penyelenggara') }}" variant="secondary" size="sm">
                            Ajukan jadi penyelenggara
                        </x-button>
                    </x-slot:action>
                </x-empty-state>
            </div>
        @else
            <ul class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($upcoming as $event)
                    <li>
                        <a
                            href="{{ url('/e/'.$event->slug) }}"
                            class="flex h-full flex-col gap-2 rounded-card border-[1.5px] border-ink-200 bg-surface p-4 transition-colors hover:border-cobalt-500"
                        >
                            <p class="text-xs font-medium text-cobalt-600">
                                {{ $event->category?->name ?? 'Acara kampus' }}
                            </p>
                            <h3 class="font-display text-lg font-semibold leading-snug text-ink-900">
                                {{ $event->title }}
                            </h3>
                            <p class="text-sm text-ink-600">{{ $event->organization->name }}</p>
                            <p class="mt-auto flex items-center gap-1.5 pt-2 text-sm text-ink-500">
                                <x-icon name="calendar" :size="16" />
                                {{ $event->start_at?->translatedFormat('l, j M Y · H.i') }}
                            </p>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
@endsection
