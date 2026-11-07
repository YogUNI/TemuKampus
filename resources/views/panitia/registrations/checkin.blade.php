@extends('layouts.panel')

@section('title', 'Check-in Digital — '.$event->title)
@section('context', $organization->name)

@section('content')
    <div class="mx-auto w-full max-w-[1200px] space-y-6">

        {{-- Navigasi & Breadcrumb --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-ink-500">
                <a href="{{ route('organizer.events.index') }}" class="transition hover:text-ink-900">
                    Acara Saya
                </a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('organizer.registrations.index', $event) }}" class="transition hover:text-ink-900">
                    Daftar Peserta
                </a>
                <span aria-hidden="true">/</span>
                <span class="font-semibold text-ink-900">Check-in Kehadiran Digital</span>
            </nav>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('organizer.registrations.index', $event) }}"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-control border-[1.5px] border-ink-300 bg-surface px-3.5 py-2 text-xs font-semibold text-ink-800 transition hover:bg-ink-100 focus:outline-none focus:ring-2 focus:ring-cobalt-500 focus:ring-offset-2"
                >
                    <x-icon name="arrow-left" :size="15" />
                    <span>Kembali ke Tabel Peserta</span>
                </a>

                <a
                    href="{{ route('organizer.registrations.sheet', $event) }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-control border-[1.5px] border-ink-300 bg-surface px-3.5 py-2 text-xs font-semibold text-ink-800 transition hover:bg-ink-100 focus:outline-none focus:ring-2 focus:ring-cobalt-500 focus:ring-offset-2"
                    title="Cetak lembar daftar hadir fisik"
                >
                    <x-icon name="printer" :size="15" />
                    <span>Daftar Hadir (PDF)</span>
                </a>
            </div>
        </div>

        {{-- Flash Messages --}}
        @if (session('status') || session('success'))
            <div role="status" class="flex items-start gap-3 rounded-control border-[1.5px] border-mint-500 bg-mint-50 p-4 text-sm text-mint-900 shadow-sticker">
                <x-icon name="check" :size="18" class="mt-0.5 shrink-0 text-mint-700" />
                <p class="font-medium">{{ session('status') ?? session('success') }}</p>
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="flex items-start gap-3 rounded-control border-[1.5px] border-danger-500 bg-danger-50 p-4 text-sm text-danger-900 shadow-sticker">
                <x-icon name="circle-x" :size="18" class="mt-0.5 shrink-0 text-danger-700" />
                <p class="font-medium">{{ session('error') }}</p>
            </div>
        @endif

        {{-- Header Halaman --}}
        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-5 sm:p-6 shadow-card">
            <div class="flex flex-wrap items-start justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="font-display text-2xl font-bold tracking-tight text-ink-900 sm:text-3xl">
                            Check-in Kehadiran Digital
                        </h1>
                        <span class="rounded-chip border border-mint-300 bg-mint-50 px-2 py-0.5 text-xs font-semibold text-mint-800">
                            Meja Registrasi (Pintu Masuk)
                        </span>
                    </div>

                    <p class="text-sm font-medium text-ink-700">
                        {{ $event->title }}
                    </p>

                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 pt-1 text-xs text-ink-500">
                        <span class="inline-flex items-center gap-1">
                            <x-icon name="calendar" :size="14" class="text-ink-400" />
                            {{ $event->start_at ? $event->start_at->timezone('Asia/Jakarta')->translatedFormat('l, d M Y, H:i') . ' WIB' : '-' }}
                        </span>
                        <span class="inline-flex items-center gap-1">
                            <x-icon name="map-pin" :size="14" class="text-ink-400" />
                            {{ $event->location_name ?: ($event->format === \App\Enums\EventFormat::Online ? 'Daring (Online)' : '-') }}
                        </span>
                    </div>
                </div>
            </div>
        </div>

        {{-- Komponen Livewire Check-In --}}
        <livewire:panitia.check-in-list :event="$event" />

    </div>
@endsection

