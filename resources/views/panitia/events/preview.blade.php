@extends('layouts.app')

@section('full-title', 'Pratinjau: '.$event->title.' — TemuKampus')
@section('description', $event->summary ?: 'Pratinjau detail acara kampus.')

@section('content')
    @php
        $start = $event->start_at;
        $end = $event->end_at;
        $durationHours = $start && $end ? max(1, (int) $start->diffInHours($end)) : null;
        $opensAt = $event->registrationOpensAt();
        $closesAt = $event->registrationClosesAt();

        $tone = [
            ['bg' => 'bg-cobalt-500', 'text' => 'text-white', 'mark' => 'text-white/15'],
            ['bg' => 'bg-ink-900', 'text' => 'text-white', 'mark' => 'text-white/15'],
            ['bg' => 'bg-mint-100', 'text' => 'text-mint-700', 'mark' => 'text-mint-500/30'],
            ['bg' => 'bg-signal-100', 'text' => 'text-ink-900', 'mark' => 'text-signal-500/40'],
        ][$event->id % 4];

        $quotaText = $event->quota === null
            ? 'Tanpa batas'
            : ($event->quota - $activeRegistrationsCount <= 0 ? 'Penuh' : 'Sisa '.max(0, $event->quota - $activeRegistrationsCount).' dari '.$event->quota);

        $passedCount = collect($checklist)->where('passed', true)->count();
        $totalChecklist = count($checklist);
    @endphp

    <div class="mx-auto w-full max-w-[1200px] px-4 pb-28 pt-5 sm:px-6 lg:px-8 lg:pb-16" x-data="{ copySuccess: false }">

        {{-- Panel Kontrol & Banner Pratinjau Panitia --}}
        <div class="mb-6 rounded-card border-[1.5px] border-ink-900 bg-surface p-5 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-ink-100 pb-4">
                <div class="flex items-center gap-3">
                    <a
                        href="{{ route('organizer.events.edit', $event) }}"
                        class="inline-flex min-h-11 items-center gap-1.5 rounded-control border-[1.5px] border-ink-300 bg-surface px-3 py-1.5 text-sm font-semibold text-ink-800 transition hover:bg-ink-50"
                    >
                        <x-icon name="arrow-left" :size="16" />
                        Kembali ke Form Ubah
                    </a>
                    <span class="text-sm text-ink-500">|</span>
                    <span class="text-xs font-semibold uppercase tracking-wider text-ink-500">
                        {{ $organization->name }}
                    </span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    @if ($event->hidden_at !== null)
                        <span class="inline-flex items-center gap-1.5 rounded-badge border border-danger-700 bg-danger-100 px-3 py-1 text-xs font-bold uppercase text-danger-700">
                            <x-icon name="shield-alert" :size="14" />
                            Disembunyikan Superadmin
                        </span>
                    @elseif ($event->isCancelled())
                        <span class="inline-flex items-center gap-1.5 rounded-badge border border-danger-700 bg-danger-100 px-3 py-1 text-xs font-bold uppercase text-danger-700">
                            <x-icon name="ban" :size="14" />
                            Dibatalkan
                        </span>
                    @elseif ($event->isPublished())
                        <span class="inline-flex items-center gap-1.5 rounded-badge border border-mint-700 bg-mint-100 px-3 py-1 text-xs font-bold uppercase text-mint-700">
                            <x-icon name="check" :size="14" />
                            Terbit
                        </span>
                    @else
                        <span class="inline-flex items-center gap-1.5 rounded-badge border border-amber-700 bg-amber-100 px-3 py-1 text-xs font-bold uppercase text-amber-700">
                            <x-icon name="file-text" :size="14" />
                            Draf
                        </span>
                    @endif
                </div>
            </div>

            {{-- Pesan Status / Banner Alasan --}}
            @if (session('status'))
                <div role="status" class="mt-4 flex items-center gap-2 rounded-control border-[1.5px] border-mint-500 bg-mint-50 p-3 text-sm font-medium text-mint-700">
                    <x-icon name="check" :size="16" class="text-mint-600" />
                    <p>{{ session('status') }}</p>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="mt-4 rounded-control border-[1.5px] border-danger-500 bg-danger-100 p-3 text-sm text-danger-700">
                    <p class="flex items-center gap-1.5 font-medium">
                        <x-icon name="triangle-alert" :size="16" />
                        Gagal memproses aksi:
                    </p>
                    <ul class="mt-1 list-disc space-y-0.5 pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($event->hidden_at !== null)
                <div class="mt-4 flex items-start gap-3 rounded-control border-[1.5px] border-danger-500 bg-danger-50 p-4 text-sm text-danger-800">
                    <x-icon name="shield-alert" :size="20" class="mt-0.5 shrink-0 text-danger-600" />
                    <div>
                        <p class="font-bold">Acara ini disembunyikan dari publik oleh Superadmin (BR-15).</p>
                        <p class="mt-1 text-ink-700"><strong>Alasan:</strong> {{ $event->hidden_reason ?: 'Tidak ada alasan yang dicatat.' }}</p>
                        <p class="mt-1 text-xs text-ink-500">Tombol ubah dan publikasikan dinonaktifkan hingga Superadmin menampilkan kembali acara ini.</p>
                    </div>
                </div>
            @elseif ($event->isCancelled())
                <div class="mt-4 flex items-start gap-3 rounded-control border-[1.5px] border-danger-500 bg-danger-50 p-4 text-sm text-danger-800">
                    <x-icon name="ban" :size="20" class="mt-0.5 shrink-0 text-danger-600" />
                    <div>
                        <p class="font-bold">Acara ini telah dibatalkan.</p>
                        <p class="mt-1 text-ink-700"><strong>Alasan pembatalan:</strong> {{ $event->cancellation_reason }}</p>
                        <p class="mt-2 text-xs font-medium text-ink-600">
                            Pengingat Panitia: Urus pengembalian dana peserta secara langsung di luar TemuKampus. Sistem tidak memproses refund otomatis (E-18).
                        </p>
                    </div>
                </div>
            @elseif ($event->isDraft())
                <div class="mt-4 flex items-start gap-3 rounded-control border-[1.5px] border-cobalt-200 bg-cobalt-50 p-4 text-sm text-ink-800">
                    <x-icon name="eye" :size="20" class="mt-0.5 shrink-0 text-cobalt-600" />
                    <div>
                        <p class="font-semibold text-cobalt-900">Pratinjau — belum dipublikasikan</p>
                        <p class="mt-0.5 text-ink-600">
                            Halaman ini adalah pratinjau tampilan acara seperti yang akan dilihat calon peserta. Periksa kelengkapan checklist di bawah sebelum mempublikasikan ke katalog TemuKampus.
                        </p>
                    </div>
                </div>

                {{-- Checklist Kelengkapan Publikasi --}}
                <div class="mt-5 rounded-control border-[1.5px] border-ink-200 bg-paper p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-ink-100 pb-3">
                        <h2 class="font-display text-base font-bold text-ink-900">
                            Checklist Kelengkapan Publikasi
                        </h2>
                        <span class="rounded-badge px-2.5 py-0.5 text-xs font-semibold {{ $canPublish ? 'bg-mint-100 text-mint-800 border border-mint-700' : 'bg-amber-100 text-amber-800 border border-amber-700' }}">
                            {{ $passedCount }} dari {{ $totalChecklist }} syarat terpenuhi
                        </span>
                    </div>

                    <ul class="mt-3 divide-y divide-ink-100">
                        @foreach ($checklist as $item)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-2.5 text-sm">
                                <div class="flex items-start gap-2.5">
                                    @if ($item['passed'])
                                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-mint-500 text-white">
                                            <x-icon name="check" :size="12" />
                                        </span>
                                        <div>
                                            <span class="font-medium text-ink-800">{{ $item['label'] }}</span>
                                            <span class="ml-1.5 text-xs text-ink-400">({{ $item['step_name'] }})</span>
                                        </div>
                                    @else
                                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-danger-500 text-white">
                                            <x-icon name="x" :size="12" />
                                        </span>
                                        <div>
                                            <span class="font-medium text-danger-700">{{ $item['label'] }}</span>
                                            <span class="ml-1.5 text-xs text-ink-400">({{ $item['step_name'] }})</span>
                                            @if ($item['message'])
                                                <p class="mt-0.5 text-xs text-danger-600">{{ $item['message'] }}</p>
                                            @endif
                                        </div>
                                    @endif
                                </div>

                                @if (! $item['passed'])
                                    <a
                                        href="{{ route('organizer.events.edit', $event) }}?step={{ $item['step'] - 1 }}"
                                        class="text-xs font-semibold text-cobalt-600 hover:text-cobalt-700 hover:underline"
                                    >
                                        Lengkapi di Langkah {{ $item['step'] }} &rarr;
                                    </a>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    {{-- Tombol Aksi Publikasi & Hapus Draf --}}
                    <div class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-ink-100 pt-4">
                        @can('delete', $event)
                            <button
                                type="button"
                                x-on:click="$dispatch('open-modal', 'modal-hapus-draf')"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-control px-3 py-2 text-sm font-semibold text-danger-600 hover:bg-danger-50 hover:text-danger-700"
                            >
                                <x-icon name="trash" :size="16" />
                                Hapus Draf
                            </button>
                        @endcan

                        <div class="ml-auto flex items-center gap-3">
                            @if (! $canPublish)
                                <span class="text-xs text-ink-500">Lengkapi semua checklist di atas untuk menerbitkan acara.</span>
                            @endif

                            <form method="POST" action="{{ route('organizer.events.publish', $event) }}">
                                @csrf
                                <x-button
                                    type="submit"
                                    :disabled="! $canPublish"
                                    class="{{ ! $canPublish ? 'opacity-50 cursor-not-allowed' : '' }}"
                                >
                                    <x-icon name="upload" :size="16" />
                                    Publikasikan Acara
                                </x-button>
                            </form>
                        </div>
                    </div>
                </div>
            @elseif ($event->isPublished())
                {{-- Panel Bagikan & Aksi Acara Terbit --}}
                <div class="mt-4 rounded-control border-[1.5px] border-mint-200 bg-mint-50/60 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <p class="font-semibold text-mint-900">Acara ini sedang aktif dan dipublikasikan.</p>
                            <p class="text-xs text-ink-600">Calon peserta dapat melihat acara ini di katalog TemuKampus dan melakukan pendaftaran.</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            {{-- Daftar Peserta (F-25) --}}
                            <a
                                href="{{ route('organizer.registrations.index', $event) }}"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-control border-[1.5px] border-ink-900 bg-ink-900 px-3.5 py-1.5 text-sm font-semibold text-white shadow-sticker transition hover:bg-ink-800"
                            >
                                <x-icon name="users" :size="16" />
                                <span>Daftar Peserta ({{ $activeRegistrationsCount }})</span>
                            </a>

                            {{-- Salin Link --}}
                            <button
                                type="button"
                                x-on:click="
                                    navigator.clipboard.writeText('{{ route('events.show', $event->slug) }}');
                                    copySuccess = true;
                                    setTimeout(() => copySuccess = false, 2500);
                                "
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-control border-[1.5px] border-ink-300 bg-surface px-3.5 py-1.5 text-sm font-semibold text-ink-800 transition hover:bg-ink-50"
                            >
                                <x-icon name="link" :size="16" />
                                <span x-text="copySuccess ? 'Link Disalin!' : 'Salin Link'">Salin Link</span>
                            </button>

                            {{-- Bagikan ke WhatsApp --}}
                            <a
                                href="https://wa.me/?text={{ urlencode('Hai! Ada acara kampus seru: '.$event->title.' diselenggarakan oleh '.$organization->name.'. Yuk daftar di TemuKampus: '.route('events.show', $event->slug)) }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex min-h-11 items-center gap-1.5 rounded-control border-[1.5px] border-mint-600 bg-mint-500 px-3.5 py-1.5 text-sm font-semibold text-white transition hover:bg-mint-600"
                            >
                                <x-icon name="message-circle" :size="16" />
                                Bagikan ke WhatsApp
                            </a>

                            {{-- Batal Publikasi --}}
                            @can('unpublish', $event)
                                <button
                                    type="button"
                                    x-on:click="$dispatch('open-modal', 'modal-batal-publikasi')"
                                    class="inline-flex min-h-11 items-center gap-1.5 rounded-control border-[1.5px] border-ink-300 bg-surface px-3 py-1.5 text-sm font-semibold text-ink-700 transition hover:bg-ink-50"
                                >
                                    <x-icon name="undo" :size="16" />
                                    Batal Publikasi
                                </button>
                            @else
                                <button
                                    type="button"
                                    disabled
                                    title="{{ $event->hidden_at !== null
                                        ? 'Acara disembunyikan Superadmin sehingga tidak bisa diubah statusnya.'
                                        : 'Acara tidak dapat dikembalikan ke draf karena sudah ada pendaftaran aktif (BR-28).' }}"
                                    class="inline-flex min-h-11 cursor-not-allowed items-center gap-1.5 rounded-control border-[1.5px] border-ink-200 bg-surface px-3 py-1.5 text-sm font-semibold text-ink-400 opacity-60"
                                >
                                    <x-icon name="undo" :size="16" />
                                    Batal Publikasi
                                </button>
                            @endcan

                            {{-- Batalkan Acara --}}
                            @can('cancel', $event)
                                <button
                                    type="button"
                                    x-on:click="$dispatch('open-modal', 'modal-batalkan-acara')"
                                    class="inline-flex min-h-11 items-center gap-1.5 rounded-control border-[1.5px] border-danger-500 bg-surface px-3 py-1.5 text-sm font-semibold text-danger-700 transition hover:bg-danger-50"
                                >
                                    <x-icon name="ban" :size="16" />
                                    Batalkan Acara
                                </button>
                            @endcan
                        </div>
                    </div>
                </div>
            @endif
        </div>

        {{-- Tampilan Detail Acara (Persis Seperti Halaman Publik events.show) --}}
        <div class="grid gap-10 lg:grid-cols-[minmax(0,1fr)_22rem] lg:gap-12">

            <div class="min-w-0">
                <h1 class="font-display text-3xl leading-tight tracking-tight sm:text-4xl">
                    {{ $event->title }}
                </h1>

                <div class="mt-4 flex flex-wrap items-center gap-3">
                    <span class="flex min-h-11 items-center gap-2.5">
                        <span class="flex h-10 w-10 items-center justify-center rounded-[10px] bg-ink-900 font-display text-sm font-bold text-white">
                            {{ $organization->initials() }}
                        </span>
                        <span class="text-sm font-medium text-ink-800">
                            {{ $organization->name }}
                        </span>
                    </span>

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

                    @if ($event->quota !== null && $event->quota - $activeRegistrationsCount <= 0)
                        <x-badge tone="danger">Penuh</x-badge>
                    @elseif ($event->quota !== null && $event->quota - $activeRegistrationsCount <= 10)
                        <x-badge tone="signal">Sisa {{ max(0, $event->quota - $activeRegistrationsCount) }}</x-badge>
                    @endif
                </div>

                {{-- Poster --}}
                <div class="mt-6 max-w-md">
                    @if ($posterUrl)
                        <div class="block w-full overflow-hidden rounded-card border-[1.5px] border-ink-900">
                            <img src="{{ $posterUrl }}" alt="Poster {{ $event->title }}" class="aspect-[4/5] w-full object-cover">
                        </div>
                    @else
                        <div class="relative flex aspect-[4/5] w-full items-center justify-center overflow-hidden rounded-card border-[1.5px] border-ink-900 {{ $tone['bg'] }}">
                            <span class="font-display text-6xl font-bold tracking-tight {{ $tone['text'] }}">
                                {{ $organization->initials() }}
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

                        @if ($event->online_url)
                            <dd class="mt-2 text-xs text-ink-600 font-mono break-all bg-ink-50 p-1.5 rounded">
                                Tautan online: {{ $event->online_url }}
                            </dd>
                        @endif
                    </div>

                    <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4">
                        <dt class="flex items-center gap-2 text-sm text-ink-500">
                            <x-icon name="users" :size="16" /> Kuota
                        </dt>
                        <dd class="mt-1.5 text-sm font-medium text-ink-900">{{ $quotaText }}</dd>
                        @if ($event->quota && $event->quota > 0)
                            <dd class="mt-2">
                                <span class="block h-1.5 w-full overflow-hidden rounded-chip bg-ink-100">
                                    <span
                                        class="block h-full rounded-chip bg-cobalt-500"
                                        style="width: {{ (int) round(min(100, ($activeRegistrationsCount / $event->quota) * 100)) }}%"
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
                                {{ $opensAt->translatedFormat('j M') }} – {{ $closesAt->translatedFormat('j M Y, H.i') }} WIB
                            @elseif ($closesAt)
                                Ditutup {{ $closesAt->translatedFormat('j M Y, H.i') }} WIB
                            @else
                                Sesuai jadwal acara
                            @endif
                        </dd>
                    </div>
                </dl>

                {{-- Sasaran Peserta --}}
                <div class="mt-6 rounded-card border-[1.5px] border-ink-200 bg-surface p-5">
                    <h2 class="flex items-center gap-2 font-display text-base font-bold text-ink-900">
                        <x-icon name="users" :size="18" class="text-cobalt-600" />
                        Sasaran & Syarat Peserta
                    </h2>
                    <p class="mt-2 text-sm leading-relaxed text-ink-700">{{ $eligibility }}</p>
                </div>

                {{-- Deskripsi Acara --}}
                <div class="mt-8 rounded-card border-[1.5px] border-ink-200 bg-surface p-6">
                    <h2 class="font-display text-xl font-bold text-ink-900">Deskripsi Acara</h2>
                    <div class="prose prose-ink mt-4 max-w-none text-ink-800">
                        @if ($event->description)
                            {!! \Illuminate\Support\Str::markdown($event->description, ['html_input' => 'strip']) !!}
                        @else
                            <p class="italic text-ink-400">Belum ada deskripsi.</p>
                        @endif
                    </div>
                </div>

                {{-- Profil Penyelenggara --}}
                <div class="mt-8 rounded-card border-[1.5px] border-ink-200 bg-surface p-6">
                    <div class="flex items-center gap-3">
                        <span class="flex h-12 w-12 items-center justify-center rounded-[12px] bg-ink-900 font-display text-base font-bold text-white">
                            {{ $organization->initials() }}
                        </span>
                        <div>
                            <h2 class="font-display text-base font-bold text-ink-900">{{ $organization->name }}</h2>
                            <p class="text-xs text-ink-500">{{ $organization->type->label() }}</p>
                        </div>
                    </div>
                    @if ($organization->description)
                        <p class="mt-3 text-sm text-ink-700">{{ $organization->description }}</p>
                    @endif
                </div>
            </div>

            {{-- Kolom Kanan: Status Pendaftaran & Panel Panitia --}}
            <aside class="space-y-6 lg:sticky lg:top-6 lg:self-start">
                <div class="rounded-card border-[1.5px] border-ink-900 bg-surface p-5 shadow-sm">
                    <h3 class="font-display text-lg font-bold text-ink-900">Status Pendaftaran</h3>
                    <p class="mt-1 text-xs text-ink-500">Ringkasan pendaftar untuk panitia pelaksana.</p>

                    <dl class="mt-4 space-y-3 border-t border-ink-100 pt-3 text-sm">
                        <div class="flex items-center justify-between">
                            <dt class="text-ink-600">Pendaftar Aktif</dt>
                            <dd class="font-bold text-ink-900">{{ $activeRegistrationsCount }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-ink-600">Total Kuota</dt>
                            <dd class="font-bold text-ink-900">{{ $event->quota ?? 'Tanpa Batas' }}</dd>
                        </div>
                        <div class="flex items-center justify-between">
                            <dt class="text-ink-600">Harga Tiket</dt>
                            <dd class="font-bold text-ink-900">
                                {{ $event->is_paid ? \App\Support\Rupiah::format($event->price) : 'Gratis' }}
                            </dd>
                        </div>
                    </dl>

                    @can('update', $event)
                        <div class="mt-6 border-t border-ink-100 pt-4">
                            <a
                                href="{{ route('organizer.events.edit', $event) }}"
                                class="flex min-h-11 w-full items-center justify-center gap-2 rounded-control border-[1.5px] border-ink-900 bg-surface px-4 py-2 text-sm font-semibold text-ink-900 transition hover:bg-ink-50"
                            >
                                <x-icon name="pencil" :size="16" />
                                Ubah Pengaturan Acara
                            </a>
                        </div>
                    @endcan
                </div>
            </aside>
        </div>

        {{-- Modal Batal Publikasi (BR-28) --}}
        <x-modal name="modal-batal-publikasi" title="Batal Publikasi Acara?">
            <div class="space-y-4">
                <p class="text-sm text-ink-700">
                    Acara akan dikembalikan ke status draf dan ditarik dari katalog TemuKampus.
                </p>
                <div class="rounded-control bg-amber-50 border border-amber-200 p-3 text-xs text-amber-800">
                    Sesuai aturan BR-28, aksi ini hanya dapat dilakukan jika belum ada pendaftaran aktif.
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-batal-publikasi')">
                        Kembali
                    </x-button>
                    <form method="POST" action="{{ route('organizer.events.unpublish', $event) }}">
                        @csrf
                        <x-button type="submit" variant="primary">
                            Ya, Kembalikan ke Draf
                        </x-button>
                    </form>
                </div>
            </div>
        </x-modal>

        {{-- Modal Batalkan Acara (F-14, BR-12, BR-15) --}}
        <x-modal name="modal-batalkan-acara" title="Batalkan Acara?">
            <form method="POST" action="{{ route('organizer.events.cancel', $event) }}" class="space-y-4">
                @csrf
                <p class="text-sm text-ink-700">
                    Pembatalan acara bersifat permanen. Seluruh pendaftar aktif akan menerima email pemberitahuan mengenai pembatalan ini.
                </p>

                <div>
                    <label for="cancellation_reason" class="block text-sm font-medium text-ink-900">
                        Alasan Pembatalan <span class="text-danger-600">*</span>
                    </label>
                    <textarea
                        id="cancellation_reason"
                        name="cancellation_reason"
                        rows="3"
                        required
                        minlength="10"
                        maxlength="500"
                        placeholder="Contoh: Acara dibatalkan karena narasumber berhalangan hadir dan kendala teknis ruangan."
                        class="mt-1.5 block w-full rounded-control border-[1.5px] border-ink-300 bg-surface p-2.5 text-sm text-ink-900 focus:border-cobalt-500 focus:outline-none"
                    >{{ old('cancellation_reason') }}</textarea>
                    <p class="mt-1 text-xs text-ink-500">Minimal 10 karakter, maksimal 500 karakter.</p>
                </div>

                <div class="rounded-control bg-danger-50 border border-danger-200 p-3 text-xs text-danger-800">
                    <p class="font-semibold">Catatan Pengembalian Dana:</p>
                    <p class="mt-0.5">
                        TemuKampus tidak melakukan pengembalian dana otomatis. Panitia bertanggung jawab mengurus refund kepada peserta di luar sistem.
                    </p>
                </div>

                <div class="flex items-center justify-end gap-2 pt-2">
                    <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-batalkan-acara')">
                        Kembali
                    </x-button>
                    <x-button type="submit" variant="danger">
                        Ya, Batalkan Acara Ini
                    </x-button>
                </div>
            </form>
        </x-modal>

        {{-- Modal Hapus Draf (FR-EVT-008) --}}
        <x-modal name="modal-hapus-draf" title="Hapus Draf Acara?">
            <div class="space-y-4">
                <p class="text-sm text-ink-700">
                    Apakah kamu yakin ingin menghapus draf acara <strong>{{ $event->title }}</strong>?
                </p>
                <div class="rounded-control bg-danger-50 border border-danger-200 p-3 text-xs text-danger-800">
                    Seluruh berkas poster dan QRIS terkait akan dihapus secara permanen dari server.
                </div>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <x-button type="button" variant="secondary" x-on:click="$dispatch('close-modal', 'modal-hapus-draf')">
                        Batal
                    </x-button>
                    <form method="POST" action="{{ route('organizer.events.destroy', $event) }}">
                        @csrf
                        @method('DELETE')
                        <x-button type="submit" variant="danger">
                            Ya, Hapus Draf
                        </x-button>
                    </form>
                </div>
            </div>
        </x-modal>

    </div>
@endsection
