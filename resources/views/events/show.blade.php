@extends('layouts.app')

@section('full-title', $event->title.' — TemuKampus')
@section('description', $event->summary ?: 'Detail acara kampus Universitas Mercu Buana.')
@section('og-title', $event->title)

@push('head')
    <link rel="canonical" href="{{ url('/e/'.$event->slug) }}">
    <meta property="og:url" content="{{ url('/e/'.$event->slug) }}">
    @if ($posterUrl)
        <meta property="og:image" content="{{ $posterUrl }}">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:image" content="{{ $posterUrl }}">
    @else
        <meta name="twitter:card" content="summary">
    @endif
    <meta name="twitter:title" content="{{ $event->title }}">
    <meta name="twitter:description" content="{{ $event->summary ?: 'Detail acara kampus Universitas Mercu Buana.' }}">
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

        $shareDate = $start ? $start->translatedFormat('j M Y') : 'Segera';
        $shareText = "{$event->title} — {$shareDate}\nDaftar di: ".url('/e/'.$event->slug);
        $waShareUrl = 'https://wa.me/?text='.rawurlencode($shareText);
        $canonicalUrl = url('/e/'.$event->slug);
    @endphp

    <div
        x-data="{
            copied: false,
            copyUrl() {
                const url = '{{ $canonicalUrl }}';
                if (navigator.clipboard && window.isSecureContext) {
                    navigator.clipboard.writeText(url).then(() => this.onCopied());
                } else {
                    const input = document.createElement('textarea');
                    input.value = url;
                    input.style.position = 'fixed';
                    input.style.opacity = '0';
                    document.body.appendChild(input);
                    input.focus();
                    input.select();
                    try {
                        document.execCommand('copy');
                        this.onCopied();
                    } catch (e) {}
                    document.body.removeChild(input);
                }
            },
            onCopied() {
                this.copied = true;
                setTimeout(() => this.copied = false, 3000);
            }
        }"
        class="mx-auto w-full max-w-[1200px] px-4 pb-28 pt-5 sm:px-6 lg:px-8 lg:pb-16"
    >

        {{-- Toast Link Disalin --}}
        <div
            x-show="copied"
            x-cloak
            x-transition:enter="transition ease-snap duration-200"
            x-transition:enter-start="translate-y-3 opacity-0"
            x-transition:enter-end="translate-y-0 opacity-100"
            x-transition:leave="transition ease-snap duration-150"
            x-transition:leave-start="translate-y-0 opacity-100"
            x-transition:leave-end="translate-y-3 opacity-0"
            class="fixed bottom-20 right-4 z-50 flex items-center gap-2 rounded-control border-[1.5px] border-mint-500 bg-mint-100 px-4 py-2.5 text-xs font-semibold text-mint-700 shadow-float"
            role="status"
            aria-live="polite"
        >
            <x-icon name="check" :size="16" />
            <span>Link disalin</span>
        </div>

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

                {{-- Bagikan & Simpan ke Kalender (F-18) --}}
                <section class="mt-8 rounded-card border-[1.5px] border-ink-200 bg-surface p-4 sm:p-5" aria-labelledby="judul-bagikan">
                    <h2 id="judul-bagikan" class="text-xs font-semibold uppercase tracking-wider text-ink-500">Bagikan acara</h2>
                    <div class="mt-3 flex flex-wrap items-center gap-2.5">
                        <a
                            href="{{ $waShareUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex min-h-11 items-center gap-2 rounded-control border-[1.5px] border-ink-900 bg-paper px-3.5 py-2 text-xs font-medium text-ink-900 shadow-sticker transition-transform hover:-translate-y-0.5 active:translate-y-0"
                        >
                            <x-icon name="message-circle" :size="16" /> Bagikan ke WhatsApp
                        </a>

                        <button
                            type="button"
                            x-on:click="copyUrl()"
                            class="inline-flex min-h-11 items-center gap-2 rounded-control border-[1.5px] border-ink-900 bg-paper px-3.5 py-2 text-xs font-medium text-ink-900 shadow-sticker transition-transform hover:-translate-y-0.5 active:translate-y-0"
                        >
                            <x-icon x-show="!copied" name="copy" :size="16" />
                            <x-icon x-show="copied" x-cloak name="check" :size="16" class="text-mint-600" />
                            <span x-text="copied ? 'Link disalin!' : 'Salin link'">Salin link</span>
                        </button>

                        <a
                            href="{{ route('events.calendar', $event->slug) }}"
                            class="inline-flex min-h-11 items-center gap-2 rounded-control border-[1.5px] border-ink-200 bg-surface px-3.5 py-2 text-xs font-medium text-ink-700 transition-colors hover:border-ink-900 hover:text-ink-900"
                        >
                            <x-icon name="calendar" :size="16" /> Simpan ke kalender (.ics)
                        </a>
                    </div>
                </section>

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

                    {{-- Status Badge bila relevan --}}
                    @if ($gate->is(\App\Enums\RegistrationGateState::AlreadyRegistered) && $gate->registration)
                        <div class="mt-2.5">
                            <x-status-pill :status="$gate->registration->status" />
                        </div>
                    @elseif ($gate->is(\App\Enums\RegistrationGateState::EventCancelled))
                        <div class="mt-2.5">
                            <x-badge tone="danger" icon="triangle-alert">Dibatalkan</x-badge>
                        </div>
                    @elseif ($gate->is(\App\Enums\RegistrationGateState::EventEnded))
                        <div class="mt-2.5">
                            <x-badge tone="ink" icon="clock">Acara selesai</x-badge>
                        </div>
                    @elseif ($gate->is(\App\Enums\RegistrationGateState::QuotaFull))
                        <div class="mt-2.5">
                            <x-badge tone="danger">Kuota penuh</x-badge>
                        </div>
                    @elseif ($gate->is(\App\Enums\RegistrationGateState::NotOpenYet))
                        <div class="mt-2.5">
                            <x-badge tone="amber" icon="clock">Belum dibuka</x-badge>
                        </div>
                    @elseif ($gate->is(\App\Enums\RegistrationGateState::RegistrationClosed))
                        <div class="mt-2.5">
                            <x-badge tone="ink" icon="clock">Pendaftaran ditutup</x-badge>
                        </div>
                    @elseif ($gate->is(\App\Enums\RegistrationGateState::NotEligible))
                        <div class="mt-2.5">
                            <x-badge tone="danger" icon="triangle-alert">Tidak memenuhi syarat</x-badge>
                        </div>
                    @endif

                    {{-- Tombol CTA & Penanganan 11 State (PRD §7.4.1) --}}
                    @if ($gate->is(\App\Enums\RegistrationGateState::EventCancelled))
                        <div class="mt-4 rounded-control border-[1.5px] border-danger-500 bg-danger-100 p-3 text-xs text-danger-700">
                            <div class="flex items-start gap-2">
                                <x-icon name="triangle-alert" :size="16" class="mt-0.5 shrink-0" />
                                <p>{{ $gate->message }}</p>
                            </div>
                        </div>
                        @if ($gate->registration)
                            <div class="mt-3">
                                <x-button href="{{ route('tickets.show', $gate->registration->ticket_code) }}" variant="secondary" class="w-full">
                                    Lihat tiket
                                </x-button>
                            </div>
                        @endif
                    @elseif ($gate->is(\App\Enums\RegistrationGateState::EventEnded))
                        <div class="mt-4">
                            <x-button variant="secondary" class="w-full" disabled>
                                {{ $gate->label }}
                            </x-button>
                        </div>
                        @if ($gate->registration)
                            <div class="mt-3">
                                <x-button href="{{ route('tickets.show', $gate->registration->ticket_code) }}" variant="secondary" class="w-full">
                                    Lihat tiket
                                </x-button>
                            </div>
                        @endif
                        @if ($gate->message)
                            <p class="mt-3 text-xs leading-relaxed text-ink-500">{{ $gate->message }}</p>
                        @endif
                    @elseif ($gate->is(\App\Enums\RegistrationGateState::Guest))
                        <div class="mt-4">
                            <x-button href="{{ $gate->actionUrl }}" class="w-full">
                                {{ $gate->label }}
                            </x-button>
                        </div>
                        @if ($gate->message)
                            <p class="mt-3 text-xs leading-relaxed text-ink-500">{{ $gate->message }}</p>
                        @endif
                    @elseif ($gate->is(\App\Enums\RegistrationGateState::UnverifiedEmail))
                        <div class="mt-4">
                            <x-button href="{{ $gate->actionUrl }}" variant="secondary" class="w-full">
                                {{ $gate->label }}
                            </x-button>
                        </div>
                        @if ($gate->message)
                            <p class="mt-3 text-xs leading-relaxed text-amber-700">{{ $gate->message }}</p>
                        @endif
                    @elseif ($gate->is(\App\Enums\RegistrationGateState::IncompleteProfile))
                        <div class="mt-4">
                            <x-button href="{{ $gate->actionUrl }}" variant="secondary" class="w-full">
                                {{ $gate->label }}
                            </x-button>
                        </div>
                        @if ($gate->message)
                            <p class="mt-3 text-xs leading-relaxed text-amber-700">{{ $gate->message }}</p>
                        @endif
                    @elseif ($gate->is(\App\Enums\RegistrationGateState::AlreadyRegistered))
                        <div class="mt-4">
                            <x-button href="{{ $gate->actionUrl }}" variant="secondary" class="w-full">
                                {{ $gate->label }}
                            </x-button>
                        </div>
                        @if ($gate->message)
                            <p class="mt-3 text-xs leading-relaxed {{ $gate->registration?->status === \App\Enums\RegistrationStatus::Rejected ? 'text-danger-600 font-medium' : 'text-ink-600' }}">
                                {{ $gate->message }}
                            </p>
                        @endif
                    @elseif ($gate->is(\App\Enums\RegistrationGateState::NotEligible))
                        <div class="mt-4">
                            <x-button variant="secondary" class="w-full" disabled>
                                {{ $gate->label }}
                            </x-button>
                        </div>
                        @if ($gate->message)
                            <p class="mt-3 text-xs leading-relaxed text-danger-700">{{ $gate->message }}</p>
                        @endif
                        @if ($gate->actionUrl)
                            <a href="{{ $gate->actionUrl }}" class="mt-3 inline-flex items-center gap-1.5 text-xs font-medium text-cobalt-600 hover:text-cobalt-700">
                                Lihat event yang cocok untukmu <x-icon name="arrow-right" :size="14" />
                            </a>
                        @endif
                    @elseif ($gate->is(\App\Enums\RegistrationGateState::NotOpenYet))
                        <div class="mt-4">
                            <x-button variant="secondary" class="w-full" disabled>
                                {{ $gate->label }}
                            </x-button>
                        </div>
                        @if ($gate->message)
                            <p class="mt-3 text-xs leading-relaxed text-ink-500">{{ $gate->message }}</p>
                        @endif
                    @elseif ($gate->is(\App\Enums\RegistrationGateState::RegistrationClosed))
                        <div class="mt-4">
                            <x-button variant="secondary" class="w-full" disabled>
                                {{ $gate->label }}
                            </x-button>
                        </div>
                        @if ($gate->message)
                            <p class="mt-3 text-xs leading-relaxed text-ink-500">{{ $gate->message }}</p>
                        @endif
                    @elseif ($gate->is(\App\Enums\RegistrationGateState::QuotaFull))
                        <div class="mt-4">
                            <x-button variant="secondary" class="w-full" disabled>
                                {{ $gate->label }}
                            </x-button>
                        </div>
                        @if ($gate->message)
                            <p class="mt-3 text-xs leading-relaxed text-ink-500">{{ $gate->message }}</p>
                        @endif
                        @if ($gate->actionUrl)
                            <a href="{{ $gate->actionUrl }}" class="mt-3 inline-flex items-center gap-1.5 text-xs font-medium text-cobalt-600 hover:text-cobalt-700">
                                Lihat event lain yang cocok untukmu <x-icon name="arrow-right" :size="14" />
                            </a>
                        @endif
                    @elseif ($gate->is(\App\Enums\RegistrationGateState::Open))
                        <div class="mt-4">
                            <x-button href="{{ $gate->actionUrl }}" class="w-full">
                                {{ $gate->label }}
                            </x-button>
                        </div>
                    @endif

                    @if ($isPast && ! $gate->is(\App\Enums\RegistrationGateState::EventEnded))
                        <p class="mt-3 flex items-center gap-1.5 text-xs text-ink-500">
                            <x-icon name="clock" :size="14" /> Acara selesai
                        </p>
                    @endif

                    {{-- Bagikan & Kalender Cepat (F-18) --}}
                    <div class="mt-4 border-t border-ink-100 pt-3">
                        <p class="text-xs font-medium text-ink-500">Bagikan acara</p>
                        <div class="mt-2 flex items-center gap-2">
                            <a
                                href="{{ $waShareUrl }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-11 flex-1 items-center justify-center gap-1.5 rounded-control border-[1.5px] border-ink-200 bg-paper px-2.5 py-1.5 text-xs font-medium text-ink-800 transition-colors hover:border-ink-900 hover:text-ink-900"
                                title="Bagikan ke WhatsApp"
                            >
                                <x-icon name="message-circle" :size="15" /> WhatsApp
                            </a>

                            <button
                                type="button"
                                x-on:click="copyUrl()"
                                class="inline-flex min-h-11 flex-1 items-center justify-center gap-1.5 rounded-control border-[1.5px] border-ink-200 bg-paper px-2.5 py-1.5 text-xs font-medium text-ink-800 transition-colors hover:border-ink-900 hover:text-ink-900"
                                title="Salin tautan acara"
                            >
                                <x-icon x-show="!copied" name="copy" :size="15" />
                                <x-icon x-show="copied" x-cloak name="check" :size="15" class="text-mint-600" />
                                <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                            </button>

                            <a
                                href="{{ route('events.calendar', $event->slug) }}"
                                class="inline-flex min-h-11 items-center justify-center rounded-control border-[1.5px] border-ink-200 bg-paper px-2.5 py-1.5 text-xs font-medium text-ink-800 transition-colors hover:border-ink-900 hover:text-ink-900"
                                title="Unduh berkas kalender .ics"
                            >
                                <x-icon name="calendar" :size="15" />
                                <span class="sr-only">Kalender (.ics)</span>
                            </a>
                        </div>
                    </div>

                    <p class="mt-4 border-t border-ink-100 pt-3 text-xs leading-relaxed text-ink-500">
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
                <p class="truncate text-xs text-ink-500">
                    @if ($gate->is(\App\Enums\RegistrationGateState::EventCancelled))
                        <span class="font-medium text-danger-600">Dibatalkan</span>
                    @elseif ($gate->is(\App\Enums\RegistrationGateState::AlreadyRegistered) && $gate->registration)
                        <span class="font-medium text-cobalt-600">{{ $gate->registration->status->label() }}</span>
                    @elseif ($gate->is(\App\Enums\RegistrationGateState::NotEligible))
                        <span class="font-medium text-danger-600">Tidak eligible</span>
                    @else
                        {{ $quotaText }}
                    @endif
                </p>
                <p class="font-display text-lg font-semibold leading-tight tabular">
                    {{ $event->is_paid ? \App\Support\Rupiah::format($event->price) : 'Gratis' }}
                </p>
            </div>

            <div class="ml-auto shrink-0">
                @if ($gate->is(\App\Enums\RegistrationGateState::EventCancelled))
                    @if ($gate->registration)
                        <x-button href="{{ route('tickets.show', $gate->registration->ticket_code) }}" variant="secondary" size="sm">
                            Lihat tiket
                        </x-button>
                    @else
                        <span class="inline-flex min-h-11 items-center rounded-control border-[1.5px] border-danger-500 bg-danger-100 px-3 text-xs font-semibold text-danger-700 sm:min-h-9">
                            Dibatalkan
                        </span>
                    @endif
                @elseif ($gate->is(\App\Enums\RegistrationGateState::EventEnded))
                    @if ($gate->registration)
                        <x-button href="{{ route('tickets.show', $gate->registration->ticket_code) }}" variant="secondary" size="sm">
                            Lihat tiket
                        </x-button>
                    @else
                        <x-button variant="secondary" size="sm" disabled>
                            {{ $gate->label }}
                        </x-button>
                    @endif
                @elseif ($gate->is(\App\Enums\RegistrationGateState::Guest))
                    <x-button href="{{ $gate->actionUrl }}" size="sm">
                        {{ $gate->label }}
                    </x-button>
                @elseif ($gate->is(\App\Enums\RegistrationGateState::UnverifiedEmail))
                    <x-button href="{{ $gate->actionUrl }}" variant="secondary" size="sm">
                        {{ $gate->label }}
                    </x-button>
                @elseif ($gate->is(\App\Enums\RegistrationGateState::IncompleteProfile))
                    <x-button href="{{ $gate->actionUrl }}" variant="secondary" size="sm">
                        {{ $gate->label }}
                    </x-button>
                @elseif ($gate->is(\App\Enums\RegistrationGateState::AlreadyRegistered))
                    <x-button href="{{ $gate->actionUrl }}" variant="secondary" size="sm">
                        {{ $gate->label }}
                    </x-button>
                @elseif ($gate->is(\App\Enums\RegistrationGateState::NotEligible))
                    @if ($gate->actionUrl)
                        <x-button href="{{ $gate->actionUrl }}" variant="secondary" size="sm">
                            Event cocok
                        </x-button>
                    @else
                        <x-button variant="secondary" size="sm" disabled>
                            Tidak eligible
                        </x-button>
                    @endif
                @elseif ($gate->is(\App\Enums\RegistrationGateState::NotOpenYet))
                    <x-button variant="secondary" size="sm" disabled>
                        {{ $gate->label }}
                    </x-button>
                @elseif ($gate->is(\App\Enums\RegistrationGateState::RegistrationClosed))
                    <x-button variant="secondary" size="sm" disabled>
                        {{ $gate->label }}
                    </x-button>
                @elseif ($gate->is(\App\Enums\RegistrationGateState::QuotaFull))
                    @if ($gate->actionUrl)
                        <x-button href="{{ $gate->actionUrl }}" variant="secondary" size="sm">
                            Event lain
                        </x-button>
                    @else
                        <x-button variant="secondary" size="sm" disabled>
                            {{ $gate->label }}
                        </x-button>
                    @endif
                @elseif ($gate->is(\App\Enums\RegistrationGateState::Open))
                    <x-button href="{{ $gate->actionUrl }}" size="sm">
                        {{ $gate->label }}
                    </x-button>
                @endif
            </div>
        </div>
    </div>
@endsection
