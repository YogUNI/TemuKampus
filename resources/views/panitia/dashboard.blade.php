@extends('layouts.panel')

@section('title', 'Ringkasan — '.$organization->name)
@section('context', $organization->name)

@section('content')
    @php
        $rupiah = \App\Support\Rupiah::format($totalVerifiedAmount);

        // Tab "Event kamu" menyaring 5 acara terbaru di sisi klien.
        $publishedRecent = $recentEvents->filter(fn ($event) => $event->isPublished())->count();
        $draftRecent = $recentEvents->reject(fn ($event) => $event->isPublished() || $event->isCancelled())->count();
    @endphp

    <div class="mx-auto w-full max-w-[1200px] space-y-7">

        {{-- Kepala: identitas organisasi + aksi utama --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="flex min-w-0 items-center gap-3.5">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-[14px] border-[1.5px] border-ink-900 bg-cobalt-500 font-display text-[15px] font-extrabold text-white" aria-hidden="true">
                    {{ $organization->initials() }}
                </span>
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="font-display text-[26px] font-extrabold leading-tight tracking-[-0.03em] text-ink-900 sm:text-[30px]">
                            {{ $organization->name }}
                        </h1>
                        <x-badge tone="outline">{{ $organization->type->label() }}</x-badge>
                    </div>
                    <p class="mt-1 text-[13px] text-ink-500">
                        Ringkasan acara, pendaftar, dan antrean verifikasi organisasimu.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($userOrganizations->count() > 1)
                    <form method="POST" action="{{ route('organizer.switch') }}">
                        @csrf
                        <label for="organization_id" class="sr-only">Pilih organisasi aktif</label>
                        <select
                            id="organization_id"
                            name="organization_id"
                            onchange="this.form.submit()"
                            class="min-h-11 rounded-[12px] border-[1.5px] border-ink-200 bg-surface px-3 text-sm font-medium text-ink-900 transition-colors duration-150 hover:border-ink-400 focus:border-ink-900 focus:outline-none focus:ring-2 focus:ring-cobalt-500"
                        >
                            @foreach ($userOrganizations as $org)
                                <option value="{{ $org->id }}" @selected($org->id === $organization->id)>{{ $org->name }}</option>
                            @endforeach
                        </select>
                    </form>
                @endif

                <a
                    href="{{ route('panitia.events.create') }}"
                    class="inline-flex h-11 items-center gap-2 rounded-[12px] border-[1.5px] border-ink-900 bg-cobalt-500 px-4 text-sm font-bold text-white shadow-sticker transition-[background-color,transform,box-shadow] duration-150 hover:bg-cobalt-600 active:translate-x-0.5 active:translate-y-0.5 active:shadow-none"
                >
                    <x-icon name="plus" :size="16" />
                    Buat event
                </a>
            </div>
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

        {{-- Empat metrik utama (F-24) --}}
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <div class="rounded-[18px] border-[1.5px] border-ink-200 bg-surface p-5">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-[13px] font-semibold text-ink-500">Event terbit</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-[10px] bg-cobalt-50 text-cobalt-600" aria-hidden="true">
                        <x-icon name="calendar" :size="17" />
                    </span>
                </div>
                <p class="mt-3 font-display text-[34px] font-extrabold leading-none tracking-[-0.02em] tabular text-ink-900">{{ $publishedEventsCount }}</p>
                <p class="mt-2 text-xs text-ink-500">Tayang dan bisa didaftari</p>
            </div>

            <div class="rounded-[18px] border-[1.5px] border-ink-200 bg-surface p-5">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-[13px] font-semibold text-ink-500">Total pendaftar</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-[10px] bg-ink-100 text-ink-600" aria-hidden="true">
                        <x-icon name="users" :size="17" />
                    </span>
                </div>
                <p class="mt-3 font-display text-[34px] font-extrabold leading-none tracking-[-0.02em] tabular text-ink-900">{{ $totalRegistrationsCount }}</p>
                <p class="mt-2 text-xs text-ink-500">{{ $confirmedRegistrationsCount }} sudah terkonfirmasi</p>
            </div>

            <div class="rounded-[18px] border-[1.5px] {{ $pendingVerificationCount > 0 ? 'border-signal-500 bg-signal-50' : 'border-ink-200 bg-surface' }} p-5">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-[13px] font-semibold {{ $pendingVerificationCount > 0 ? 'text-ink-900' : 'text-ink-500' }}">Menunggu verifikasi</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-[10px] {{ $pendingVerificationCount > 0 ? 'bg-signal-500 text-ink-900' : 'bg-ink-100 text-ink-600' }}" aria-hidden="true">
                        <x-icon name="clock" :size="17" />
                    </span>
                </div>
                <p class="mt-3 font-display text-[34px] font-extrabold leading-none tracking-[-0.02em] tabular text-ink-900">{{ $pendingVerificationCount }}</p>
                <p class="mt-2 text-xs {{ $pendingVerificationCount > 0 ? 'font-semibold text-ink-900' : 'text-ink-500' }}">
                    {{ $pendingVerificationCount > 0 ? 'Perlu kamu periksa hari ini' : 'Tidak ada antrean' }}
                </p>
            </div>

            <div class="rounded-[18px] border-[1.5px] border-ink-200 bg-surface p-5">
                <div class="flex items-start justify-between gap-3">
                    <p class="text-[13px] font-semibold text-ink-500">Total transfer terverifikasi</p>
                    <span class="flex h-9 w-9 items-center justify-center rounded-[10px] bg-mint-100 text-mint-700" aria-hidden="true">
                        <x-icon name="wallet" :size="17" />
                    </span>
                </div>
                <p class="mt-3 font-display text-[30px] font-extrabold leading-none tracking-[-0.02em] tabular text-ink-900">{{ $rupiah }}</p>
                <p class="mt-2 text-xs text-ink-500">Nominal tercatat dari pendaftaran disetujui</p>
            </div>
        </div>

        {{-- Event kamu: 5 acara terbaru dengan saringan status --}}
        <section
            aria-labelledby="event-kamu"
            class="rounded-[20px] border-[1.5px] border-ink-200 bg-surface"
            x-data="{ tab: 'semua' }"
        >
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-100 px-5 py-4">
                <h2 id="event-kamu" class="font-display text-lg font-extrabold text-ink-900">Event kamu</h2>

                <div class="flex flex-wrap items-center gap-1.5" role="tablist" aria-label="Saring event">
                    <button type="button" role="tab" x-on:click="tab = 'semua'" x-bind:aria-selected="(tab === 'semua').toString()" class="inline-flex h-9 items-center gap-1.5 rounded-full border-[1.5px] px-3 text-[13px] font-semibold transition-colors duration-150" x-bind:class="tab === 'semua' ? 'border-ink-900 bg-ink-900 text-white' : 'border-ink-200 text-ink-700 hover:bg-ink-100'">
                        Semua <span class="tabular" x-text="'{{ $recentEvents->count() }}'"></span>
                    </button>
                    <button type="button" role="tab" x-on:click="tab = 'terbit'" x-bind:aria-selected="(tab === 'terbit').toString()" class="inline-flex h-9 items-center gap-1.5 rounded-full border-[1.5px] px-3 text-[13px] font-semibold transition-colors duration-150" x-bind:class="tab === 'terbit' ? 'border-ink-900 bg-ink-900 text-white' : 'border-ink-200 text-ink-700 hover:bg-ink-100'">
                        Terbit <span class="tabular" x-text="'{{ $publishedRecent }}'"></span>
                    </button>
                    <button type="button" role="tab" x-on:click="tab = 'draf'" x-bind:aria-selected="(tab === 'draf').toString()" class="inline-flex h-9 items-center gap-1.5 rounded-full border-[1.5px] px-3 text-[13px] font-semibold transition-colors duration-150" x-bind:class="tab === 'draf' ? 'border-ink-900 bg-ink-900 text-white' : 'border-ink-200 text-ink-700 hover:bg-ink-100'">
                        Draf <span class="tabular" x-text="'{{ $draftRecent }}'"></span>
                    </button>
                </div>
            </div>

            @if ($recentEvents->isEmpty())
                <div class="px-5 py-12 text-center">
                    <p class="font-display text-base font-extrabold text-ink-900">Belum ada event</p>
                    <p class="mt-1 text-sm text-ink-500">Mulai dengan membuat acara pertama untuk organisasimu.</p>
                    <a href="{{ route('panitia.events.create') }}" class="mt-4 inline-flex h-11 items-center gap-2 rounded-[12px] border-[1.5px] border-ink-900 bg-cobalt-500 px-4 text-sm font-bold text-white shadow-sticker hover:bg-cobalt-600">
                        <x-icon name="plus" :size="16" />
                        Buat event
                    </a>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[720px] border-collapse text-sm">
                        <thead>
                            <tr class="border-b border-ink-100 text-left text-[12px] font-semibold text-ink-500">
                                <th scope="col" class="px-5 py-3 font-semibold">Acara</th>
                                <th scope="col" class="px-3 py-3 font-semibold">Status</th>
                                <th scope="col" class="px-3 py-3 font-semibold">Jadwal</th>
                                <th scope="col" class="px-3 py-3 font-semibold">Kuota</th>
                                <th scope="col" class="px-3 py-3 font-semibold">Menunggu</th>
                                <th scope="col" class="px-5 py-3 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($recentEvents as $event)
                                @php
                                    $isPublished = $event->isPublished();
                                    $isCancelled = $event->isCancelled();
                                    $statusKey = $isPublished ? 'terbit' : ($isCancelled ? 'batal' : 'draf');
                                    $filled = (int) $event->active_registrations_count;
                                    $quota = $event->quota;
                                    $pct = $quota ? min(100, (int) round($filled / max(1, $quota) * 100)) : 0;
                                @endphp

                                <tr
                                    class="border-b border-ink-100 last:border-0 hover:bg-paper/60"
                                    x-show="tab === 'semua' || tab === '{{ $statusKey }}'"
                                    x-cloak
                                >
                                    <td class="px-5 py-3.5">
                                        <a href="{{ route('organizer.events.preview', $event) }}" class="font-semibold text-ink-900 hover:text-cobalt-600">
                                            {{ $event->title }}
                                        </a>
                                        <p class="mt-0.5 text-xs text-ink-500">{{ $event->category?->name ?? 'Tanpa kategori' }}</p>
                                    </td>

                                    <td class="px-3 py-3.5">
                                        @if ($isCancelled)
                                            <x-badge tone="danger" icon="ban">Dibatalkan</x-badge>
                                        @elseif ($event->hidden_at !== null)
                                            <x-badge tone="danger" icon="shield-alert">Disembunyikan</x-badge>
                                        @elseif ($isPublished)
                                            <x-badge tone="mint" icon="check">Terbit</x-badge>
                                        @else
                                            <x-badge tone="signal" icon="file-text">Draf</x-badge>
                                        @endif
                                    </td>

                                    <td class="px-3 py-3.5">
                                        @if ($event->start_at)
                                            <p class="text-[13px] font-medium text-ink-900">{{ $event->start_at->translatedFormat('d M Y') }}</p>
                                            <p class="text-xs text-ink-500">{{ $event->start_at->translatedFormat('H.i') }} WIB</p>
                                        @else
                                            <span class="text-xs text-ink-400">Belum diatur</span>
                                        @endif
                                    </td>

                                    <td class="px-3 py-3.5">
                                        <p class="text-[13px] font-semibold tabular text-ink-900">
                                            {{ $filled }}<span class="text-ink-400">/</span>{{ $quota ?? '∞' }}
                                        </p>
                                        @if ($quota)
                                            <div class="mt-1 h-1.5 w-24 overflow-hidden rounded-full bg-ink-100">
                                                <div class="h-full rounded-full {{ $pct >= 100 ? 'bg-danger-500' : ($pct >= 80 ? 'bg-signal-500' : 'bg-cobalt-500') }}" style="width: {{ $pct }}%"></div>
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-3 py-3.5">
                                        @if ($event->pending_verification_count > 0)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-signal-500 px-2 py-0.5 text-[12px] font-bold text-ink-900">
                                                <x-icon name="clock" :size="12" />
                                                {{ $event->pending_verification_count }}
                                            </span>
                                        @else
                                            <span class="text-xs text-ink-400">0</span>
                                        @endif
                                    </td>

                                    <td class="px-5 py-3.5">
                                        <div class="flex items-center justify-end gap-1.5">
                                            <a
                                                href="{{ route('organizer.verification.index', $event) }}"
                                                class="inline-flex h-9 items-center gap-1 rounded-[9px] border-[1.5px] border-ink-200 px-2.5 text-xs font-semibold text-ink-800 transition-colors duration-150 hover:border-ink-900 hover:bg-ink-100"
                                                title="Antrean verifikasi bukti bayar"
                                            >
                                                Antrean
                                            </a>
                                            <a
                                                href="{{ route('organizer.registrations.index', $event) }}"
                                                class="inline-flex h-9 items-center gap-1 rounded-[9px] border-[1.5px] border-ink-200 px-2.5 text-xs font-semibold text-ink-800 transition-colors duration-150 hover:border-ink-900 hover:bg-ink-100"
                                                title="Daftar peserta"
                                            >
                                                Peserta
                                            </a>
                                            @can('update', $event)
                                                <a
                                                href="{{ route('organizer.events.edit', $event) }}"
                                                class="inline-flex h-9 items-center gap-1 rounded-[9px] border-[1.5px] border-ink-200 px-2.5 text-xs font-semibold text-ink-800 transition-colors duration-150 hover:border-ink-900 hover:bg-ink-100"
                                                title="Ubah event"
                                            >
                                                Ubah
                                                </a>
                                            @endcan
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="border-t border-ink-100 px-5 py-3 text-right">
                    <a href="{{ route('organizer.events.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-semibold text-cobalt-600 hover:text-cobalt-700">
                        Lihat semua event
                        <x-icon name="arrow-right" :size="14" />
                    </a>
                </div>
            @endif
        </section>
    </div>
@endsection