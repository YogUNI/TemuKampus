@extends('layouts.app')

@section('title', $organization->name)
@section('description', $organization->description ?? 'Profil dan daftar acara kampus oleh ' . $organization->name . ' di TemuKampus.')

@section('content')
<div class="mx-auto w-full max-w-[1200px] px-4 py-8 sm:px-6 lg:px-8">

    {{-- Breadcrumb ringkas --}}
    <nav aria-label="Breadcrumb" class="mb-6 flex items-center gap-2 text-sm text-ink-500">
        <a href="{{ route('home') }}" class="hover:text-cobalt-600">Beranda</a>
        <span aria-hidden="true">/</span>
        <a href="{{ route('events.index') }}" class="hover:text-cobalt-600">Acara</a>
        <span aria-hidden="true">/</span>
        <span class="font-medium text-ink-900 truncate max-w-xs">{{ $organization->name }}</span>
    </nav>

    {{-- Profil Organisasi Header Card --}}
    <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-6 shadow-xs sm:p-8">
        <div class="flex flex-col gap-6 sm:flex-row sm:items-start sm:gap-8">

            {{-- Logo / Inisial --}}
            <div class="shrink-0">
                @if ($organization->logo_path)
                    <img
                        src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($organization->logo_path) }}"
                        alt="Logo {{ $organization->name }}"
                        class="h-24 w-24 rounded-card border-[1.5px] border-ink-200 object-cover bg-surface shadow-xs sm:h-28 sm:w-28"
                    >
                @else
                    <div
                        class="flex h-24 w-24 items-center justify-center rounded-card border-[1.5px] border-ink-200 bg-cobalt-500 font-display text-3xl font-bold tracking-tight text-white shadow-xs sm:h-28 sm:w-28 sm:text-4xl"
                        aria-hidden="true"
                    >
                        <span>{{ $organization->initials() }}</span>
                    </div>
                @endif
            </div>

            {{-- Info Organisasi --}}
            <div class="flex flex-1 flex-col">
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge tone="cobalt">{{ $organization->type->label() }}</x-badge>

                    @if ($organization->faculty)
                        <x-badge tone="outline">{{ $organization->faculty->name }}</x-badge>
                    @endif

                    @if ($organization->studyProgram)
                        <x-badge tone="outline">{{ $organization->studyProgram->name }}</x-badge>
                    @endif

                    @can('update', $organization)
                        <div class="ml-auto">
                            <a
                                href="{{ route('organizer.organization.edit', $organization) }}"
                                class="inline-flex min-h-10 items-center gap-1.5 rounded-control bg-cobalt-500 px-3.5 py-2 text-sm font-medium text-white shadow-sticker transition-colors hover:bg-cobalt-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500"
                            >
                                <x-icon name="pencil" :size="16" />
                                <span>Ubah Profil</span>
                            </a>
                        </div>
                    @endcan
                </div>

                <h1 class="mt-2 font-display text-2xl font-bold tracking-tight text-ink-900 sm:text-3xl">
                    {{ $organization->name }}
                </h1>

                @if ($organization->description)
                    <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-ink-600 sm:text-base">
                        {{ $organization->description }}
                    </p>
                @endif

                {{-- Tautan Kontak & Media Sosial --}}
                @if ($organization->instagram || $organization->contact_email)
                    <div class="mt-5 flex flex-wrap items-center gap-3 pt-3 border-t border-ink-100">
                        @if ($organization->instagram)
                            <a
                                href="https://instagram.com/{{ $organization->instagram }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-9 items-center gap-1.5 rounded-control border border-ink-200 bg-surface px-3 py-1.5 text-sm font-medium text-ink-700 transition-colors hover:border-cobalt-500 hover:text-cobalt-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500"
                                aria-label="Buka profil Instagram {{ $organization->name }} (halaman baru)"
                            >
                                <x-icon name="instagram" :size="16" class="text-ink-500" />
                                <span>&#64;{{ $organization->instagram }}</span>
                                <x-icon name="external-link" :size="12" class="text-ink-400" />
                            </a>
                        @endif

                        @if ($organization->contact_email)
                            <a
                                href="mailto:{{ $organization->contact_email }}"
                                class="inline-flex min-h-9 items-center gap-1.5 rounded-control border border-ink-200 bg-surface px-3 py-1.5 text-sm font-medium text-ink-700 transition-colors hover:border-cobalt-500 hover:text-cobalt-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500"
                                aria-label="Kirim email ke {{ $organization->contact_email }}"
                            >
                                <x-icon name="mail" :size="16" class="text-ink-500" />
                                <span>{{ $organization->contact_email }}</span>
                            </a>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Tab Acara: Mendatang & Arsip --}}
    <div x-data="{ tab: 'upcoming' }" class="mt-10">
        <div class="border-b border-ink-200">
            <nav class="-mb-px flex gap-6" aria-label="Kategori Acara">
                <button
                    type="button"
                    x-on:click="tab = 'upcoming'"
                    x-bind:class="tab === 'upcoming'
                        ? 'border-cobalt-500 text-cobalt-600 font-semibold'
                        : 'border-transparent text-ink-500 hover:border-ink-300 hover:text-ink-700 font-medium'"
                    class="inline-flex items-center gap-2 border-b-2 py-3 text-base transition-colors"
                >
                    <span>Acara Mendatang</span>
                    <span
                        x-bind:class="tab === 'upcoming' ? 'bg-cobalt-100 text-cobalt-700' : 'bg-ink-100 text-ink-600'"
                        class="rounded-chip px-2 py-0.5 text-xs font-semibold"
                    >
                        {{ $upcomingEvents->count() }}
                    </span>
                </button>

                <button
                    type="button"
                    x-on:click="tab = 'past'"
                    x-bind:class="tab === 'past'
                        ? 'border-cobalt-500 text-cobalt-600 font-semibold'
                        : 'border-transparent text-ink-500 hover:border-ink-300 hover:text-ink-700 font-medium'"
                    class="inline-flex items-center gap-2 border-b-2 py-3 text-base transition-colors"
                >
                    <span>Arsip Acara</span>
                    <span
                        x-bind:class="tab === 'past' ? 'bg-cobalt-100 text-cobalt-700' : 'bg-ink-100 text-ink-600'"
                        class="rounded-chip px-2 py-0.5 text-xs font-semibold"
                    >
                        {{ $pastEvents->count() }}
                    </span>
                </button>
            </nav>
        </div>

        {{-- Panel Acara Mendatang --}}
        <div x-show="tab === 'upcoming'" class="mt-6">
            @if ($upcomingEvents->isNotEmpty())
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($upcomingEvents as $event)
                        <x-event-card :event="$event" />
                    @endforeach
                </div>
            @else
                <x-empty-state
                    title="Belum ada acara mendatang"
                    description="Organisasi ini belum mempublikasikan acara baru dalam waktu dekat. Silakan pantau berkala."
                    icon="calendar"
                />
            @endif
        </div>

        {{-- Panel Arsip Acara --}}
        <div x-show="tab === 'past'" x-cloak class="mt-6">
            @if ($pastEvents->isNotEmpty())
                <div class="grid grid-cols-1 gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                    @foreach ($pastEvents as $event)
                        <x-event-card :event="$event" />
                    @endforeach
                </div>
            @else
                <x-empty-state
                    title="Belum ada arsip acara"
                    description="Belum ada riwayat acara yang telah selesai diselenggarakan oleh organisasi ini."
                    icon="archive"
                />
            @endif
        </div>
    </div>
</div>
@endsection

