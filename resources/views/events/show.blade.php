@extends('layouts.app')

@section('full-title', $event->title.' — TemuKampus')
@section('description', $event->summary ?: 'Detail acara kampus Universitas Mercu Buana.')
@section('og-title', $event->title)

@push('head')
    <meta property="og:url" content="{{ route('events.show', $event->slug) }}">
    @if ($posterUrl)
        <meta property="og:image" content="{{ $posterUrl }}">
        <meta name="twitter:card" content="summary_large_image">
    @else
        <meta name="twitter:card" content="summary">
    @endif
    <script type="application/ld+json">{!! json_encode($jsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('content')
    @php
        $start = $event->start_at;
        $end = $event->end_at;
        $durationHours = $start && $end ? max(1, (int) $start->diffInHours($end)) : null;
        $opensAt = $event->registrationOpensAt();
        $closesAt = $event->registrationClosesAt();
        $isPast = $event->hasEnded();

        $tone = [
            ['bg' => 'bg-cobalt-500', 'text' => 'text-white', 'mark' => 'text-white/15'],
            ['bg' => 'bg-ink-900', 'text' => 'text-white', 'mark' => 'text-white/15'],
            ['bg' => 'bg-mint-100', 'text' => 'text-mint-700', 'mark' => 'text-mint-500/30'],
            ['bg' => 'bg-signal-100', 'text' => 'text-ink-900', 'mark' => 'text-signal-500/40'],
        ][$event->id % 4];

        $quotaText = $remaining === null
            ? 'Tanpa batas'
            : ($remaining === 0 ? 'Penuh' : 'Sisa '.$remaining.' dari '.$event->quota);
    @endphp

    <div class="mx-auto w-full max-w-[1200px] px-4 pb-28 pt-5 sm:px-6 lg:px-8 lg:pb-16">

        {{-- Banner status untuk pengelola/superadmin dan acara yang dibatalkan --}}
        @if ($event->hidden_at !== null)
            <div class="mb-5 flex items-start gap-3 rounded-control border-[1.5px] border-danger-500 bg-danger-100 p-4 text-sm text-danger-700">
                <x-icon name="shield-check" :size="18" class="mt-0.5" />
                <p>
                    <span class="font-semibold">Disembunyikan dari publik.</span>
                    {{ $event->hidden_reason ?: 'Tidak ada alasan yang dicatat.' }}
                </p>
            </div>
        @endif

        @if ($event->status === \App\Enums\EventStatus::Cancelled)
            <div class="mb-5 flex items-start gap-3 rounded-control border-[1.5px] border-danger-500 bg-danger-100 p-4 text-sm text-danger-700">
                <x-icon name="triangle-alert" :size="18" class="mt-0.5" />
                <p><span class="font-semibold">Acara dibatalkan.</span> Pendaftaran tidak lagi dibuka.</p>
            </div>
        @endif

        @if ($event->status === \App\Enums\EventStatus::Draft)
            <div class="mb-5 flex items-start gap-3 rounded-control border-[1.5px] border-amber-700 bg-amber-100 p-4 text-sm text-amber-700">
                <x-icon name="info" :size="18" class="mt-0.5" />
                <p><span class="font-semibold">Masih draf.</span> Hanya pengelola organisasi dan superadmin yang bisa melihat halaman ini.</p>
            </div>
        @endif

        <nav aria-label="Remah roti" class="flex items-center gap-1.5 text-sm text-ink-500">
            <a href="{{ url('/acara') }}" class="inline-flex min-h-11 items-center gap-1.5 hover:text-cobalt-600">
                <x-icon name="arrow-left" :size="16" /> Semua acara
            </a>
        </nav>

        <div class="mt-2 grid gap-10 lg:grid-cols-[minmax(0,1fr)_22rem] lg:gap-12">

            <div class="min-w-0">
                <h1 class="font-display text-3xl leading-tight tracking-tight sm:text-4xl">
                    {{ $event->title }}
                </h1>

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <a href="{{ url('/o/'.$event->organization->slug) }}" class="group flex min-h-11 items-center gap-2.5">
                        <span class="flex h-10 w-10 items-center justify-center rounded-[10px] bg-ink-900 font-display text-sm font-bold text-white">
                            {{ $event->organization->initials() }}
                        </span>
                        <span class="text-sm font-medium text-ink-800 group-hover:text-cobalt-600">
                            {{ $event->organization->name }}
                        </span>
                    </a>

                    @if ($event->category)
                        <span class="text-sm text-ink-500">{{ $event->category->name }}</span>
                    @endif
                </div>

                <div class="mt-4 flex flex-wrap items-center gap-1.5">
                    @if ($event->is_paid)
                        <x-badge tone="ink">{{ \App\Support\Rupiah::format($event->price) }}</x-badge>
                    @else
                        <x-badge tone="mint">Gratis</x-badge>
                    @endif

                    @if ($event->skp_points > 0)
                        <x-badge tone="cobalt">SKP {{ $event->skp_points }}</x-badge>
                    @endif

                    @if ($event->certificate_provided)
                        <x-badge tone="outline" icon="check">Sertifikat</x-badge>
                    @endif

                    <x-badge tone="outline">{{ $event->format->label() }}</x-badge>

                    @if ($remaining === 0)
                        <x-badge tone="danger">Penuh</x-badge>
                    @elseif ($remaining !== null && $remaining <= 10)
                        <x-badge tone="signal">Sisa {{ $remaining }}</x-badge>
                    @endif
                </div>

                {{-- Poster: klik untuk zoom --}}
                <div class="mt-6 max-w-md">
                    @if ($posterUrl)
                        <x-modal name="poster" :title="'Poster '.$event->title">
                            <x-slot:trigger>
                                <button
                                    type="button"
                                    aria-haspopup="dialog"
                                    x-bind:aria-expanded="open.toString()"
                                    class="block w-full overflow-hidden rounded-card border-[1.5px] border-ink-900"
                                >
                                    <img src="{{ $posterUrl }}" alt="Poster {{ $event->title }}" class="aspect-[4/5] w-full object-cover">
                                </button>
                            </x-slot:trigger>

                            <img src="{{ $posterUrl }}" alt="Poster {{ $event->title }}" class="mx-auto max-h-[70vh] w-auto rounded-control">
                        </x-modal>
                    @else
                        <div class="relative flex aspect-[4/5] w-full items-center justify-center overflow-hidden rounded-card border-[1.5px] border-ink-900 {{ $tone['bg'] }}">
                            <span class="pointer-events-none absolute -right-8 -top-8 {{ $tone['mark'] }}" aria-hidden="true">
                                <x-icon name="ticket" stroke="1" :size="140" class="rotate-12" />
                            </span>
                            <span class="pointer-events-none absolute -bottom-10 -left-6 {{ $tone['mark'] }}" aria-hidden="true">
                                <x-icon name="ticket" stroke="1" :size="100" class="-rotate-12" />
                            </span>
                            <span class="font-display text-6xl font-bold tracking-tight {{ $tone['text'] }}">
                                {{ $event->organization->initials() }}
                            </span>
                        </div>
                    @endif
                </div>

                {{-- Jadwal, lokasi, kuota, jendela pendaftaran --}}
                <dl class="mt-8 grid gap-4 sm:grid-cols-2">
                    <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4">
                        <dt class="flex items-center gap-2 text-sm text-ink-500">
                            <x-icon name="calendar" :size="16" /> Jadwal
                        </dt>
                        <dd class="mt-1.5 text-sm font-medium text-ink-900">
                            {{ $start?->translatedFormat('l, j F Y') ?? 'Belum ditentukan' }}
                        </dd>
                        @if ($start)
                            <dd class="mt-1 text-sm text-ink-600">
                                {{ $start->translatedFormat('H.i') }}@if ($end)–{{ $end->translatedFormat('H.i') }}@endif WIB
                                @if ($durationHours !== null)
                                    <span class="text-ink-500">({{ $durationHours }} jam)</span>
                                @endif
                            </dd>
                        @endif
                    </div>

                    <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4">
                        <dt class="flex items-center gap-2 text-sm text-ink-500">
                            <x-icon name="{{ $event->format === \App\Enums\EventFormat::Offline ? 'map-pin' : 'users' }}" :size="16" />
                            {{ $event->format === \App\Enums\EventFormat::Offline ? 'Lokasi' : 'Pelaksanaan' }}
                        </dt>
                        <dd class="mt-1.5 text-sm font-medium text-ink-900">
                            {{ $event->location_name ?: $event->format->label() }}
                        </dd>
                        @if ($event->location_address)
                            <dd class="mt-1 text-sm text-ink-600">{{ $event->location_address }}</dd>
                        @endif

                        @if ($event->format === \App\Enums\EventFormat::Offline && $event->location_name)
                            <dd class="mt-2">
                                <a
                                    href="https://www.google.com/maps/search/?api=1&amp;query={{ urlencode(trim($event->location_name.' '.$event->location_address)) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-cobalt-600 hover:text-cobalt-700"
                                >
                                    <x-icon name="map-pin" :size="16" /> Buka di peta
                                </a>
                            </dd>
                        @endif

                        @if ($event->format !== \App\Enums\EventFormat::Offline)
                            <dd class="mt-2 text-xs text-ink-500">Link meeting dikirim setelah pendaftaranmu terkonfirmasi.</dd>
                        @endif
                    </div>

                    <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4">
                        <dt class="flex items-center gap-2 text-sm text-ink-500">
                            <x-icon name="users" :size="16" /> Kuota
                        </dt>
                        <dd class="mt-1.5 text-sm font-medium text-ink-900">{{ $quotaText }}</dd>
                        @if ($remaining !== null && $remaining > 0)
                            <dd class="mt-2">
                                <span class="block h-1.5 w-full overflow-hidden rounded-chip bg-ink-100">
                                    <span
                                        class="block h-full rounded-chip bg-cobalt-500"
                                        style="width: {{ $event->quota > 0 ? (int) round(min(100, ($event->registrations_count / $event->quota) * 100)) : 0 }}%"
                                    ></span>
                                </span>
                            </dd>
                        @endif
                    </div>

                    <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4">
                        <dt class="flex items-center gap-2 text-sm text-ink-500">
                            <x-icon name="clock" :size="16" /> Pendaftaran
                        </dt>
                        <dd class="mt-1.5 text-sm font-medium text-ink-900">
                            @if ($opensAt && $closesAt)
                                Dibuka {{ $opensAt->translatedFormat('j M') }}, ditutup {{ $closesAt->translatedFormat('j M H.i') }} WIB
                            @elseif ($closesAt)
                                Ditutup {{ $closesAt->translatedFormat('j M Y, H.i') }} WIB
                            @elseif ($opensAt)
                                Dibuka {{ $opensAt->translatedFormat('j M Y, H.i') }} WIB
                            @else
                                Sampai acara dimulai
                            @endif
                        </dd>
                    </div>
                </dl>

                {{-- Syarat peserta --}}
                <section class="mt-8" aria-labelledby="judul-syarat">
                    <h2 id="judul-syarat" class="font-display text-xl font-semibold tracking-tight">Syarat peserta</h2>
                    <p class="mt-2 text-sm leading-relaxed text-ink-700">{{ $eligibility }}</p>

                    @if ($event->wa_group_link !== null)
                        <p class="mt-2 flex items-start gap-1.5 text-sm text-ink-500">
                            <x-icon name="info" :size="16" class="mt-0.5" />
                            Link grup WhatsApp muncul setelah pendaftaranmu terkonfirmasi.
                        </p>
                    @endif
                </section>

                {{-- Deskripsi --}}
                @if (filled($event->description))
                    <section class="mt-8" aria-labelledby="judul-deskripsi">
                        <h2 id="judul-deskripsi" class="font-display text-xl font-semibold tracking-tight">Tentang acara</h2>
                        <div class="event-prose mt-3">
                            {!! \Illuminate\Support\Str::markdown($event->description, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
                        </div>
                    </section>
                @endif

                @if ($managesEvent)
                    <div class="mt-10 flex flex-wrap gap-2 border-t border-ink-200 pt-6">
                        <x-button href="{{ url('/panitia/acara/'.$event->id.'/ubah') }}" variant="secondary" size="sm">
                            Ubah acara
                        </x-button>
                        <x-button href="{{ url('/panitia/acara/'.$event->id.'/peserta') }}" variant="secondary" size="sm">
                            Lihat peserta
                        </x-button>
                    </div>
                @endif
            </div>

            {{-- Panel CTA: tiket bertakik, sticky di desktop. Di mobile digantikan bar bawah. --}}
            <aside class="hidden lg:sticky lg:top-20 lg:block lg:self-start">
                <div class="ticket-shape shadow-ticket rounded-ticket border-[1.5px] border-ink-900 bg-surface p-5">
                    <p class="text-sm text-ink-500">{{ $event->is_paid ? 'Biaya pendaftaran' : 'Tanpa biaya' }}</p>
                    <p class="mt-0.5 font-display text-2xl font-semibold tracking-tight tabular">
                        {{ $event->is_paid ? \App\Support\Rupiah::format($event->price) : 'Gratis' }}
                    </p>

                    <p class="mt-1 text-sm text-ink-600">{{ $quotaText }}</p>

                    <div class="mt-4">
                        @if ($cta['disabled'])
                            <x-button variant="secondary" class="w-full" disabled>{{ $cta['label'] }}</x-button>
                        @else
                            <x-button href="{{ $cta['href'] }}" class="w-full">{{ $cta['label'] }}</x-button>
                        @endif
                    </div>

                    @if ($cta['message'])
                        <p class="mt-3 text-xs leading-relaxed text-ink-500">{{ $cta['message'] }}</p>
                    @endif

                    @if ($isPast)
                        <p class="mt-3 flex items-center gap-1.5 text-xs text-ink-500">
                            <x-icon name="clock" :size="14" /> Acara selesai
                        </p>
                    @endif

                    <p class="mt-3 border-t border-ink-100 pt-3 text-xs leading-relaxed text-ink-500">
                        Data yang kamu isi hanya dipakai panitia untuk keperluan acara ini.
                    </p>
                </div>
            </aside>
        </div>
    </div>

    {{-- CTA sticky di mobile --}}
    <div class="fixed inset-x-0 z-30 border-t border-ink-200 bg-surface/95 px-4 py-3 backdrop-blur-sm lg:hidden {{ auth()->check() ? 'bottom-[calc(3.5rem+env(safe-area-inset-bottom))]' : 'bottom-0 pb-[calc(0.75rem+env(safe-area-inset-bottom))]' }}">
        <div class="mx-auto flex max-w-[1200px] items-center gap-3">
            <div class="min-w-0">
                <p class="truncate text-xs text-ink-500">{{ $quotaText }}</p>
                <p class="font-display text-lg font-semibold leading-tight tabular">
                    {{ $event->is_paid ? \App\Support\Rupiah::format($event->price) : 'Gratis' }}
                </p>
            </div>

            <div class="ml-auto shrink-0">
                @if ($cta['disabled'])
                    <x-button variant="secondary" disabled>{{ $cta['label'] }}</x-button>
                @else
                    <x-button href="{{ $cta['href'] }}">{{ $cta['label'] }}</x-button>
                @endif
            </div>
        </div>
    </div>
@endsection
