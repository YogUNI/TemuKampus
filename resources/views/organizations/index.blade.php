@extends('layouts.app')

@section('title', 'Organisasi kampus')
@section('full-title', 'Organisasi kampus — TemuKampus')

@section('content')
    @php
        // Filter yang sedang aktif dipertahankan saat berpindah chip.
        $filters = [
            'q' => $query !== '' ? $query : null,
            'fakultas' => $facultyId > 0 ? $facultyId : null,
        ];
        $hasFilter = $activeGroup !== '' || $query !== '' || $facultyId > 0;
    @endphp

    <div class="mx-auto w-full max-w-[1200px] px-4 pb-20 pt-8 sm:px-6 lg:px-8">

        {{-- Kepala halaman --}}
        <header class="max-w-2xl">
            <h1 class="font-display text-[32px] font-extrabold leading-[1.05] tracking-[-0.03em] sm:text-[44px]">
                Organisasi kampus
            </h1>
            <p class="mt-3 text-base leading-relaxed text-ink-500 sm:text-lg">
                Semua ormawa, UKM, dan UKK yang menerbitkan acara di TemuKampus. Buka satu organisasi untuk melihat acara mendatang dan arsipnya.
            </p>
        </header>

        {{-- Chip kelompok jenis organisasi, dengan jumlah hidup --}}
        <nav class="mt-7 flex flex-wrap gap-2" aria-label="Filter jenis organisasi">
            <a
                href="{{ route('organizations.directory', array_filter($filters)) }}"
                @if ($activeGroup === '') aria-current="page" @endif
                class="inline-flex min-h-11 items-center gap-2 rounded-full border-[1.5px] border-ink-900 px-4 text-sm font-semibold transition-colors duration-150 {{ $activeGroup === '' ? 'bg-ink-900 text-white' : 'bg-surface text-ink-900 hover:bg-ink-100' }}"
            >
                Semua
                <span class="inline-flex min-w-6 items-center justify-center rounded-full px-1.5 py-0.5 text-xs font-bold tabular {{ $activeGroup === '' ? 'bg-white/20 text-white' : 'bg-ink-100 text-ink-600' }}">
                    {{ $counts['semua'] }}
                </span>
            </a>

            @foreach ($groups as $key => $group)
                <a
                    href="{{ route('organizations.directory', array_filter(array_merge($filters, ['tipe' => $key]))) }}"
                    @if ($activeGroup === $key) aria-current="page" @endif
                    class="inline-flex min-h-11 items-center gap-2 rounded-full border-[1.5px] border-ink-900 px-4 text-sm font-semibold transition-colors duration-150 {{ $activeGroup === $key ? 'bg-ink-900 text-white' : 'bg-surface text-ink-900 hover:bg-ink-100' }}"
                >
                    {{ $group['label'] }}
                    <span class="inline-flex min-w-6 items-center justify-center rounded-full px-1.5 py-0.5 text-xs font-bold tabular {{ $activeGroup === $key ? 'bg-white/20 text-white' : 'bg-ink-100 text-ink-600' }}">
                        {{ $counts[$key] }}
                    </span>
                </a>
            @endforeach
        </nav>

        {{-- Pencarian dan saringan fakultas --}}
        <form method="get" action="{{ route('organizations.directory') }}" class="mt-5 flex flex-col gap-3 sm:flex-row">
            @if ($activeGroup !== '')
                <input type="hidden" name="tipe" value="{{ $activeGroup }}">
            @endif

            <label for="cari-organisasi" class="sr-only">Cari nama organisasi</label>
            <div class="relative flex-1">
                <span class="pointer-events-none absolute left-4 top-1/2 -translate-y-1/2 text-ink-500">
                    <x-icon name="search" :size="18" />
                </span>
                <input
                    id="cari-organisasi"
                    name="q"
                    type="search"
                    value="{{ $query }}"
                    placeholder="Cari nama organisasi"
                    class="h-12 w-full rounded-[12px] border-[1.5px] border-ink-200 bg-surface pl-11 pr-4 text-base text-ink-900 placeholder:text-ink-500 focus:border-ink-900 focus:outline-none focus:ring-2 focus:ring-cobalt-500"
                >
            </div>

            <label for="filter-fakultas" class="sr-only">Pilih fakultas</label>
            <select
                id="filter-fakultas"
                name="fakultas"
                class="h-12 rounded-[12px] border-[1.5px] border-ink-200 bg-surface px-3.5 text-base text-ink-900 focus:border-ink-900 focus:outline-none focus:ring-2 focus:ring-cobalt-500 sm:w-[240px]"
            >
                <option value="0">Semua fakultas</option>
                @foreach ($faculties as $faculty)
                    <option value="{{ $faculty->id }}" @selected($facultyId === $faculty->id)>
                        {{ $faculty->name }}
                    </option>
                @endforeach
            </select>

            <button
                type="submit"
                class="inline-flex h-12 shrink-0 items-center justify-center gap-2 rounded-[12px] bg-cobalt-500 px-5 text-[15px] font-bold text-white transition-colors duration-150 hover:bg-cobalt-600"
            >
                Cari
            </button>

            @if ($hasFilter)
                <a
                    href="{{ route('organizations.directory') }}"
                    class="inline-flex min-h-11 shrink-0 items-center gap-1.5 px-2 text-sm font-semibold text-cobalt-600 hover:text-cobalt-700"
                >
                    <x-icon name="rotate-ccw" :size="14" />
                    Hapus filter
                </a>
            @endif
        </form>

        {{-- Jumlah hasil --}}
        <p class="mt-5 text-sm text-ink-500" aria-live="polite">
            {{ $organizations->count() }} organisasi ditemukan
        </p>

        {{-- Kartu organisasi --}}
        @if ($organizations->isNotEmpty())
            <ul class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($organizations as $organization)
                    <li>
                        <a
                            href="{{ route('organizations.show', $organization) }}"
                            class="group flex h-full flex-col rounded-[18px] border-[1.5px] border-ink-900 bg-surface p-5 transition-[transform,background-color,filter] duration-150 hover:-translate-y-0.5 hover:bg-cobalt-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500"
                        >
                            <span class="flex items-center gap-3.5">
                                @if ($organization->logo_path)
                                    <img
                                        src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($organization->logo_path) }}"
                                        alt=""
                                        class="h-12 w-12 shrink-0 rounded-[12px] border-[1.5px] border-ink-900 object-cover"
                                    >
                                @else
                                    <span
                                        class="flex h-12 w-12 shrink-0 items-center justify-center rounded-[12px] border-[1.5px] border-ink-900 bg-cobalt-500 font-display text-[15px] font-extrabold text-white"
                                        aria-hidden="true"
                                    >
                                        {{ $organization->initials() }}
                                    </span>
                                @endif

                                <span class="min-w-0">
                                    <span class="block truncate font-display text-[17px] font-extrabold tracking-[-0.01em] text-ink-900 group-hover:text-cobalt-700">
                                        {{ $organization->name }}
                                    </span>
                                    <span class="mt-0.5 block truncate text-[13px] text-ink-500">
                                        {{ $organization->type->label() }} — {{ $organization->faculty?->name }}
                                    </span>
                                </span>
                            </span>

                            <span class="mt-4 flex items-center justify-between gap-3 border-t-[1.5px] border-ink-100 pt-3.5 text-sm">
                                @if ($organization->upcoming_events_count > 0)
                                    <span class="font-semibold text-ink-900">
                                        {{ $organization->upcoming_events_count }} acara mendatang
                                    </span>
                                    <span class="flex items-center gap-1 font-semibold text-cobalt-600">
                                        Lihat
                                        <x-icon name="arrow-right" :size="14" class="transition-transform duration-150 group-hover:translate-x-0.5" />
                                    </span>
                                @else
                                    <span class="text-ink-500">Belum ada acara mendatang</span>
                                    <x-icon name="arrow-right" :size="14" class="text-ink-300" />
                                @endif
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        @else
            <div class="mt-4">
                <x-empty-state
                    title="Tidak ada organisasi yang cocok"
                    body="Coba hapus saringan atau cari dengan kata kunci lain."
                >
                    <x-slot:action>
                        <x-button href="{{ route('organizations.directory') }}" variant="primary" size="sm" weight="bold">
                            Hapus filter
                        </x-button>
                    </x-slot:action>
                </x-empty-state>
            </div>
        @endif
    </div>
@endsection