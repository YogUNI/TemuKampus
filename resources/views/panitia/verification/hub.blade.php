@extends('layouts.panel')

@section('title', 'Verifikasi Pembayaran — '.$organization->name)
@section('context', $organization->name)

@section('content')
    @php
        $rupiah = \App\Support\Rupiah::format($totalVerifiedAmount);
        $hasFilter = $tab !== 'perlu-tindakan' || $search !== '';
    @endphp

    <div class="mx-auto w-full max-w-[1200px] space-y-6">

        {{-- Kepala Halaman --}}
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <nav aria-label="Breadcrumb" class="mb-1 flex items-center gap-1.5 text-xs text-ink-500">
                    <a href="{{ route('organizer.dashboard') }}" class="transition hover:text-ink-900">Dashboard</a>
                    <span aria-hidden="true">/</span>
                    <span class="font-semibold text-ink-900">Verifikasi</span>
                </nav>
                <h1 class="font-display text-[26px] font-extrabold leading-tight tracking-[-0.03em] text-ink-900 sm:text-[30px]">
                    Verifikasi Pembayaran
                </h1>
                <p class="mt-1 text-[13px] text-ink-500">
                    Daftar acara milik <strong class="font-semibold text-ink-700">{{ $organization->name }}</strong> yang memerlukan peninjauan bukti transfer pendaftar.
                </p>
            </div>

            <a
                href="{{ route('organizer.events.index') }}"
                class="inline-flex h-11 items-center gap-2 rounded-[12px] border-[1.5px] border-ink-300 bg-surface px-4 text-sm font-bold text-ink-800 transition-colors duration-150 hover:border-ink-900 hover:bg-ink-100"
            >
                <x-icon name="calendar" :size="16" />
                Semua acara
            </a>
        </div>

        @if (session('status') || session('success'))
            <div role="status" class="flex items-start gap-2.5 rounded-[12px] border-[1.5px] border-mint-500 bg-mint-50 p-3.5 text-sm font-medium text-mint-900">
                <x-icon name="check" :size="16" class="mt-0.5 shrink-0 text-mint-700" />
                <p>{{ session('status') ?? session('success') }}</p>
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="flex items-start gap-2.5 rounded-[12px] border-[1.5px] border-danger-500 bg-danger-50 p-3.5 text-sm font-medium text-danger-900">
                <x-icon name="circle-x" :size="16" class="mt-0.5 shrink-0 text-danger-700" />
                <p>{{ session('error') }}</p>
            </div>
        @endif

        {{-- Metrik Ringkasan Antrean Verifikasi --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            {{-- Menunggu Verifikasi --}}
            <div class="rounded-[18px] border-[1.5px] {{ $totalPending > 0 ? 'border-signal-500 bg-signal-50/70 shadow-xs' : 'border-ink-200 bg-surface' }} p-5">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-[13px] font-semibold {{ $totalPending > 0 ? 'text-ink-900' : 'text-ink-500' }}">Menunggu verifikasi</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-[10px] {{ $totalPending > 0 ? 'bg-signal-500 text-ink-900 font-bold' : 'bg-ink-100 text-ink-600' }}" aria-hidden="true">
                        <x-icon name="clock" :size="17" />
                    </span>
                </div>
                <p class="mt-3 font-display text-[34px] font-extrabold leading-none tracking-[-0.02em] tabular text-ink-900">{{ $totalPending }}</p>
                <p class="mt-2 text-xs {{ $totalPending > 0 ? 'font-semibold text-ink-900' : 'text-ink-500' }}">
                    {{ $totalPending > 0 ? 'Perlu kamu periksa hari ini' : 'Tidak ada antrean pending' }}
                </p>
            </div>

            {{-- Perlu Revisi --}}
            <div class="rounded-[18px] border-[1.5px] {{ $totalRevisions > 0 ? 'border-amber-400 bg-amber-50/60' : 'border-ink-200 bg-surface' }} p-5">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-[13px] font-semibold text-ink-500">Perlu revisi bukti</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-[10px] bg-amber-100 text-amber-800" aria-hidden="true">
                        <x-icon name="alert-triangle" :size="17" />
                    </span>
                </div>
                <p class="mt-3 font-display text-[34px] font-extrabold leading-none tracking-[-0.02em] tabular text-ink-900">{{ $totalRevisions }}</p>
                <p class="mt-2 text-xs text-ink-500">Menunggu peserta unggah ulang</p>
            </div>

            {{-- Acara Memiliki Antrean --}}
            <div class="rounded-[18px] border-[1.5px] border-ink-200 bg-surface p-5">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-[13px] font-semibold text-ink-500">Acara berantrean</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-[10px] bg-cobalt-50 text-cobalt-600" aria-hidden="true">
                        <x-icon name="calendar-check" :size="17" />
                    </span>
                </div>
                <p class="mt-3 font-display text-[34px] font-extrabold leading-none tracking-[-0.02em] tabular text-ink-900">{{ $eventsWithQueueCount }}</p>
                <p class="mt-2 text-xs text-ink-500">Dari total {{ $totalEventsCount }} acara organisasimu</p>
            </div>

            {{-- Total Uang Terverifikasi --}}
            <div class="rounded-[18px] border-[1.5px] border-ink-200 bg-surface p-5">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-[13px] font-semibold text-ink-500">Total terverifikasi</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-[10px] bg-mint-100 text-mint-700" aria-hidden="true">
                        <x-icon name="wallet" :size="17" />
                    </span>
                </div>
                <p class="mt-3 font-display text-[28px] font-extrabold leading-none tracking-[-0.02em] tabular text-ink-900 sm:text-[30px]">{{ $rupiah }}</p>
                <p class="mt-2 text-xs text-ink-500">Nominal valid masuk ke rekening</p>
            </div>
        </div>

        {{-- Saringan Tab & Pencarian --}}
        <div class="flex flex-col gap-3 border-b border-ink-100 pb-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                {{-- Tabs --}}
                <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Saring acara verifikasi">
                    @php
                        $tabItems = [
                            'perlu-tindakan' => [
                                'label' => 'Perlu Tindakan',
                                'count' => $eventsWithQueueCount,
                                'highlight' => $eventsWithQueueCount > 0,
                            ],
                            'berbayar' => [
                                'label' => 'Acara Berbayar',
                                'count' => $paidEventsCount,
                                'highlight' => false,
                            ],
                            'semua' => [
                                'label' => 'Semua Acara',
                                'count' => $totalEventsCount,
                                'highlight' => false,
                            ],
                        ];
                    @endphp

                    @foreach ($tabItems as $tabKey => $tabInfo)
                        @php
                            $isActive = $tab === $tabKey;
                            $tabUrl = route('organizer.verification.hub', array_filter([
                                'tab' => $tabKey,
                                'q' => $search ?: null,
                            ]));
                        @endphp

                        <a
                            href="{{ $tabUrl }}"
                            role="tab"
                            @if ($isActive) aria-current="page" @endif
                            class="inline-flex h-9 items-center gap-1.5 rounded-full border-[1.5px] px-3.5 text-[13px] font-semibold transition-colors duration-150 {{ $isActive ? 'border-ink-900 bg-ink-900 text-white shadow-xs' : 'border-ink-200 bg-surface text-ink-700 hover:bg-ink-100' }}"
                        >
                            <span>{{ $tabInfo['label'] }}</span>
                            <span class="rounded-full px-1.5 py-0.2 text-[11px] font-bold tabular {{ $isActive ? 'bg-white/20 text-white' : ($tabInfo['highlight'] ? 'bg-signal-500 text-ink-900' : 'bg-ink-100 text-ink-600') }}">
                                {{ $tabInfo['count'] }}
                            </span>
                        </a>
                    @endforeach
                </div>

                {{-- Form Pencarian --}}
                <form method="GET" action="{{ route('organizer.verification.hub') }}" class="flex w-full items-center gap-2 sm:w-auto">
                    <input type="hidden" name="tab" value="{{ $tab }}">
                    <div class="relative w-full sm:w-[260px]">
                        <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-ink-400">
                            <x-icon name="search" :size="15" />
                        </span>
                        <input
                            type="search"
                            name="q"
                            value="{{ $search }}"
                            placeholder="Cari judul acara..."
                            class="h-10 w-full rounded-[12px] border-[1.5px] border-ink-200 bg-surface pl-9 pr-3 text-[13px] font-medium text-ink-900 placeholder:text-ink-400 transition-colors focus:border-ink-900 focus:outline-none focus:ring-2 focus:ring-cobalt-500"
                        >
                    </div>

                    @if ($hasFilter)
                        <a
                            href="{{ route('organizer.verification.hub') }}"
                            class="inline-flex h-10 shrink-0 items-center justify-center gap-1.5 rounded-[12px] border-[1.5px] border-ink-200 bg-surface px-3 text-xs font-bold text-ink-600 transition-colors hover:border-danger-300 hover:bg-danger-50 hover:text-danger-700"
                            title="Reset filter dan pencarian"
                        >
                            <x-icon name="rotate-ccw" :size="13" />
                            <span>Reset</span>
                        </a>
                    @endif
                </form>
            </div>
        </div>

        {{-- Daftar Acara untuk Verifikasi --}}
        @if ($events->isEmpty())
            <div class="rounded-[20px] border-[1.5px] border-dashed border-ink-300 bg-surface px-6 py-14 text-center">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full border-[1.5px] border-mint-500 bg-mint-50 text-mint-600 shadow-xs">
                    <x-icon name="clipboard-check" :size="28" />
                </div>

                @if ($hasFilter)
                    <h3 class="mt-4 font-display text-lg font-extrabold text-ink-900">Tidak ada acara yang cocok</h3>
                    <p class="mt-1 text-sm text-ink-500">Coba kata kunci pencarian lain atau pilih tab "Semua Acara".</p>
                    <a
                        href="{{ route('organizer.verification.hub') }}"
                        class="mt-4 inline-flex h-10 items-center gap-1.5 rounded-[12px] border-[1.5px] border-ink-900 bg-surface px-4 text-xs font-bold text-ink-900 hover:bg-ink-100"
                    >
                        Hapus Semua Filter
                    </a>
                @else
                    <h3 class="mt-4 font-display text-lg font-extrabold text-ink-900">Semua Pembayaran Telah Selesai</h3>
                    <p class="mt-1 max-w-[480px] mx-auto text-sm text-ink-500">
                        Tidak ada antrean bukti transfer yang menunggu tindakan untuk organisasimu saat ini. Kerja bagus!
                    </p>
                    <div class="mt-5 flex flex-wrap items-center justify-center gap-3">
                        <a
                            href="{{ route('organizer.verification.hub', ['tab' => 'semua']) }}"
                            class="inline-flex h-10 items-center gap-2 rounded-[12px] border-[1.5px] border-ink-300 bg-surface px-4 text-xs font-bold text-ink-800 hover:bg-ink-100"
                        >
                            Lihat Semua Acara
                        </a>
                        <a
                            href="{{ route('organizer.dashboard') }}"
                            class="inline-flex h-10 items-center gap-2 rounded-[12px] border-[1.5px] border-ink-900 bg-cobalt-500 px-4 text-xs font-bold text-white shadow-sticker hover:bg-cobalt-600"
                        >
                            Kembali ke Dashboard
                        </a>
                    </div>
                @endif
            </div>
        @else
            <div class="grid gap-4 md:grid-cols-2">
                @foreach ($events as $event)
                    @php
                        $pending = (int) $event->pending_count;
                        $revision = (int) $event->revision_count;
                        $confirmed = (int) $event->confirmed_count;
                        $totalQueue = $pending + $revision;
                        $hasQueue = $totalQueue > 0;
                        $filled = (int) $event->active_registrations_count;
                        $quota = $event->quota;
                        $pct = $quota ? min(100, (int) round($filled / max(1, $quota) * 100)) : 0;
                    @endphp

                    <article class="flex flex-col rounded-[20px] border-[1.5px] {{ $hasQueue ? 'border-ink-900 shadow-sticker bg-surface' : 'border-ink-200 bg-surface hover:border-ink-400' }} transition-all duration-150">
                        <div class="flex gap-4 p-4 sm:p-5">
                            {{-- Thumbnail Poster (4:5) --}}
                            <div
                                class="relative h-[112px] w-[90px] shrink-0 overflow-hidden rounded-[12px] border-[1.5px] border-ink-900 bg-cobalt-500"
                                x-data="{ imgFailed: false }"
                            >
                                @if ($event->poster_path)
                                    <img
                                        src="{{ $event->posterUrl() ?? \Illuminate\Support\Facades\Storage::disk('public')->url($event->poster_path) }}"
                                        alt="{{ $event->posterAlt() }}"
                                        class="h-full w-full object-cover"
                                        loading="lazy"
                                        x-show="!imgFailed"
                                        x-on:error="imgFailed = true"
                                    >
                                    <div x-show="imgFailed" x-cloak class="flex h-full w-full flex-col justify-end bg-cobalt-500 p-2">
                                        <span class="font-display text-[10px] font-extrabold leading-tight text-white/90">
                                            {{ \Illuminate\Support\Str::limit($event->title, 20) }}
                                        </span>
                                    </div>
                                @else
                                    <div class="flex h-full w-full flex-col justify-end bg-cobalt-500 p-2">
                                        <span class="font-display text-[10px] font-extrabold leading-tight text-white/90">
                                            {{ \Illuminate\Support\Str::limit($event->title, 20) }}
                                        </span>
                                    </div>
                                @endif
                            </div>

                            {{-- Informasi Acara & Status Antrean --}}
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-[6px] border border-ink-200 bg-paper px-2 py-0.5 text-[10.5px] font-bold text-ink-700">
                                        {{ $event->category?->name ?? 'Acara' }}
                                    </span>
                                    <span class="rounded-[6px] border border-ink-200 bg-paper px-2 py-0.5 text-[10.5px] font-bold text-ink-700">
                                        {{ $event->format->label() }}
                                    </span>
                                    @if ($event->is_paid)
                                        <span class="rounded-[6px] border border-cobalt-200 bg-cobalt-50 px-2 py-0.5 text-[10.5px] font-bold text-cobalt-800">
                                            Rp {{ number_format($event->price, 0, ',', '.') }}
                                        </span>
                                    @else
                                        <span class="rounded-[6px] border border-mint-200 bg-mint-50 px-2 py-0.5 text-[10.5px] font-bold text-mint-800">
                                            Gratis
                                        </span>
                                    @endif
                                </div>

                                <h2 class="mt-1.5 font-display text-[17px] font-extrabold leading-snug tracking-[-0.01em] text-ink-900">
                                    <a href="{{ route('organizer.verification.index', $event) }}" class="transition-colors hover:text-cobalt-600">
                                        {{ $event->title }}
                                    </a>
                                </h2>

                                <p class="mt-1 text-[12.5px] text-ink-500">
                                    @if ($event->start_at)
                                        {{ $event->start_at->translatedFormat('D, d M Y') }} • {{ $event->start_at->translatedFormat('H.i') }} WIB
                                    @else
                                        Jadwal belum diatur
                                    @endif
                                </p>

                                {{-- Status Antrean Verifikasi --}}
                                <div class="mt-3 flex flex-wrap items-center gap-2">
                                    @if ($pending > 0)
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-signal-500 bg-signal-100 px-2.5 py-0.5 text-[11.5px] font-bold text-signal-900 shadow-2xs">
                                            <x-icon name="clock" :size="13" />
                                            <span>{{ $pending }} Menunggu Verifikasi</span>
                                        </span>
                                    @endif

                                    @if ($revision > 0)
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-400 bg-amber-100 px-2.5 py-0.5 text-[11.5px] font-bold text-amber-900">
                                            <x-icon name="alert-triangle" :size="13" />
                                            <span>{{ $revision }} Perlu Revisi</span>
                                        </span>
                                    @endif

                                    @if (!$hasQueue)
                                        <span class="inline-flex items-center gap-1.5 rounded-full border border-mint-300 bg-mint-50 px-2.5 py-0.5 text-[11.5px] font-bold text-mint-700">
                                            <x-icon name="check-circle" :size="13" />
                                            <span>Semua Bersih ({{ $confirmed }} Terkonfirmasi)</span>
                                        </span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        {{-- Footer Kartu: Progres Kuota & Tombol Aksi --}}
                        <div class="mt-auto flex flex-wrap items-center justify-between gap-3 border-t border-ink-100 bg-paper/50 px-4 py-3 sm:px-5">
                            <div class="flex items-center gap-2 text-xs text-ink-600">
                                <span class="font-bold tabular text-ink-900">{{ $filled }}</span>
                                <span class="text-ink-400">/</span>
                                <span>{{ $quota ?? '∞' }} kursi</span>
                            </div>

                            <div class="flex items-center gap-2">
                                <a
                                    href="{{ route('organizer.registrations.index', $event) }}"
                                    class="inline-flex h-9 items-center gap-1.5 rounded-[10px] border border-ink-200 bg-surface px-3 text-xs font-semibold text-ink-700 transition hover:border-ink-900 hover:bg-ink-100"
                                    title="Daftar seluruh pendaftar acara"
                                >
                                    <x-icon name="users" :size="13" />
                                    <span>Peserta</span>
                                </a>

                                @if ($hasQueue)
                                    <a
                                        href="{{ route('organizer.verification.index', $event) }}"
                                        class="inline-flex h-9 items-center gap-1.5 rounded-[10px] border-[1.5px] border-ink-900 bg-cobalt-600 px-3.5 text-xs font-bold text-white shadow-2xs transition hover:bg-cobalt-700 active:translate-x-0.5 active:translate-y-0.5"
                                    >
                                        <x-icon name="clipboard-check" :size="14" />
                                        <span>Periksa Bukti ({{ $totalQueue }})</span>
                                    </a>
                                @else
                                    <a
                                        href="{{ route('organizer.verification.index', $event) }}"
                                        class="inline-flex h-9 items-center gap-1.5 rounded-[10px] border border-ink-300 bg-surface px-3 text-xs font-semibold text-ink-700 transition hover:border-ink-900 hover:bg-ink-100"
                                    >
                                        <x-icon name="eye" :size="13" />
                                        <span>Lihat Antrean</span>
                                    </a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-6">
                {{ $events->links() }}
            </div>
        @endif
    </div>
@endsection
