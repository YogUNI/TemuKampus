@extends('layouts.app')

@section('title', $organization->name)
@section('description', $organization->description ?? 'Profil dan daftar acara kampus oleh '.$organization->name.' di TemuKampus.')
@section('og-title', $organization->name)

@push('head')
    <link rel="canonical" href="{{ route('organizations.show', $organization) }}">
    <meta property="og:url" content="{{ route('organizations.show', $organization) }}">
    @if ($logoUrl)
        <meta property="og:image" content="{{ $logoUrl }}">
        <meta name="twitter:card" content="summary">
        <meta name="twitter:image" content="{{ $logoUrl }}">
    @else
        <meta name="twitter:card" content="summary">
    @endif
    <meta name="twitter:title" content="{{ $organization->name }}">
    <meta name="twitter:description" content="{{ $organization->description ?: 'Profil dan daftar acara kampus oleh '.$organization->name.' di TemuKampus.' }}">
    @if (! empty($jsonLd))
        <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif
@endpush

@section('content')
    @php
        // Tab disajikan dari server (?tab=arsip) supaya bisa dibagikan dan tetap
        // bekerja tanpa JavaScript.
        $tab = request('tab') === 'arsip' ? 'past' : 'upcoming';
        $events = $tab === 'past' ? $pastEvents : $upcomingEvents;
    @endphp

    <div class="mx-auto w-full max-w-[1200px] px-4 pb-20 pt-6 sm:px-6 lg:px-8">

        {{-- Remah roti --}}
        <nav aria-label="Breadcrumb" class="mb-4 flex flex-wrap items-center gap-2 text-sm text-ink-500">
            <a href="{{ route('home') }}" class="hover:text-cobalt-600">Beranda</a>
            <span aria-hidden="true">/</span>
            <a href="{{ route('events.index') }}" class="hover:text-cobalt-600">Acara</a>
            <span aria-hidden="true">/</span>
            <span class="max-w-[18rem] truncate font-semibold text-ink-900">{{ $organization->name }}</span>
        </nav>

        {{-- Banner identitas organisasi --}}
        <header class="relative">
            <div class="relative h-[150px] overflow-hidden rounded-[24px] border-[1.5px] border-ink-900 bg-cobalt-500 sm:h-[168px]">
                <span class="pointer-events-none absolute -right-14 -top-14 h-[190px] w-[190px] rounded-full bg-signal-500" aria-hidden="true"></span>
                <span class="pointer-events-none absolute bottom-7 right-[220px] hidden h-14 w-14 rounded-[12px] border-[3px] border-white/30 sm:block" aria-hidden="true"></span>
            </div>

            <div class="px-4 sm:px-8">
                {{--
                    Pelat logo sengaja TIDAK menumpuk banner: kalau menumpuk, judul di
                    sebelahnya ikut naik ke area biru. Sekarang logo dan teks sama-sama
                    di bawah banner dan disejajarkan secara vertikal.
                --}}
                <div class="mt-5 flex flex-col gap-4 sm:flex-row sm:items-center sm:gap-6">
                    {{--
                        Logo / inisial.
                        Wajib `relative z-10`: banner di atasnya memakai position: relative,
                        jadi tanpa z-index pelat ini tertimbun banner biru walau datang
                        belakangan di DOM.
                    --}}
                    <div class="relative z-10 shrink-0" data-org-plate>
                        @if ($logoUrl)
                            <img
                                src="{{ $logoUrl }}"
                                alt="Logo {{ $organization->name }}"
                                class="h-28 w-28 rounded-[26px] border-[3px] border-ink-900 bg-surface object-cover shadow-sticker"
                            >
                        @else
                            <div
                                class="flex h-28 w-28 items-center justify-center rounded-[26px] border-[3px] border-ink-900 bg-surface font-display text-[34px] font-extrabold tracking-[-0.03em] text-cobalt-600 shadow-sticker"
                                aria-hidden="true"
                            >
                                {{ $organization->initials() }}
                            </div>
                        @endif
                    </div>

                    <div class="min-w-0 flex-1">
                        <h1 class="font-display text-[30px] font-extrabold leading-[1.03] tracking-[-0.03em] sm:text-[38px]">
                            {{ $organization->name }}
                        </h1>

                        <div class="mt-2 flex flex-wrap items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full border-[1.5px] border-mint-700 bg-mint-100 px-2.5 py-1 text-[12px] font-bold text-mint-700">
                                <x-icon name="shield-check" :size="13" />
                                Terverifikasi UMB
                            </span>

                            <span class="inline-flex items-center rounded-full border-[1.5px] border-ink-900 bg-surface px-2.5 py-1 text-[12px] font-bold text-ink-900">
                                {{ $organization->type->label() }}
                            </span>

                            @if ($organization->faculty)
                                <span class="inline-flex items-center rounded-full border-[1.5px] border-ink-200 bg-surface px-2.5 py-1 text-[12px] font-semibold text-ink-600">
                                    {{ $organization->faculty->name }}
                                </span>
                            @endif

                            @if ($organization->studyProgram)
                                <span class="inline-flex items-center rounded-full border-[1.5px] border-ink-200 bg-surface px-2.5 py-1 text-[12px] font-semibold text-ink-600">
                                    {{ $organization->studyProgram->name }}
                                </span>
                            @endif
                        </div>
                    </div>

                    @can('update', $organization)
                        <div class="shrink-0">
                            <x-button href="{{ route('organizer.organization.edit', $organization) }}" variant="secondary" weight="bold" class="h-11 rounded-[12px]">
                                <x-icon name="pencil" :size="15" />
                                Ubah Profil
                            </x-button>
                        </div>
                    @endcan
                </div>

                {{-- Deskripsi dan kanal kontak --}}
                <div class="mt-6 grid gap-6 lg:grid-cols-[minmax(0,1fr)_300px] lg:items-start lg:gap-10">
                    <div class="min-w-0">
                        @if ($organization->description)
                            <p class="max-w-[68ch] whitespace-pre-line text-[16px] leading-relaxed text-ink-700">
                                {{ $organization->description }}
                            </p>
                        @else
                            <p class="text-[15px] italic text-ink-500">
                                Organisasi ini belum menuliskan deskripsi singkat.
                            </p>
                        @endif

                        @if ($organization->instagram || $organization->contact_email)
                            <div class="mt-5 flex flex-wrap items-center gap-2.5">
                                @if ($organization->instagram)
                                    <a
                                        href="https://instagram.com/{{ $organization->instagram }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex min-h-11 items-center gap-2 rounded-[12px] border-[1.5px] border-ink-900 bg-surface px-3.5 text-sm font-semibold text-ink-900 transition-colors duration-150 hover:bg-ink-100"
                                    >
                                        <x-icon name="instagram" :size="16" />
                                        {{ '@'.$organization->instagram }}
                                        <x-icon name="external-link" :size="13" class="text-ink-400" />
                                    </a>
                                @endif

                                @if ($organization->contact_email)
                                    <a
                                        href="mailto:{{ $organization->contact_email }}"
                                        class="inline-flex min-h-11 items-center gap-2 rounded-[12px] border-[1.5px] border-ink-900 bg-surface px-3.5 text-sm font-semibold text-ink-900 transition-colors duration-150 hover:bg-ink-100"
                                    >
                                        <x-icon name="mail" :size="16" />
                                        {{ $organization->contact_email }}
                                    </a>
                                @endif
                            </div>
                        @endif
                    </div>

                    {{-- Sekilas angka organisasi --}}
                    <aside class="rounded-[16px] border-[1.5px] border-ink-200 bg-surface p-5">
                        <p class="text-[13px] font-semibold text-ink-500">Sekilas</p>

                        <dl class="mt-3 grid gap-3 text-sm">
                            <div class="flex items-baseline justify-between gap-3 border-b border-ink-100 pb-2.5">
                                <dt class="text-ink-500">Acara mendatang</dt>
                                <dd class="font-display text-[19px] font-extrabold tabular text-ink-900">{{ $upcomingEvents->count() }}</dd>
                            </div>
                            <div class="flex items-baseline justify-between gap-3 border-b border-ink-100 pb-2.5">
                                <dt class="text-ink-500">Acara selesai</dt>
                                <dd class="font-display text-[19px] font-extrabold tabular text-ink-900">{{ $pastEvents->count() }}</dd>
                            </div>
                            <div class="flex items-baseline justify-between gap-3">
                                <dt class="text-ink-500">Terdaftar sejak</dt>
                                <dd class="font-semibold text-ink-900">
                                    {{ $organization->created_at?->translatedFormat('F Y') }}
                                </dd>
                            </div>
                        </dl>
                    </aside>
                </div>
            </div>
        </header>

        {{-- Daftar acara organisasi --}}
        <section class="mt-12" aria-labelledby="judul-acara-organisasi">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 id="judul-acara-organisasi" class="font-display text-2xl font-extrabold tracking-[-0.02em] sm:text-[28px]">
                    Acara dari organisasi ini
                </h2>

                <a
                    href="{{ route('events.index', ['org' => $organization->slug]) }}"
                    class="inline-flex min-h-11 items-center text-[15px] font-semibold text-cobalt-600 underline decoration-cobalt-500/40 underline-offset-4 hover:text-cobalt-700"
                >
                    Lihat di katalog
                </a>
            </div>

            <nav class="mt-4 flex flex-wrap gap-2" aria-label="Pilih daftar acara">
                <a
                    href="{{ route('organizations.show', $organization) }}"
                    @if ($tab === 'upcoming') aria-current="page" @endif
                    class="inline-flex min-h-11 items-center gap-2 rounded-full border-[1.5px] border-ink-900 px-4 text-sm font-semibold transition-colors duration-150 {{ $tab === 'upcoming' ? 'bg-ink-900 text-white' : 'bg-surface text-ink-900 hover:bg-ink-100' }}"
                >
                    Acara Mendatang
                    <span class="inline-flex min-w-6 items-center justify-center rounded-full px-1.5 py-0.5 text-xs font-bold tabular {{ $tab === 'upcoming' ? 'bg-white/20 text-white' : 'bg-ink-100 text-ink-600' }}">
                        {{ $upcomingEvents->count() }}
                    </span>
                </a>

                <a
                    href="{{ route('organizations.show', ['organization' => $organization, 'tab' => 'arsip']) }}"
                    @if ($tab === 'past') aria-current="page" @endif
                    class="inline-flex min-h-11 items-center gap-2 rounded-full border-[1.5px] border-ink-900 px-4 text-sm font-semibold transition-colors duration-150 {{ $tab === 'past' ? 'bg-ink-900 text-white' : 'bg-surface text-ink-900 hover:bg-ink-100' }}"
                >
                    Arsip Acara
                    <span class="inline-flex min-w-6 items-center justify-center rounded-full px-1.5 py-0.5 text-xs font-bold tabular {{ $tab === 'past' ? 'bg-white/20 text-white' : 'bg-ink-100 text-ink-600' }}">
                        {{ $pastEvents->count() }}
                    </span>
                </a>
            </nav>

            <div class="mt-6">
                @if ($events->isNotEmpty())
                    <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                        @foreach ($events as $event)
                            <li>
                                <x-event-card :event="$event" />
                            </li>
                        @endforeach
                    </ul>
                @elseif ($tab === 'past')
                    <x-empty-state
                        title="Belum ada arsip acara"
                        body="Organisasi ini belum menyelesaikan acara apa pun. Riwayat akan muncul di sini setelah acara pertamanya selesai."
                    >
                        <x-slot:action>
                            <x-button href="{{ route('events.index') }}" variant="secondary" size="sm" weight="bold">
                                Jelajahi acara lain
                            </x-button>
                        </x-slot:action>
                    </x-empty-state>
                @else
                    <x-empty-state
                        title="Belum ada acara mendatang"
                        body="Organisasi ini belum menerbitkan acara baru dalam waktu dekat. Pantau halaman ini atau lihat arsip acaranya."
                    >
                        <x-slot:action>
                            <x-button href="{{ route('events.index') }}" variant="secondary" size="sm" weight="bold">
                                Jelajahi acara lain
                            </x-button>
                        </x-slot:action>
                    </x-empty-state>
                @endif
            </div>
        </section>
    </div>
@endsection
