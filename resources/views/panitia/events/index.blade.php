@extends('layouts.panel')

@section('title', 'Acara Saya — '.$organization->name)
@section('context', $organization->name)

@section('content')
    <div class="mx-auto w-full max-w-[1200px] space-y-6">

        {{-- Header Halaman --}}
        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-ink-100 pb-4">
            <div>
                <h1 class="font-display text-2xl font-bold tracking-tight text-ink-900 sm:text-3xl">
                    Acara Saya
                </h1>
                <p class="mt-1 text-sm text-ink-600">
                    Kelola seluruh acara yang diselenggarakan oleh <strong>{{ $organization->name }}</strong>.
                </p>
            </div>

            <a
                href="{{ route('panitia.events.create') }}"
                class="inline-flex min-h-11 items-center gap-2 rounded-control bg-cobalt-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-cobalt-600 focus:outline-none focus:ring-2 focus:ring-cobalt-500 focus:ring-offset-2"
            >
                <x-icon name="plus" :size="16" />
                Buat Acara Baru
            </a>
        </div>

        {{-- Pesan Status / Notifikasi --}}
        @if (session('status'))
            <div role="status" class="flex items-center gap-2 rounded-control border-[1.5px] border-mint-500 bg-mint-50 p-4 text-sm font-medium text-mint-700">
                <x-icon name="check" :size="18" class="text-mint-600" />
                <p>{{ session('status') }}</p>
            </div>
        @endif

        {{-- Tab Filter Status Cepat (F-24) --}}
        <div class="flex flex-wrap items-center gap-2 border-b border-ink-100 pb-2">
            @php
                $statusTabs = [
                    'semua' => ['label' => 'Semua Acara', 'count' => $counts['total']],
                    'published' => ['label' => 'Terbit', 'count' => $counts['published']],
                    'draft' => ['label' => 'Draf', 'count' => $counts['draft']],
                    'cancelled' => ['label' => 'Dibatalkan', 'count' => $counts['cancelled']],
                ];

                if ($counts['hidden'] > 0) {
                    $statusTabs['hidden'] = ['label' => 'Disembunyikan', 'count' => $counts['hidden']];
                }
            @endphp

            @foreach ($statusTabs as $tabKey => $tabData)
                @php
                    $isActive = $status === $tabKey;
                    $url = route('organizer.events.index', array_filter([
                        'status' => $tabKey === 'semua' ? null : $tabKey,
                        'q' => $search ?: null,
                        'format' => $format !== 'semua' ? $format : null,
                    ]));
                @endphp
                <a
                    href="{{ $url }}"
                    class="inline-flex min-h-11 items-center gap-2 rounded-control px-3.5 py-1.5 text-xs font-semibold transition {{ $isActive ? 'bg-ink-900 text-white shadow-sticker' : 'border border-ink-200 bg-surface text-ink-700 hover:bg-ink-100' }}"
                >
                    <span>{{ $tabData['label'] }}</span>
                    <span class="rounded-chip px-1.5 py-0.2 text-[11px] {{ $isActive ? 'bg-white/20 text-white' : 'bg-ink-100 text-ink-600' }}">
                        {{ $tabData['count'] }}
                    </span>
                </a>
            @endforeach
        </div>

        {{-- Toolbar Pencarian dan Filter Format --}}
        <form method="GET" action="{{ route('organizer.events.index') }}" class="flex flex-wrap items-center gap-3">
            @if ($status !== 'semua')
                <input type="hidden" name="status" value="{{ $status }}">
            @endif

            {{-- Input Pencarian Judul --}}
            <div class="relative min-w-[240px] flex-1">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-ink-400">
                    <x-icon name="search" :size="16" />
                </span>
                <input
                    type="search"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari judul acara..."
                    aria-label="Cari judul acara"
                    class="min-h-11 w-full rounded-control border-[1.5px] border-ink-300 bg-surface pl-9 pr-3 text-sm text-ink-900 placeholder:text-ink-400 focus:border-cobalt-500 focus:outline-none"
                >
            </div>

            {{-- Filter Format --}}
            <div class="w-full sm:w-auto">
                <select
                    name="format"
                    aria-label="Filter format pelaksanaan"
                    class="min-h-11 w-full rounded-control border-[1.5px] border-ink-300 bg-surface px-3 py-2 text-sm text-ink-800 focus:border-cobalt-500 focus:outline-none sm:w-44"
                >
                    <option value="semua" @selected($format === 'semua')>Semua Format</option>
                    <option value="offline" @selected($format === 'offline')>Tatap Muka (Offline)</option>
                    <option value="online" @selected($format === 'online')>Daring (Online)</option>
                    <option value="hybrid" @selected($format === 'hybrid')>Hibrida (Hybrid)</option>
                </select>
            </div>

            {{-- Tombol Terapkan --}}
            <x-button type="submit" variant="secondary" size="md">
                Terapkan
            </x-button>

            {{-- Tombol Reset bila ada filter aktif --}}
            @if ($search !== '' || $status !== 'semua' || $format !== 'semua')
                <a
                    href="{{ route('organizer.events.index') }}"
                    class="inline-flex min-h-11 items-center gap-1.5 px-3 py-2 text-xs font-semibold text-ink-600 hover:text-danger-600 hover:underline"
                >
                    <x-icon name="x" :size="14" />
                    Reset Filter
                </a>
            @endif
        </form>

        {{-- Tabel / Daftar Kartu Acara --}}
        @if ($events->isEmpty())
            <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-10">
                @if ($search !== '' || $status !== 'semua' || $format !== 'semua')
                    <x-empty-state
                        title="Tidak ada acara yang cocok"
                        body="Coba ubah kata kunci pencarian atau bersihkan filter untuk menampilkan acara lainnya."
                    >
                        <x-slot:action>
                            <a
                                href="{{ route('organizer.events.index') }}"
                                class="inline-flex min-h-11 items-center gap-2 rounded-control border-[1.5px] border-ink-300 bg-surface px-4 py-2 text-sm font-semibold text-ink-800 transition hover:bg-ink-100"
                            >
                                <x-icon name="rotate-ccw" :size="16" />
                                Hapus Semua Filter
                            </a>
                        </x-slot:action>
                    </x-empty-state>
                @else
                    <x-empty-state
                        title="Belum ada event"
                        body="Buat event pertama organisasimu agar mahasiswa dapat mendaftar dan mengikuti kegiatan."
                    >
                        <x-slot:action>
                            <a
                                href="{{ route('panitia.events.create') }}"
                                class="inline-flex min-h-11 items-center gap-2 rounded-control bg-cobalt-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-cobalt-600"
                            >
                                <x-icon name="plus" :size="16" />
                                Buat Acara Pertama
                            </a>
                        </x-slot:action>
                    </x-empty-state>
                @endif
            </div>
        @else
            <x-table
                :columns="[
                    'Acara',
                    'Status',
                    'Jadwal',
                    'Kuota Terpakai',
                    'Menunggu Verifikasi',
                    ['label' => 'Aksi', 'align' => 'right'],
                ]"
                caption="Daftar acara organisasi"
            >
                @foreach ($events as $event)
                    @php
                        $quotaText = $event->quota === null
                            ? $event->active_registrations_count.' (Tanpa Batas)'
                            : $event->active_registrations_count.' / '.$event->quota;
                        $pct = $event->quota ? min(100, (int) round(($event->active_registrations_count / $event->quota) * 100)) : 0;
                    @endphp
                    <tr class="transition hover:bg-ink-50/50">
                        {{-- Acara --}}
                        <x-td label="Acara">
                            <div>
                                <a
                                    href="{{ route('organizer.events.preview', $event) }}"
                                    class="font-semibold text-ink-900 hover:text-cobalt-600 hover:underline"
                                >
                                    {{ $event->title }}
                                </a>
                                <div class="mt-1 flex flex-wrap items-center gap-2 text-xs text-ink-500">
                                    @if ($event->category)
                                        <span>{{ $event->category->name }}</span>
                                        <span>&bull;</span>
                                    @endif
                                    <span>{{ $event->format->label() }}</span>
                                    <span>&bull;</span>
                                    <span>{{ $event->is_paid ? \App\Support\Rupiah::format($event->price) : 'Gratis' }}</span>
                                </div>
                                @if ($event->hidden_at !== null)
                                    <p class="mt-1 text-xs text-danger-700">
                                        <strong>Disembunyikan:</strong> {{ $event->hidden_reason ?: 'Alasan belum dicatat.' }}
                                    </p>
                                @endif
                            </div>
                        </x-td>

                        {{-- Status --}}
                        <x-td label="Status">
                            @if ($event->hidden_at !== null)
                                <span class="inline-flex items-center gap-1.5 rounded-badge border border-danger-700 bg-danger-100 px-2 py-0.5 text-xs font-semibold text-danger-700">
                                    <x-icon name="shield-alert" :size="12" />
                                    Disembunyikan
                                </span>
                            @elseif ($event->isCancelled())
                                <span class="inline-flex items-center gap-1.5 rounded-badge border border-danger-700 bg-danger-100 px-2 py-0.5 text-xs font-semibold text-danger-700">
                                    <x-icon name="ban" :size="12" />
                                    Dibatalkan
                                </span>
                            @elseif ($event->isPublished())
                                <span class="inline-flex items-center gap-1.5 rounded-badge border border-mint-700 bg-mint-100 px-2 py-0.5 text-xs font-semibold text-mint-700">
                                    <x-icon name="check" :size="12" />
                                    Terbit
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 rounded-badge border border-amber-700 bg-amber-100 px-2 py-0.5 text-xs font-semibold text-amber-700">
                                    <x-icon name="file-text" :size="12" />
                                    Draf
                                </span>
                            @endif
                        </x-td>

                        {{-- Jadwal --}}
                        <x-td label="Jadwal">
                            <div class="text-xs">
                                <p class="font-medium text-ink-900">
                                    {{ $event->start_at ? $event->start_at->translatedFormat('d M Y') : 'Belum diatur' }}
                                </p>
                                @if ($event->start_at)
                                    <p class="text-ink-500">{{ $event->start_at->translatedFormat('H.i') }} WIB</p>
                                @endif
                            </div>
                        </x-td>

                        {{-- Kuota Terpakai --}}
                        <x-td label="Kuota Terpakai">
                            <div class="w-full max-w-[140px] text-xs">
                                <p class="font-semibold tabular text-ink-800">{{ $quotaText }}</p>
                                @if ($event->quota)
                                    <div class="mt-1 h-1.5 w-full overflow-hidden rounded-full bg-ink-100">
                                        <div
                                            class="h-full rounded-full {{ $pct >= 100 ? 'bg-danger-500' : ($pct >= 80 ? 'bg-signal-500' : 'bg-cobalt-500') }}"
                                            style="width: {{ $pct }}%"
                                        ></div>
                                    </div>
                                @endif
                            </div>
                        </x-td>

                        {{-- Menunggu Verifikasi --}}
                        <x-td label="Menunggu Verifikasi">
                            @if ($event->pending_verification_count > 0)
                                <span class="inline-flex items-center gap-1.5 rounded-badge border border-amber-700 bg-amber-100 px-2 py-0.5 text-xs font-bold text-amber-800">
                                    <x-icon name="clock" :size="12" />
                                    {{ $event->pending_verification_count }} bukti
                                </span>
                            @else
                                <span class="text-xs text-ink-400">0</span>
                            @endif
                        </x-td>

                        {{-- Aksi Cepat --}}
                        <x-td label="Aksi" align="right">
                            <div class="flex items-center justify-end gap-1.5">
                                <a
                                    href="{{ route('organizer.events.preview', $event) }}"
                                    class="inline-flex min-h-11 items-center gap-1 rounded-control border-[1.5px] border-ink-300 bg-surface px-2.5 py-1 text-xs font-semibold text-ink-800 transition hover:bg-ink-100"
                                    title="Pratinjau / Kelola"
                                >
                                    <x-icon name="eye" :size="14" />
                                    Lihat
                                </a>

                                <a
                                    href="{{ route('organizer.registrations.index', $event) }}"
                                    class="inline-flex min-h-11 items-center gap-1 rounded-control border-[1.5px] border-ink-300 bg-surface px-2.5 py-1 text-xs font-semibold text-ink-800 transition hover:bg-ink-100"
                                    title="Daftar Peserta Acara"
                                >
                                    <x-icon name="users" :size="14" />
                                    Peserta
                                </a>

                                <a
                                    href="{{ route('organizer.events.edit', $event) }}"
                                    class="inline-flex min-h-11 items-center gap-1 rounded-control border-[1.5px] border-ink-300 bg-surface px-2.5 py-1 text-xs font-semibold text-ink-800 transition hover:bg-ink-100"
                                    title="Ubah Pengaturan Acara"
                                >
                                    <x-icon name="pencil" :size="14" />
                                    Ubah
                                </a>
                            </div>
                        </x-td>
                    </tr>
                @endforeach
            </x-table>

            {{-- Paginasi --}}
            <div class="mt-4">
                {{ $events->links() }}
            </div>
        @endif

    </div>
@endsection

