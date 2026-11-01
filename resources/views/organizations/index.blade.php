@extends('layouts.app')

@section('title', 'Organisasi kampus')
@section('full-title', 'Organisasi kampus — TemuKampus')

@section('content')
    <div class="mx-auto w-full max-w-[1200px] px-4 py-8 sm:px-6 sm:py-10 lg:px-8">
        <header class="max-w-2xl">
            <h1 class="font-display text-[32px] font-extrabold leading-[1.05] tracking-[-0.03em] sm:text-[44px]">
                Organisasi kampus
            </h1>
            <p class="mt-3 text-base leading-relaxed text-ink-500 sm:text-lg">
                Semua ormawa, UKM, dan UKK yang menerbitkan acara di TemuKampus. Buka satu organisasi untuk melihat acara mendatang dan arsipnya.
            </p>
        </header>

        @if ($organizations->isEmpty())
            <div class="mt-8">
                <x-empty-state
                    title="Belum ada organisasi"
                    body="Organisasi yang sudah disetujui akan muncul di sini."
                />
            </div>
        @else
            <ul class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($organizations as $organization)
                    <li>
                        <a
                            href="{{ url('/o/'.$organization->slug) }}"
                            class="group flex h-full items-start gap-3.5 rounded-card border-[1.5px] border-ink-200 bg-surface p-4 transition-colors duration-200 hover:border-ink-900 focus-visible:border-cobalt-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500 focus-visible:ring-offset-2"
                        >
                            <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-[14px] bg-ink-900 font-display text-sm font-bold tracking-[-0.02em] text-white">
                                {{ $organization->initials() }}
                            </span>

                            <span class="min-w-0">
                                <span class="block font-display text-base font-bold leading-snug text-ink-900">
                                    {{ $organization->name }}
                                </span>
                                <span class="mt-0.5 block text-sm text-ink-500">
                                    {{ $organization->type->label() }}
                                </span>
                                @if ($organization->faculty)
                                    <span class="block text-sm text-ink-400">
                                        {{ $organization->faculty->name }}
                                    </span>
                                @endif
                                <span class="mt-2 block text-sm font-semibold {{ $organization->upcoming_events_count > 0 ? 'text-cobalt-600' : 'text-ink-400' }}">
                                    @if ($organization->upcoming_events_count > 0)
                                        {{ $organization->upcoming_events_count }} acara mendatang
                                    @else
                                        Belum ada acara mendatang
                                    @endif
                                </span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
