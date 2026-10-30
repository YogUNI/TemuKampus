@extends('layouts.panel')

@section('title', 'Ringkasan — '.$organization->name)
@section('context', $organization->name)

@section('content')
    <div class="mx-auto w-full max-w-[1200px] space-y-8">

        {{-- Header Organisasi & Switcher --}}
        <div class="flex flex-wrap items-center justify-between gap-4 rounded-card border-[1.5px] border-ink-900 bg-surface p-5 shadow-sm">
            <div class="flex items-center gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-[12px] bg-ink-900 font-display text-base font-bold text-white shadow-sticker">
                    {{ $organization->initials() }}
                </span>
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="font-display text-xl font-bold tracking-tight text-ink-900 sm:text-2xl">
                            {{ $organization->name }}
                        </h1>
                        <span class="inline-flex items-center rounded-badge border border-ink-300 bg-ink-50 px-2 py-0.5 text-xs font-semibold text-ink-700">
                            {{ $organization->type->label() }}
                        </span>
                    </div>
                    <p class="mt-0.5 text-xs text-ink-500">
                        Kelola acara, verifikasi pendaftaran peserta, dan pantau aktivitas kepanitiaan.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                {{-- Pemilih Organisasi Aktif (FR-ORG-009) jika user anggota > 1 organisasi --}}
                @if ($userOrganizations->count() > 1)
                    <form method="POST" action="{{ route('organizer.switch') }}" class="flex items-center gap-1.5">
                        @csrf
                        <label for="organization_id" class="sr-only">Pilih Organisasi Aktif</label>
                        <select
                            id="organization_id"
                            name="organization_id"
                            onchange="this.form.submit()"
                            class="min-h-11 rounded-control border-[1.5px] border-ink-300 bg-surface px-3 py-1.5 text-xs font-semibold text-ink-800 transition focus:border-cobalt-500 focus:outline-none"
                        >
                            @foreach ($userOrganizations as $org)
                                <option value="{{ $org->id }}" @selected($org->id === $organization->id)>
                                    {{ $org->name }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                @endif

                <a
                    href="{{ route('panitia.events.create') }}"
                    class="inline-flex min-h-11 items-center gap-2 rounded-control bg-cobalt-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-cobalt-600 focus:outline-none focus:ring-2 focus:ring-cobalt-500 focus:ring-offset-2"
                >
                    <x-icon name="plus" :size="16" />
                    Buat Acara Baru
                </a>
            </div>
        </div>

        {{-- Pesan Status / Notifikasi --}}
        @if (session('status'))
            <div role="status" class="flex items-center gap-2 rounded-control border-[1.5px] border-mint-500 bg-mint-50 p-4 text-sm font-medium text-mint-700">
                <x-icon name="check" :size="18" class="text-mint-600" />
                <p>{{ session('status') }}</p>
            </div>
        @endif

        {{-- Kartu Ringkasan Statistik (F-24) --}}
        <div>
            <h2 class="sr-only">Statistik Organisasi</h2>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                <x-stat
                    label="Acara Aktif"
                    :value="$activeEventsCount"
                    hint="Sedang berlangsung atau mendatang"
                    icon="calendar"
                    tone="highlight"
                />

                <x-stat
                    label="Total Pendaftar"
                    :value="$totalRegistrationsCount"
                    hint="Pendaftar aktif seluruh acara"
                    icon="users"
                />

                <x-stat
                    label="Menunggu Verifikasi"
                    :value="$pendingVerificationCount"
                    hint="Perlu tindakan periksa bukti"
                    icon="clock"
                    :tone="$pendingVerificationCount > 0 ? 'highlight' : 'default'"
                />

                <x-stat
                    label="Terkonfirmasi"
                    :value="$confirmedRegistrationsCount"
                    hint="Peserta sah bertiket"
                    icon="check"
                />

                <x-stat
                    label="Transfer Terverifikasi"
                    :value="\App\Support\Rupiah::format($totalVerifiedAmount)"
                    hint="Nilai nominal tercatat di sistem dari pendaftaran yang disetujui, bukan saldo rekening bank."
                    icon="wallet"
                />
            </div>
        </div>

        {{-- Bagian Acara Terbaru --}}
        <div class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-ink-100 pb-3">
                <div class="flex items-center gap-2.5">
                    <h2 class="font-display text-lg font-bold tracking-tight text-ink-900">
                        Acara Terbaru
                    </h2>
                    @if ($totalEventsCount > 0)
                        <span class="rounded-badge border border-ink-200 bg-ink-50 px-2 py-0.5 text-xs font-semibold text-ink-600">
                            {{ $totalEventsCount }} total
                        </span>
                    @endif
                </div>

                @if ($totalEventsCount > 0)
                    <a
                        href="{{ route('organizer.events.index') }}"
                        class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-cobalt-600 hover:text-cobalt-700 hover:underline"
                    >
                        Lihat Semua Acara
                        <x-icon name="arrow-right" :size="16" />
                    </a>
                @endif
            </div>

            @if ($recentEvents->isEmpty())
                <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-8">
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
                                Buat Acara Sekarang
                            </a>
                        </x-slot:action>
                    </x-empty-state>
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
                    caption="Daftar 5 acara terbaru organisasi"
                >
                    @foreach ($recentEvents as $event)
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

                            {{-- Aksi --}}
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
            @endif
        </div>

    </div>
@endsection

