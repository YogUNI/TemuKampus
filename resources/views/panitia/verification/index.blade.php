@extends('layouts.panel')

@section('title', 'Antrean Verifikasi — '.$event->title)
@section('context', $organization->name)

@section('content')
    <div
        class="mx-auto w-full max-w-[1400px] space-y-6"
        x-data="{
            showRevisionModal: false,
            showRejectModal: false,
            showShortcutsModal: false,
            showBulkApproveModal: false,
            selectedBulkIds: [],
            revisionReason: '',
            rejectReason: '',
            testMutationInput: '',
            copiedTotal: false,
            copiedBase: false,
            copiedAccount: false,
            copiedHash: false,
            allPendingIds: {{ json_encode($queue->where('status', \App\Enums\RegistrationStatus::PendingVerification)->pluck('id')->values()->all()) }},
            toggleSelectAll() {
                if (this.selectedBulkIds.length === this.allPendingIds.length) {
                    this.selectedBulkIds = [];
                } else {
                    this.selectedBulkIds = [...this.allPendingIds];
                }
            },
            setTemplate(text) {
                this.revisionReason = text;
            },
            setRejectTemplate(text) {
                this.rejectReason = text;
            },
            openRejectWithReason(reason) {
                this.rejectReason = reason;
                this.showRejectModal = true;
            },
            copy(text, key) {
                navigator.clipboard.writeText(text);
                this[key] = true;
                setTimeout(() => this[key] = false, 2500);
            },
            get mutationMatch() {
                if (!this.testMutationInput) return null;
                const cleaned = this.testMutationInput.replace(/[^0-9]/g, '');
                const num = parseInt(cleaned, 10);
                if (isNaN(num)) return null;
                if (num === {{ $selected ? $selected->amount_due : 0 }}) return 'exact';
                if (num === {{ $selected && $selected->event ? $selected->event->price : 0 }}) return 'base';
                return 'mismatch';
            }
        }"
        @keydown.window="
            if (['INPUT', 'TEXTAREA', 'SELECT'].includes($event.target.tagName)) return;
            if ($event.key === 'a' || $event.key === 'A') {
                $event.preventDefault();
                document.getElementById('btn-approve')?.click();
            } else if ($event.key === 'r' || $event.key === 'R') {
                $event.preventDefault();
                showRevisionModal = true;
            } else if ($event.key === 'x' || $event.key === 'X') {
                $event.preventDefault();
                showRejectModal = true;
            } else if ($event.key === 'j' || $event.key === 'J') {
                $event.preventDefault();
                const nextBtn = document.getElementById('btn-nav-next');
                if (nextBtn) window.location.href = nextBtn.getAttribute('href');
            } else if ($event.key === 'k' || $event.key === 'K') {
                $event.preventDefault();
                const prevBtn = document.getElementById('btn-nav-prev');
                if (prevBtn) window.location.href = prevBtn.getAttribute('href');
            } else if ($event.key === '?') {
                $event.preventDefault();
                showShortcutsModal = !showShortcutsModal;
            }
        "
    >

        {{-- Navigasi & Breadcrumb --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-ink-500">
                <a href="{{ route('organizer.verification.hub') }}" class="font-medium transition hover:text-ink-900">
                    Verifikasi
                </a>
                <span aria-hidden="true">/</span>
                <a href="{{ route('organizer.events.preview', $event) }}" class="max-w-[160px] truncate transition hover:text-ink-900 sm:max-w-[260px]">
                    {{ $event->title }}
                </a>
                <span aria-hidden="true">/</span>
                <span class="font-semibold text-ink-900">Antrean Verifikasi</span>
            </nav>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('organizer.verification.hub') }}"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-control border-[1.5px] border-ink-300 bg-surface px-3 py-2 text-xs font-semibold text-ink-800 transition hover:border-ink-900 hover:bg-ink-100"
                    title="Kembali ke Daftar Acara Verifikasi"
                >
                    <x-icon name="arrow-left" :size="14" />
                    <span class="hidden sm:inline">Daftar Acara Verifikasi</span>
                    <span class="sm:hidden">Daftar</span>
                </a>

                <button
                    type="button"
                    x-on:click="showShortcutsModal = true"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-control border-[1.5px] border-ink-300 bg-surface px-3 py-2 text-xs font-semibold text-ink-800 transition hover:bg-ink-100 focus:outline-none focus:ring-2 focus:ring-cobalt-500 focus:ring-offset-2"
                    title="Panduan Pintasan Keyboard (?)"
                >
                    <x-icon name="keyboard" :size="15" />
                    <span class="hidden sm:inline">Pintasan</span>
                    <kbd class="rounded border border-ink-300 bg-paper px-1.5 py-0.5 text-[10px] font-mono text-ink-600">?</kbd>
                </button>

                <a
                    href="{{ route('organizer.registrations.checkin-list', $event) }}"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-control bg-mint-700 px-3.5 py-2 text-xs font-semibold text-white shadow-sticker transition hover:bg-mint-800 focus:outline-none focus:ring-2 focus:ring-mint-500 focus:ring-offset-2"
                    title="Buka Meja Check-in Kehadiran Digital (F-28)"
                >
                    <x-icon name="clipboard-check" :size="15" />
                    <span>Meja Check-in</span>
                </a>

                <a
                    href="{{ route('organizer.registrations.index', $event) }}"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-control border-[1.5px] border-ink-300 bg-surface px-3.5 py-2 text-xs font-semibold text-ink-800 transition hover:bg-ink-100 focus:outline-none focus:ring-2 focus:ring-cobalt-500 focus:ring-offset-2"
                >
                    <x-icon name="users" :size="15" />
                    <span>Semua Peserta (Tabel)</span>
                </a>
            </div>
        </div>

        {{-- Flash Messages --}}
        @if (session('status') || session('success'))
            <div role="status" class="flex items-start gap-3 rounded-control border-[1.5px] border-mint-500 bg-mint-50 p-4 text-sm text-mint-900 shadow-sticker">
                <x-icon name="check" :size="18" class="mt-0.5 shrink-0 text-mint-700" />
                <p class="font-medium">{{ session('status') ?? session('success') }}</p>
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="flex items-start gap-3 rounded-control border-[1.5px] border-danger-500 bg-danger-50 p-4 text-sm text-danger-900 shadow-sticker">
                <x-icon name="circle-x" :size="18" class="mt-0.5 shrink-0 text-danger-700" />
                <p class="font-medium">{{ session('error') }}</p>
            </div>
        @endif

        {{-- Header Halaman --}}
        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h1 class="font-display text-2xl font-bold tracking-tight text-ink-900 sm:text-3xl">
                            Antrean Verifikasi Pembayaran
                        </h1>
                        <span class="rounded-chip border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-xs font-bold text-amber-800">
                            {{ $queue->count() }} menunggu
                        </span>
                    </div>

                    <p class="text-sm font-medium text-ink-700">
                        {{ $event->title }}
                    </p>

                    <p class="text-xs text-ink-500">
                        Memuat pendaftaran dengan status <strong>Menunggu Verifikasi</strong> dan <strong>Perlu Revisi</strong>, diurutkan dari yang paling awal mendaftar (FIFO).
                    </p>
                </div>
            </div>
        </div>

        @if ($queue->isEmpty())
            {{-- State Kosong: Semua Selesai Diverifikasi (F-26) --}}
            <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-12 text-center">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-mint-100 text-mint-700 shadow-sticker">
                    <x-icon name="check" :size="32" />
                </div>
                <h2 class="mt-4 font-display text-2xl font-bold tracking-tight text-ink-900">
                    Semua sudah diverifikasi!
                </h2>
                <p class="mx-auto mt-2 max-w-md text-sm text-ink-600">
                    Tidak ada pendaftaran yang sedang menunggu peninjauan atau revisi bukti pembayaran untuk acara ini.
                </p>
                <div class="mt-6 flex flex-wrap items-center justify-center gap-3">
                    <a
                        href="{{ route('organizer.registrations.index', $event) }}"
                        class="inline-flex min-h-11 items-center gap-2 rounded-control bg-ink-900 px-5 py-2.5 text-xs font-semibold text-white shadow-sticker transition hover:bg-ink-800 focus:outline-none focus:ring-2 focus:ring-ink-900 focus:ring-offset-2"
                    >
                        <x-icon name="users" :size="15" />
                        <span>Lihat Tabel Peserta Lengkap</span>
                    </a>
                </div>
            </div>
        @else
            {{-- Tampilan Dua Panel (F-26, Step 9.8 Pintasan Keyboard & Bulk Approve) --}}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">

                {{-- PANEL KIRI: Daftar Antrean --}}
                <div class="space-y-3 lg:col-span-5 xl:col-span-4">
                    {{-- Form Pencarian Antrean --}}
                    <form method="GET" action="{{ route('organizer.verification.index', $event) }}" class="flex items-center gap-2">
                        @if ($selected)
                            <input type="hidden" name="selected" value="{{ $selected->id }}">
                        @endif

                        <div class="relative flex-1">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3 text-ink-400">
                                <x-icon name="search" :size="15" />
                            </span>
                            <input
                                type="search"
                                name="q"
                                value="{{ $search }}"
                                placeholder="Cari nama atau NIM..."
                                aria-label="Cari nama atau NIM dalam antrean"
                                class="min-h-11 w-full rounded-control border-[1.5px] border-ink-300 bg-surface pl-9 pr-3 text-xs text-ink-900 placeholder:text-ink-400 focus:border-cobalt-500 focus:outline-none"
                            >
                        </div>

                        <button
                            type="submit"
                            class="inline-flex min-h-11 items-center justify-center rounded-control bg-ink-900 px-3.5 text-xs font-semibold text-white transition hover:bg-ink-800"
                        >
                            Cari
                        </button>

                        @if ($search !== '')
                            <a
                                href="{{ route('organizer.verification.index', $event) }}"
                                class="inline-flex min-h-11 items-center justify-center rounded-control border border-ink-300 bg-surface px-2.5 text-xs font-medium text-ink-600 hover:bg-ink-100"
                                title="Reset Pencarian"
                            >
                                <x-icon name="rotate-ccw" :size="13" />
                            </a>
                        @endif
                    </form>

                    {{-- Bar Pilihan Persetujuan Massal (F-26 v1.5) --}}
                    @if ($queue->where('status', \App\Enums\RegistrationStatus::PendingVerification)->isNotEmpty())
                        <div class="flex items-center justify-between rounded-control border border-ink-200 bg-surface px-3 py-2 text-xs">
                            <label class="flex items-center gap-2 font-medium text-ink-700 cursor-pointer select-none">
                                <input
                                    type="checkbox"
                                    :checked="allPendingIds.length > 0 && selectedBulkIds.length === allPendingIds.length"
                                    x-on:change="toggleSelectAll"
                                    class="h-4 w-4 rounded border-ink-300 text-mint-600 focus:ring-mint-500"
                                >
                                <span>Pilih Semua Pending (<span x-text="allPendingIds.length"></span>)</span>
                            </label>

                            <button
                                type="button"
                                x-show="selectedBulkIds.length > 0"
                                x-cloak
                                x-on:click="showBulkApproveModal = true"
                                class="inline-flex items-center gap-1.5 rounded-control bg-mint-700 px-2.5 py-1 text-xs font-bold text-white shadow-sticker transition hover:bg-mint-800"
                            >
                                <x-icon name="check-check" :size="13" />
                                <span>Setujui (<span x-text="selectedBulkIds.length"></span>)</span>
                            </button>
                        </div>
                    @endif

                    @php
                        $overdueCount = $queue->filter(fn ($r) => $r->created_at->lt(now()->subHours(24)))->count();
                    @endphp

                    {{-- Label Status Antrean --}}
                    <div class="flex items-center justify-between gap-2 text-xs text-ink-500 px-1">
                        <span>Daftar Pendaftar ({{ $queue->count() }})</span>
                        <span class="flex items-center gap-2">
                            @if ($overdueCount > 0)
                                <span class="inline-flex items-center gap-1 rounded-chip border border-danger-300 bg-danger-50 px-2 py-0.5 text-[10px] font-bold text-danger-700">
                                    <x-icon name="triangle-alert" :size="11" />
                                    {{ $overdueCount }} melewati 24 jam
                                </span>
                            @endif
                            <span>Urut: Terlama</span>
                        </span>
                    </div>

                    {{-- Kontainer Kartu Antrean --}}
                    <div class="max-h-[720px] space-y-2.5 overflow-y-auto pr-1">
                        @foreach ($queue as $index => $item)
                            @php
                                $isSelected = $selected && $selected->id === $item->id;
                                $hasDuplicate = isset($duplicateHashes[$item->payment_proof_hash]);
                                $isPending = $item->status === \App\Enums\RegistrationStatus::PendingVerification;
                                $isOverdue = $item->created_at->lt(now()->subHours(24));
                            @endphp

                            <div
                                class="relative rounded-card border-[1.5px] p-4 transition {{ $isSelected ? 'border-ink-900 bg-surface shadow-sticker ring-1 ring-ink-900' : 'border-ink-200 bg-surface hover:border-ink-300 hover:bg-ink-50/50' }}"
                            >
                                <div class="flex items-start gap-2.5">
                                    {{-- Checkbox Persetujuan Massal (hanya untuk status pending_verification) --}}
                                    @if ($isPending)
                                        <div class="pt-0.5">
                                            <input
                                                type="checkbox"
                                                value="{{ $item->id }}"
                                                x-model.number="selectedBulkIds"
                                                aria-label="Pilih pendaftar {{ $item->user->name }} untuk disetujui massal"
                                                class="h-4 w-4 rounded border-ink-300 text-mint-600 focus:ring-mint-500 cursor-pointer"
                                            >
                                        </div>
                                    @else
                                        <div class="pt-0.5" title="Hanya status menunggu verifikasi yang dapat disetujui massal">
                                            <span class="inline-block h-4 w-4 rounded border border-ink-200 bg-ink-100 opacity-40 cursor-not-allowed"></span>
                                        </div>
                                    @endif

                                    <a
                                        href="{{ route('organizer.verification.index', ['event' => $event, 'selected' => $item->id, 'q' => $search ?: null]) }}"
                                        class="block min-w-0 flex-1 focus:outline-none"
                                    >
                                        <div class="flex items-start justify-between gap-2">
                                            <div class="min-w-0 flex-1">
                                                <div class="flex items-center gap-1.5">
                                                    <span class="text-xs font-bold text-ink-500">
                                                        #{{ $index + 1 }}
                                                    </span>
                                                    <p class="truncate text-sm font-bold text-ink-900">
                                                        {{ $item->user->name }}
                                                    </p>
                                                </div>

                                                <p class="font-mono text-xs text-ink-600">
                                                    {{ $item->user->nim ?: ($item->user->institution_name ?: 'Eksternal') }}
                                                </p>
                                            </div>

                                            <div class="text-right">
                                                <p class="font-mono text-xs font-bold text-ink-900">
                                                    {{ \App\Support\Rupiah::format($item->amount_due) }}
                                                </p>
                                                <p class="text-[11px] tabular font-medium text-ink-500">
                                                    Menunggu sejak {{ $item->created_at->format('H.i') }} WIB
                                                </p>
                                                <p class="text-[10px] text-ink-400">
                                                    {{ $item->created_at->diffForHumans() }}
                                                </p>
                                            </div>
                                        </div>

                                        <div class="mt-2.5 flex flex-wrap items-center justify-between gap-1.5 border-t border-ink-100 pt-2">
                                            <x-status-pill :status="$item->status" class="scale-90 origin-left" />

                                            @if ($isOverdue)
                                                <span class="inline-flex items-center gap-1 rounded-chip border border-danger-300 bg-danger-50 px-2 py-0.5 text-[10px] font-bold text-danger-700" title="Melewati SLA verifikasi 1×24 jam">
                                                    <x-icon name="clock" :size="11" />
                                                    > 24 jam
                                                </span>
                                            @endif

                                            @if ($hasDuplicate)
                                                <span class="inline-flex items-center gap-1 rounded-chip border border-danger-300 bg-danger-50 px-2 py-0.5 text-[10px] font-bold text-danger-700">
                                                    <x-icon name="triangle-alert" :size="11" />
                                                    <span>Hash Duplikat</span>
                                                </span>
                                            @endif
                                        </div>
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- PANEL KANAN: Detail & Pratinjau Bukti --}}
                <div class="space-y-5 lg:col-span-7 xl:col-span-8">
                    @if ($selected)
                        {{-- Bar Navigasi Item Berikutnya / Sebelumnya (F-26) --}}
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-card border-[1.5px] border-ink-200 bg-surface px-4 py-3">
                            <div class="text-xs font-semibold text-ink-700">
                                Pendaftar ke-{{ $currentIndex + 1 }} dari {{ $queue->count() }} dalam antrean
                            </div>

                            <div class="flex items-center gap-2">
                                @if ($prevItem)
                                    <a
                                        id="btn-nav-prev"
                                        href="{{ route('organizer.verification.index', ['event' => $event, 'selected' => $prevItem->id, 'q' => $search ?: null]) }}"
                                        class="inline-flex min-h-9 items-center gap-1 rounded-control border border-ink-300 bg-surface px-3 py-1.5 text-xs font-semibold text-ink-800 transition hover:bg-ink-100"
                                    >
                                        <x-icon name="arrow-left" :size="13" />
                                        <span>Sebelumnya</span>
                                        <kbd class="hidden sm:inline-block rounded border border-ink-300 bg-paper px-1 py-0.2 text-[10px] font-mono text-ink-600">K</kbd>
                                    </a>
                                @else
                                    <span class="inline-flex min-h-9 cursor-not-allowed items-center gap-1 rounded-control border border-ink-200 bg-paper px-3 py-1.5 text-xs font-semibold text-ink-400 opacity-60">
                                        <x-icon name="arrow-left" :size="13" />
                                        <span>Sebelumnya</span>
                                    </span>
                                @endif

                                @if ($nextItem)
                                    <a
                                        id="btn-nav-next"
                                        href="{{ route('organizer.verification.index', ['event' => $event, 'selected' => $nextItem->id, 'q' => $search ?: null]) }}"
                                        class="inline-flex min-h-9 items-center gap-1 rounded-control border border-ink-300 bg-surface px-3 py-1.5 text-xs font-semibold text-ink-800 transition hover:bg-ink-100"
                                    >
                                        <span>Berikutnya</span>
                                        <kbd class="hidden sm:inline-block rounded border border-ink-300 bg-paper px-1 py-0.2 text-[10px] font-mono text-ink-600">J</kbd>
                                        <x-icon name="arrow-right" :size="13" />
                                    </a>
                                @else
                                    <span class="inline-flex min-h-9 cursor-not-allowed items-center gap-1 rounded-control border border-ink-200 bg-paper px-3 py-1.5 text-xs font-semibold text-ink-400 opacity-60">
                                        <span>Berikutnya</span>
                                        <x-icon name="arrow-right" :size="13" />
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Kotak Petunjuk Rekonsiliasi & Nominal Seharusnya (BR-22, F-19, E-29) --}}
                        <div class="rounded-card border-[1.5px] border-ink-900 bg-surface p-5 shadow-sticker space-y-4">
                            {{-- Baris Utama Nominal --}}
                            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-ink-100 pb-4">
                                <div>
                                    <span class="text-xs font-semibold uppercase tracking-wider text-ink-500">
                                        Nominal Seharusnya (Cocokkan dengan Mutasi Bank / QRIS)
                                    </span>
                                    <div class="mt-1 flex items-baseline gap-3">
                                        <p class="font-display text-3xl font-extrabold tracking-tight text-ink-900 sm:text-4xl tabular">
                                            {{ \App\Support\Rupiah::format($selected->amount_due) }}
                                        </p>
                                        @if ($selected->unique_code)
                                            <span class="rounded-chip border border-amber-300 bg-amber-100 px-2 py-0.5 font-mono text-xs font-bold text-amber-900">
                                                Kode Unik: +{{ $selected->unique_code }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-ink-600">
                                        <span>Harga Tiket: <strong>{{ \App\Support\Rupiah::format($selected->event->price) }}</strong></span>
                                        @if ($selected->unique_code)
                                            <span>/</span>
                                            <span>Kode Transfer: <strong>+{{ $selected->unique_code }}</strong></span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-2">
                                    <button
                                        type="button"
                                        x-on:click="copy('{{ $selected->amount_due }}', 'copiedTotal')"
                                        class="inline-flex min-h-11 items-center gap-2 rounded-control bg-ink-900 px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-ink-800 focus:outline-none focus:ring-2 focus:ring-ink-900 focus:ring-offset-2"
                                        title="Salin nominal total tagihan ({{ $selected->amount_due }})"
                                    >
                                        <x-icon name="copy" :size="15" />
                                        <span x-text="copiedTotal ? 'Tersalin!' : 'Salin Total Tagihan'">Salin Total Tagihan</span>
                                    </button>

                                    @if ($selected->unique_code)
                                        <button
                                            type="button"
                                            x-on:click="copy('{{ $selected->event->price }}', 'copiedBase')"
                                            class="inline-flex min-h-11 items-center gap-2 rounded-control border border-ink-300 bg-paper px-3 py-2 text-xs font-medium text-ink-800 transition hover:bg-ink-100"
                                            title="Salin harga dasar tiket ({{ $selected->event->price }})"
                                        >
                                            <x-icon name="copy" :size="14" />
                                            <span x-text="copiedBase ? 'Tersalin!' : 'Salin Harga Dasar'">Salin Harga Dasar</span>
                                        </button>
                                    @endif
                                </div>
                            </div>

                            {{-- Informasi Rekening Tujuan Pembayaran Acara --}}
                            <div class="rounded-control bg-paper border border-ink-200 p-3 text-xs space-y-1.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-semibold text-ink-700">Rekening Tujuan Pembayaran Acara:</span>
                                    @if ($selected->event->payment_qris_path)
                                        <span class="rounded-chip bg-mint-100 text-mint-800 border border-mint-300 px-2 py-0.5 font-semibold text-[11px]">
                                            Mendukung QRIS
                                        </span>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-ink-800">
                                    @if ($selected->event->payment_bank_name)
                                        <span>Bank: <strong>{{ $selected->event->payment_bank_name }}</strong></span>
                                    @endif
                                    @if ($selected->event->payment_account_number)
                                        <span class="inline-flex items-center gap-1.5">
                                            No. Rek: <strong class="font-mono">{{ $selected->event->payment_account_number }}</strong>
                                            <button
                                                type="button"
                                                x-on:click="copy('{{ $selected->event->payment_account_number }}', 'copiedAccount')"
                                                class="rounded p-1 text-ink-500 hover:text-ink-800"
                                                title="Salin nomor rekening"
                                            >
                                                <x-icon name="copy" :size="13" />
                                            </button>
                                            <span x-show="copiedAccount" x-cloak class="text-[11px] font-bold text-mint-700">Tersalin</span>
                                        </span>
                                    @endif
                                    @if ($selected->event->payment_account_name)
                                        <span>a.n. <strong>{{ $selected->event->payment_account_name }}</strong></span>
                                    @endif
                                </div>
                            </div>

                            {{-- Komparator Pencocokan Cepat Mutasi & Petunjuk Toleransi (F-19, E-29) --}}
                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 pt-1 text-xs">
                                <div class="space-y-1">
                                    <label for="test_mutation" class="font-semibold text-ink-800">
                                        Uji Angka Mutasi Rekening:
                                    </label>
                                    <div>
                                        <input
                                            id="test_mutation"
                                            type="text"
                                            x-model="testMutationInput"
                                            placeholder="Ketik angka dari m-banking..."
                                            class="w-full rounded-control border border-ink-300 p-2 text-xs font-mono text-ink-900 focus:border-cobalt-500 focus:outline-none"
                                        >
                                    </div>
                                    <template x-if="mutationMatch === 'exact'">
                                        <p class="inline-flex items-center gap-1 font-semibold text-mint-700">
                                            <x-icon name="check" :size="13" /> Cocok Persis (Tagihan + Kode Unik)
                                        </p>
                                    </template>
                                    <template x-if="mutationMatch === 'base'">
                                        <p class="inline-flex items-center gap-1 font-semibold text-cobalt-700">
                                            <x-icon name="check" :size="13" /> Cocok dengan Harga Dasar (Sah Disetujui)
                                        </p>
                                    </template>
                                    <template x-if="mutationMatch === 'mismatch'">
                                        <p class="inline-flex items-center gap-1 font-semibold text-amber-700">
                                            <x-icon name="triangle-alert" :size="13" /> Angka berbeda dari harga dasar maupun total
                                        </p>
                                    </template>
                                </div>

                                <div class="rounded-control bg-ink-50 p-2.5 text-[11px] leading-relaxed text-ink-600">
                                    <p class="font-semibold text-ink-800">Panduan Rekonsiliasi (F-19, E-29):</p>
                                    <p class="mt-0.5">
                                        Kode unik berfungsi mempermudah pencarian mutasi. Jika peserta mentransfer sesuai harga tiket dasar ({{ \App\Support\Rupiah::format($selected->event->price) }}) tanpa kode unik atau dengan kode reservasi kedaluwarsa, panitia tetap dapat menyetujui selama mutasi rekening terverifikasi.
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Peringatan Checksum / Hash Duplikat (BR-22, F-26 Anti-Penipuan) --}}
                        @if ($duplicateProofRegistrations->isNotEmpty())
                            @php
                                $hasConfirmedDuplicate = $duplicateProofRegistrations->contains(fn ($dup) => $dup->status === \App\Enums\RegistrationStatus::Confirmed);
                            @endphp
                            <div class="rounded-card border-[2px] {{ $hasConfirmedDuplicate ? 'border-danger-600 bg-danger-50' : 'border-amber-500 bg-amber-50' }} p-5 text-sm space-y-3">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex items-start gap-2.5">
                                        <x-icon name="triangle-alert" :size="22" class="mt-0.5 shrink-0 {{ $hasConfirmedDuplicate ? 'text-danger-600' : 'text-amber-600' }}" />
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h3 class="font-bold {{ $hasConfirmedDuplicate ? 'text-danger-900' : 'text-amber-900' }}">
                                                    Peringatan Berkas Duplikat Terdeteksi (BR-22)
                                                </h3>
                                                @if ($hasConfirmedDuplicate)
                                                    <span class="rounded-chip bg-danger-600 px-2 py-0.5 text-[11px] font-bold text-white uppercase tracking-wider">
                                                        Tingkat Risiko: KRITIS
                                                    </span>
                                                @else
                                                    <span class="rounded-chip bg-amber-600 px-2 py-0.5 text-[11px] font-bold text-white uppercase tracking-wider">
                                                        Tingkat Risiko: SEDANG
                                                    </span>
                                                @endif
                                            </div>
                                            <p class="mt-1 text-xs leading-relaxed {{ $hasConfirmedDuplicate ? 'text-danger-800' : 'text-amber-800' }}">
                                                @if ($hasConfirmedDuplicate)
                                                    Berkas bukti pembayaran ini memiliki checksum (hash SHA-256) yang identik dengan struk pembayaran yang <strong>SUDAH TERKONFIRMASI</strong> pada pendaftaran lain. Harap berhati-hati terhadap indikasi struk palsu atau pemakaian ulang bukti transfer!
                                                @else
                                                    Berkas bukti pembayaran ini memiliki checksum (hash SHA-256) yang identik dengan <strong>{{ $duplicateProofRegistrations->count() }} pendaftaran lain</strong>.
                                                @endif
                                            </p>
                                        </div>
                                    </div>

                                    @if ($selected->payment_proof_hash)
                                        <div class="shrink-0 text-right">
                                            <button
                                                type="button"
                                                x-on:click="copy('{{ $selected->payment_proof_hash }}', 'copiedHash')"
                                                class="inline-flex items-center gap-1 rounded border border-ink-300 bg-surface px-2 py-1 font-mono text-[11px] text-ink-700 hover:bg-ink-100"
                                                title="Salin hash SHA-256 lengkap"
                                            >
                                                <x-icon name="copy" :size="12" />
                                                <span x-text="copiedHash ? 'Tersalin' : 'Hash: {{ substr($selected->payment_proof_hash, 0, 8) }}...'"></span>
                                            </button>
                                        </div>
                                    @endif
                                </div>

                                {{-- Daftar Pendaftaran yang Memakai Bukti yang Sama --}}
                                <div class="rounded-control bg-surface border {{ $hasConfirmedDuplicate ? 'border-danger-300' : 'border-amber-300' }} p-3 space-y-2 text-xs">
                                    <p class="font-bold text-ink-900">
                                        Pendaftaran Lain dengan Berkas Serupa ({{ $duplicateProofRegistrations->count() }} ditemukan):
                                    </p>
                                    <div class="divide-y divide-ink-100">
                                        @foreach ($duplicateProofRegistrations as $dup)
                                            <div class="flex flex-wrap items-center justify-between gap-2 py-2 first:pt-0 last:pb-0">
                                                <div class="space-y-0.5">
                                                    <div class="flex items-center gap-2">
                                                        <span class="font-bold text-ink-900">{{ $dup->user->name }}</span>
                                                        <span class="font-mono text-ink-500">({{ $dup->user->nim ?? 'Eksternal' }})</span>
                                                        <span class="font-mono text-[11px] font-semibold text-ink-700">[{{ $dup->ticket_code }}]</span>
                                                    </div>
                                                    <div class="flex flex-wrap items-center gap-2 text-[11px] text-ink-500">
                                                        <span>Acara: <strong>{{ $dup->event->title }}</strong></span>
                                                        @if ($dup->event_id === $selected->event_id)
                                                            <span class="rounded bg-cobalt-50 text-cobalt-700 px-1.5 py-0.2 border border-cobalt-200">Acara Sama</span>
                                                        @else
                                                            <span class="rounded bg-ink-100 text-ink-700 px-1.5 py-0.2 border border-ink-200">Acara Lain</span>
                                                        @endif
                                                        <span>/</span>
                                                        <span>Daftar: {{ $dup->created_at->timezone('Asia/Jakarta')->translatedFormat('d M Y, H:i') }} WIB</span>
                                                    </div>
                                                </div>

                                                <div class="flex items-center gap-2">
                                                    <x-status-pill :status="$dup->status" />
                                                    @if ($dup->event_id === $selected->event_id)
                                                        <a
                                                            href="{{ route('organizer.verification.index', [$event, 'selected' => $dup->id]) }}"
                                                            class="inline-flex items-center gap-1 rounded border border-ink-300 bg-paper px-2 py-1 text-[11px] font-semibold text-ink-800 hover:bg-ink-100"
                                                        >
                                                            <span>Buka di Antrean</span>
                                                            <x-icon name="external-link" :size="12" />
                                                        </a>
                                                    @endif
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>

                                {{-- Aksi Cepat Penolakan Duplikasi --}}
                                <div class="pt-1 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <span class="{{ $hasConfirmedDuplicate ? 'text-danger-800' : 'text-amber-800' }}">
                                        Jika bukti tidak valid, tolak pendaftaran ini dengan alasan duplikasi.
                                    </span>
                                    <button
                                        type="button"
                                        x-on:click="openRejectWithReason('Bukti transfer terindikasi palsu atau telah digunakan peserta lain (duplikasi checksum SHA-256).')"
                                        class="inline-flex items-center gap-1 rounded-control bg-danger-600 px-3 py-1.5 text-xs font-bold text-white hover:bg-danger-700"
                                    >
                                        <x-icon name="ban" :size="14" />
                                        <span>Tolak Karena Duplikasi (BR-22)</span>
                                    </button>
                                </div>
                            </div>
                        @endif

                        {{-- Riwayat Catatan Revisi Sebelumnya (F-26) --}}
                        @if ($selected->review_note)
                            <div class="rounded-card border-[1.5px] border-amber-300 bg-amber-50 p-4 text-xs text-amber-900">
                                <div class="flex items-start gap-2">
                                    <x-icon name="triangle-alert" :size="16" class="mt-0.5 shrink-0 text-amber-600" />
                                    <div>
                                        <p class="font-bold">Catatan Revisi Terakhir:</p>
                                        <p class="mt-0.5 leading-relaxed text-amber-800">{{ $selected->review_note }}</p>
                                    </div>
                                </div>
                            </div>
                        @endif

                        {{-- Pratinjau Berkas Bukti Pembayaran (Interactive Zoom & Rotate) (F-26) --}}
                        <div
                            x-data="{
                                zoom: 1,
                                rotate: 0,
                                zoomIn() {
                                    this.zoom = Math.min(+(this.zoom + 0.25).toFixed(2), 3);
                                },
                                zoomOut() {
                                    this.zoom = Math.max(+(this.zoom - 0.25).toFixed(2), 0.5);
                                },
                                rotateRight() {
                                    this.rotate = (this.rotate + 90) % 360;
                                },
                                reset() {
                                    this.zoom = 1;
                                    this.rotate = 0;
                                }
                            }"
                            class="rounded-card border-[1.5px] border-ink-200 bg-surface p-4"
                        >
                            {{-- Toolbar Kontrol Gambar --}}
                            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-ink-100 pb-3">
                                <div class="flex items-center gap-2">
                                    <x-icon name="eye" :size="16" class="text-ink-600" />
                                    <span class="text-xs font-bold text-ink-900">Pratinjau Bukti Transfer</span>
                                    <span class="text-[11px] text-ink-500" x-text="`(${Math.round(zoom * 100)}%, ${rotate}°)`"></span>
                                </div>

                                <div class="flex flex-wrap items-center gap-1.5">
                                    <button
                                        type="button"
                                        x-on:click="zoomIn()"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-control border border-ink-300 bg-surface text-ink-700 transition hover:bg-ink-100"
                                        title="Perbesar (+)"
                                    >
                                        <x-icon name="plus" :size="14" />
                                    </button>
                                    <button
                                        type="button"
                                        x-on:click="zoomOut()"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-control border border-ink-300 bg-surface text-ink-700 transition hover:bg-ink-100"
                                        title="Perkecil (-)"
                                    >
                                        <x-icon name="minus" :size="14" />
                                    </button>
                                    <button
                                        type="button"
                                        x-on:click="rotateRight()"
                                        class="inline-flex h-8 w-8 items-center justify-center rounded-control border border-ink-300 bg-surface text-ink-700 transition hover:bg-ink-100"
                                        title="Putar 90 Derajat"
                                    >
                                        <x-icon name="rotate-ccw" :size="14" />
                                    </button>
                                    <button
                                        type="button"
                                        x-on:click="reset()"
                                        class="inline-flex h-8 items-center gap-1 rounded-control border border-ink-300 bg-surface px-2.5 text-xs font-medium text-ink-700 transition hover:bg-ink-100"
                                        title="Kembalikan Posisi Asli"
                                    >
                                        <x-icon name="undo" :size="13" />
                                        <span>Reset</span>
                                    </button>

                                    @if ($selected->payment_proof_path)
                                        <a
                                            href="{{ route('organizer.registrations.proof', $selected) }}"
                                            target="_blank"
                                            rel="noopener noreferrer"
                                            class="inline-flex h-8 items-center gap-1 rounded-control border border-ink-300 bg-surface px-2.5 text-xs font-semibold text-ink-800 transition hover:bg-ink-100"
                                            title="Buka Gambar Asli di Tab Baru"
                                        >
                                            <x-icon name="external-link" :size="13" />
                                            <span>Tab Baru</span>
                                        </a>
                                    @endif
                                </div>
                            </div>

                            {{-- Area Kanvas Gambar --}}
                            <div class="relative mt-3 flex min-h-[380px] max-h-[540px] items-center justify-center overflow-hidden rounded-control bg-paper p-4">
                                @if ($selected->payment_proof_path)
                                    <img
                                        src="{{ route('organizer.registrations.proof', $selected) }}"
                                        alt="Bukti pembayaran {{ $selected->user->name }}"
                                        :style="`transform: scale(${zoom}) rotate(${rotate}deg); transition: transform 0.2s cubic-bezier(0.4, 0, 0.2, 1); image-orientation: from-image;`"
                                        class="max-h-[500px] w-auto max-w-full rounded object-contain shadow-md select-none"
                                    >
                                @else
                                    <div class="p-8 text-center text-xs text-ink-500">
                                        <x-icon name="info" :size="24" class="mx-auto mb-2 text-ink-400" />
                                        <p>Pendaftaran ini tidak memiliki berkas bukti bayar (acara gratis atau tanpa bukti).</p>
                                    </div>
                                @endif
                            </div>
                        </div>

                        {{-- Data Lengkap Peserta (Read-Only) --}}
                        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-5 space-y-3">
                            <h2 class="font-display text-sm font-bold text-ink-900 border-b border-ink-100 pb-2">
                                Data Peserta Pendaftar
                            </h2>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 text-xs">
                                <div>
                                    <span class="text-ink-500">Nama Lengkap:</span>
                                    <p class="font-bold text-ink-900">{{ $selected->user->name }}</p>
                                </div>
                                <div>
                                    <span class="text-ink-500">Email:</span>
                                    <p class="font-medium text-ink-800">{{ $selected->user->email }}</p>
                                </div>
                                <div>
                                    <span class="text-ink-500">NIM:</span>
                                    <p class="font-mono font-bold text-ink-900">{{ $selected->user->nim ?? '-' }}</p>
                                </div>
                                <div>
                                    <span class="text-ink-500">Program Studi / Asal:</span>
                                    @if ($selected->user->isUmbStudent())
                                        <p class="font-medium text-ink-800">
                                            {{ $selected->user->studyProgram?->name ?? 'UMB' }} (Angkatan {{ $selected->user->cohort_year ?? '-' }})
                                        </p>
                                    @else
                                        <p class="font-medium text-ink-800">
                                            {{ $selected->user->institution_name ?: 'Peserta Eksternal' }}
                                        </p>
                                    @endif
                                </div>
                                <div>
                                    <span class="text-ink-500">WhatsApp:</span>
                                    @php
                                        $waUrl = \App\Support\Phone::waUrl($selected->user->phone);
                                    @endphp
                                    @if ($waUrl)
                                        <p>
                                            <a
                                                href="{{ $waUrl }}"
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                class="inline-flex items-center gap-1 font-semibold text-mint-700 hover:text-mint-800 hover:underline"
                                            >
                                                <x-icon name="message-circle" :size="13" class="text-mint-600" />
                                                <span>{{ $selected->user->phone }}</span>
                                            </a>
                                        </p>
                                    @else
                                        <p class="text-ink-400">-</p>
                                    @endif
                                </div>
                                <div>
                                    <span class="text-ink-500">Waktu Pendaftaran:</span>
                                    <p class="font-medium text-ink-800">
                                        {{ $selected->created_at->timezone('Asia/Jakarta')->translatedFormat('d F Y, H:i') }} WIB
                                    </p>
                                </div>
                            </div>
                        </div>

                        {{-- Tombol Aksi Verifikasi (F-26, Step 9.3 & 9.4) --}}
                        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-5 space-y-4">
                            <h2 class="font-display text-sm font-bold text-ink-900 border-b border-ink-100 pb-2">
                                Aksi Verifikasi Panitia
                            </h2>

                            <div class="flex flex-wrap items-center gap-3">
                                {{-- Tombol Setujui --}}
                                @if (Route::has('organizer.registrations.approve'))
                                    <form method="POST" action="{{ route('organizer.registrations.approve', $selected) }}">
                                        @csrf
                                        @if ($nextItem)
                                            <input type="hidden" name="next_registration_id" value="{{ $nextItem->id }}">
                                        @endif
                                        <button
                                            id="btn-approve"
                                            type="submit"
                                            class="inline-flex min-h-11 items-center gap-2 rounded-control bg-mint-700 px-5 py-2.5 text-xs font-bold text-white shadow-sticker transition hover:bg-mint-800 focus:outline-none focus:ring-2 focus:ring-mint-500 focus:ring-offset-2 active:translate-x-0.5 active:translate-y-0.5 active:shadow-sticker-press"
                                        >
                                            <x-icon name="check" :size="16" class="text-white shrink-0" />
                                            <span class="text-white">Setujui Pembayaran</span>
                                            <kbd class="hidden sm:inline-block rounded border border-mint-500 bg-mint-800/80 px-1.5 py-0.5 text-[10px] font-mono text-white shadow-xs">A</kbd>
                                        </button>
                                    </form>
                                @else
                                    <button
                                        id="btn-approve"
                                        type="button"
                                        disabled
                                        class="inline-flex min-h-11 items-center gap-2 rounded-control bg-mint-700 px-5 py-2.5 text-xs font-bold text-white opacity-60 cursor-not-allowed"
                                        title="Aksi tidak tersedia untuk registrasi ini."
                                    >
                                        <x-icon name="check" :size="16" class="text-white shrink-0" />
                                        <span class="text-white">Setujui Pembayaran</span>
                                        <kbd class="hidden sm:inline-block rounded border border-mint-500 bg-mint-800/80 px-1.5 py-0.5 text-[10px] font-mono text-white shadow-xs">A</kbd>
                                    </button>
                                @endif

                                {{-- Tombol Minta Revisi --}}
                                <button
                                    type="button"
                                    x-on:click="showRevisionModal = true"
                                    class="inline-flex min-h-11 items-center gap-2 rounded-control border-[1.5px] border-amber-500 bg-amber-50 px-4 py-2 text-xs font-bold text-amber-900 transition hover:bg-amber-100 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2"
                                >
                                    <x-icon name="triangle-alert" :size="15" />
                                    <span>Minta Revisi Bukti</span>
                                    <kbd class="hidden sm:inline-block rounded border border-amber-400 bg-amber-100 px-1.5 py-0.5 text-[10px] font-mono text-amber-900 shadow-xs">R</kbd>
                                </button>

                                {{-- Tombol Tolak --}}
                                <button
                                    type="button"
                                    x-on:click="showRejectModal = true"
                                    class="inline-flex min-h-11 items-center gap-2 rounded-control border-[1.5px] border-danger-500 bg-danger-50 px-4 py-2 text-xs font-bold text-danger-900 transition hover:bg-danger-100 focus:outline-none focus:ring-2 focus:ring-danger-500 focus:ring-offset-2"
                                >
                                    <x-icon name="x" :size="15" />
                                    <span>Tolak Pendaftaran</span>
                                    <kbd class="hidden sm:inline-block rounded border border-danger-400 bg-danger-100 px-1.5 py-0.5 text-[10px] font-mono text-danger-900 shadow-xs">X</kbd>
                                </button>
                            </div>

                            {{-- MODAL MINTA REVISI (F-26) --}}
                            <div
                                x-show="showRevisionModal"
                                x-cloak
                                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-900/60 backdrop-blur-xs"
                                x-on:keydown.escape.window="showRevisionModal = false"
                            >
                                <div
                                    x-on:click.outside="showRevisionModal = false"
                                    class="w-full max-w-lg rounded-card border-[1.5px] border-ink-900 bg-surface p-6 shadow-sticker"
                                >
                                    <div class="flex items-start justify-between gap-4 border-b border-ink-100 pb-3">
                                        <div class="flex items-center gap-2">
                                            <x-icon name="triangle-alert" :size="18" class="text-amber-600" />
                                            <h3 class="font-display text-base font-bold text-ink-900">
                                                Minta Revisi Bukti Pembayaran
                                            </h3>
                                        </div>
                                        <button
                                            type="button"
                                            x-on:click="showRevisionModal = false"
                                            class="rounded-control p-1 text-ink-500 hover:bg-ink-100"
                                        >
                                            <x-icon name="x" :size="16" />
                                        </button>
                                    </div>

                                    <p class="mt-3 text-xs text-ink-600">
                                        Peserta akan menerima email notifikasi dan dapat mengunggah ulang bukti pembayaran hingga batas maksimal 5 kali (E-38, F-23).
                                    </p>

                                    {{-- Template Alasan Cepat (F-26) --}}
                                    <div class="mt-3">
                                        <span class="text-[11px] font-semibold text-ink-500">Pilih Template Alasan Cepat:</span>
                                        <div class="mt-1 flex flex-wrap gap-1.5">
                                            <button
                                                type="button"
                                                x-on:click="setTemplate('Bukti transfer buram atau tidak terbaca.')"
                                                class="rounded-chip border border-ink-300 bg-paper px-2.5 py-1 text-[11px] font-medium text-ink-800 transition hover:bg-ink-100"
                                            >
                                                Bukti buram
                                            </button>
                                            <button
                                                type="button"
                                                x-on:click="setTemplate('Nominal transfer tidak sesuai dengan jumlah tagihan.')"
                                                class="rounded-chip border border-ink-300 bg-paper px-2.5 py-1 text-[11px] font-medium text-ink-800 transition hover:bg-ink-100"
                                            >
                                                Nominal tidak sesuai
                                            </button>
                                            <button
                                                type="button"
                                                x-on:click="setTemplate('Berkas yang diunggah bukan merupakan bukti transfer perbankan yang sah.')"
                                                class="rounded-chip border border-ink-300 bg-paper px-2.5 py-1 text-[11px] font-medium text-ink-800 transition hover:bg-ink-100"
                                            >
                                                Bukan bukti transfer
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Form Pengiriman Revisi --}}
                                    @if (Route::has('organizer.registrations.revise'))
                                        <form method="POST" action="{{ route('organizer.registrations.revise', $selected) }}" class="mt-4 space-y-3">
                                            @csrf
                                            @if ($nextItem)
                                                <input type="hidden" name="next_registration_id" value="{{ $nextItem->id }}">
                                            @endif
                                            <div>
                                                <label for="review_note_revise" class="block text-xs font-semibold text-ink-900">
                                                    Alasan Revisi (Wajib, 10–500 karakter):
                                                </label>
                                                <textarea
                                                    id="review_note_revise"
                                                    name="review_note"
                                                    x-model="revisionReason"
                                                    rows="3"
                                                    minlength="10"
                                                    maxlength="500"
                                                    required
                                                    placeholder="Tuliskan catatan detail untuk peserta..."
                                                    class="mt-1 w-full rounded-control border-[1.5px] border-ink-300 p-2.5 text-xs text-ink-900 focus:border-cobalt-500 focus:outline-none"
                                                ></textarea>
                                                <span class="text-[11px] text-ink-400" x-text="`${revisionReason.length}/500 karakter`"></span>
                                            </div>

                                            <div class="flex items-center justify-end gap-2 pt-2">
                                                <button
                                                    type="button"
                                                    x-on:click="showRevisionModal = false"
                                                    class="rounded-control border border-ink-300 px-3.5 py-2 text-xs font-semibold text-ink-700 hover:bg-ink-100"
                                                >
                                                    Batal
                                                </button>
                                                <button
                                                    type="submit"
                                                    :disabled="revisionReason.length < 10"
                                                    class="rounded-control bg-amber-500 px-4 py-2 text-xs font-bold text-white transition hover:bg-amber-600 disabled:opacity-50"
                                                >
                                                    Kirim Permintaan Revisi
                                                </button>
                                            </div>
                                        </form>
                                    @else
                                        <div class="mt-4 space-y-3">
                                            <div>
                                                <label for="review_note_preview" class="block text-xs font-semibold text-ink-900">
                                                    Alasan Revisi (Wajib, 10–500 karakter):
                                                </label>
                                                <textarea
                                                    id="review_note_preview"
                                                    x-model="revisionReason"
                                                    rows="3"
                                                    placeholder="Tuliskan catatan detail untuk peserta..."
                                                    class="mt-1 w-full rounded-control border-[1.5px] border-ink-300 p-2.5 text-xs text-ink-900 focus:border-cobalt-500 focus:outline-none"
                                                ></textarea>
                                            </div>
                                            <div class="flex items-center justify-end gap-2 pt-2">
                                                <button
                                                    type="button"
                                                    x-on:click="showRevisionModal = false"
                                                    class="rounded-control border border-ink-300 px-3.5 py-2 text-xs font-semibold text-ink-700 hover:bg-ink-100"
                                                >
                                                    Tutup
                                                </button>
                                                <button
                                                    type="button"
                                                    disabled
                                                    class="rounded-control bg-amber-500 px-4 py-2 text-xs font-bold text-white opacity-80"
                                                    title="Aksi tidak tersedia untuk registrasi ini."
                                                >
                                                    Kirim Permintaan Revisi
                                                </button>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            {{-- MODAL TOLAK (F-26, BR-11: Konfirmasi Wajib Karena Final) --}}
                            <div
                                x-show="showRejectModal"
                                x-cloak
                                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-900/60 backdrop-blur-xs"
                                x-on:keydown.escape.window="showRejectModal = false"
                            >
                                <div
                                    x-on:click.outside="showRejectModal = false"
                                    class="w-full max-w-lg rounded-card border-[1.5px] border-danger-600 bg-surface p-6 shadow-sticker"
                                >
                                    <div class="flex items-start justify-between gap-4 border-b border-ink-100 pb-3">
                                        <div class="flex items-center gap-2">
                                            <x-icon name="ban" :size="18" class="text-danger-600" />
                                            <h3 class="font-display text-base font-bold text-danger-900">
                                                Konfirmasi Penolakan Pendaftaran
                                            </h3>
                                        </div>
                                        <button
                                            type="button"
                                            x-on:click="showRejectModal = false"
                                            class="rounded-control p-1 text-ink-500 hover:bg-ink-100"
                                        >
                                            <x-icon name="x" :size="16" />
                                        </button>
                                    </div>

                                    <div class="mt-3 rounded-control border border-danger-300 bg-danger-50 p-3 text-xs text-danger-900">
                                        <p class="font-bold">Perhatian Penting (BR-11):</p>
                                        <p class="mt-0.5 leading-relaxed">
                                            Status penolakan bersifat <strong>FINAL</strong> untuk acara ini. Peserta yang ditolak tidak dapat mendaftar ulang pada acara yang sama.
                                        </p>
                                    </div>

                                    {{-- Template Alasan Cepat Penolakan (docs/07 §8) --}}
                                    <div class="mt-3">
                                        <span class="text-[11px] font-semibold text-ink-500">Pilih Template Alasan Penolakan:</span>
                                        <div class="mt-1 flex flex-wrap gap-1.5">
                                            <button
                                                type="button"
                                                x-on:click="setRejectTemplate('Tidak ada pembayaran yang masuk ke rekening atau QRIS resmi.')"
                                                class="rounded-chip border border-ink-300 bg-paper px-2.5 py-1 text-[11px] font-medium text-ink-800 transition hover:bg-ink-100"
                                            >
                                                Tidak ada pembayaran
                                            </button>
                                            <button
                                                type="button"
                                                x-on:click="setRejectTemplate('Bukti transfer terindikasi palsu atau telah digunakan peserta lain.')"
                                                class="rounded-chip border border-ink-300 bg-paper px-2.5 py-1 text-[11px] font-medium text-ink-800 transition hover:bg-ink-100"
                                            >
                                                Bukti terindikasi duplikat
                                            </button>
                                            <button
                                                type="button"
                                                x-on:click="setRejectTemplate('Pendaftar tidak memenuhi kriteria persyaratan peserta untuk acara ini.')"
                                                class="rounded-chip border border-ink-300 bg-paper px-2.5 py-1 text-[11px] font-medium text-ink-800 transition hover:bg-ink-100"
                                            >
                                                Tidak memenuhi syarat
                                            </button>
                                        </div>
                                    </div>

                                    {{-- Form Penolakan --}}
                                    @if (Route::has('organizer.registrations.reject'))
                                        <form method="POST" action="{{ route('organizer.registrations.reject', $selected) }}" class="mt-4 space-y-3">
                                            @csrf
                                            @if ($nextItem)
                                                <input type="hidden" name="next_registration_id" value="{{ $nextItem->id }}">
                                            @endif
                                            <div>
                                                <label for="review_note_reject" class="block text-xs font-semibold text-ink-900">
                                                    Alasan Penolakan (Wajib, 10–500 karakter):
                                                </label>
                                                <textarea
                                                    id="review_note_reject"
                                                    name="review_note"
                                                    x-model="rejectReason"
                                                    rows="3"
                                                    required
                                                    minlength="10"
                                                    maxlength="500"
                                                    placeholder="Jelaskan alasan penolakan secara jelas dan sopan..."
                                                    class="mt-1 w-full rounded-control border-[1.5px] border-ink-300 p-2.5 text-xs text-ink-900 focus:border-danger-500 focus:outline-none"
                                                ></textarea>
                                                <span class="text-[11px] text-ink-400" x-text="`${rejectReason.length}/500 karakter`"></span>
                                            </div>

                                            <div class="flex items-center justify-end gap-2 pt-2">
                                                <button
                                                    type="button"
                                                    x-on:click="showRejectModal = false"
                                                    class="rounded-control border border-ink-300 px-3.5 py-2 text-xs font-semibold text-ink-700 hover:bg-ink-100"
                                                >
                                                    Batal
                                                </button>
                                                <button
                                                    type="submit"
                                                    :disabled="rejectReason.length < 10"
                                                    class="rounded-control bg-danger-600 px-4 py-2 text-xs font-bold text-white transition hover:bg-danger-700 disabled:opacity-50"
                                                >
                                                    Tolak Pendaftaran Secara Permanen
                                                </button>
                                            </div>
                                        </form>
                                    @else
                                        <div class="mt-4 space-y-3">
                                            <div>
                                                <label for="review_note_reject_preview" class="block text-xs font-semibold text-ink-900">
                                                    Alasan Penolakan (Wajib):
                                                </label>
                                                <textarea
                                                    id="review_note_reject_preview"
                                                    x-model="rejectReason"
                                                    rows="3"
                                                    placeholder="Jelaskan alasan penolakan secara jelas dan sopan..."
                                                    class="mt-1 w-full rounded-control border-[1.5px] border-ink-300 p-2.5 text-xs text-ink-900 focus:border-danger-500 focus:outline-none"
                                                ></textarea>
                                            </div>
                                            <div class="flex items-center justify-end gap-2 pt-2">
                                                <button
                                                    type="button"
                                                    x-on:click="showRejectModal = false"
                                                    class="rounded-control border border-ink-300 px-3.5 py-2 text-xs font-semibold text-ink-700 hover:bg-ink-100"
                                                >
                                                    Batal
                                                </button>
                                                <button
                                                    type="button"
                                                    disabled
                                                    class="rounded-control bg-danger-600 px-4 py-2 text-xs font-bold text-white opacity-80"
                                                    title="Aksi tidak tersedia untuk registrasi ini."
                                                >
                                                    Tolak Pendaftaran Secara Permanen
                                                </button>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>

                        </div>
                    @else
                        <div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-8 text-center text-xs text-ink-500">
                            Pilih salah satu pendaftar pada panel kiri untuk melihat detail bukti transfer.
                        </div>
                    @endif
                </div>

            </div>
        @endif

        {{-- MODAL BULK APPROVE (F-26 v1.5) --}}
        <div
            x-show="showBulkApproveModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-900/60 backdrop-blur-xs"
            x-on:keydown.escape.window="showBulkApproveModal = false"
        >
            <div
                x-on:click.outside="showBulkApproveModal = false"
                class="w-full max-w-lg rounded-card border-[1.5px] border-mint-600 bg-surface p-6 shadow-sticker"
            >
                <div class="flex items-start justify-between gap-4 border-b border-ink-100 pb-3">
                    <div class="flex items-center gap-2">
                        <x-icon name="check-check" :size="20" class="text-mint-600" />
                        <h3 class="font-display text-base font-bold text-ink-900">
                            Setujui <span x-text="selectedBulkIds.length"></span> Pendaftaran Sekaligus?
                        </h3>
                    </div>
                    <button
                        type="button"
                        x-on:click="showBulkApproveModal = false"
                        class="rounded-control p-1 text-ink-500 hover:bg-ink-100"
                    >
                        <x-icon name="x" :size="16" />
                    </button>
                </div>

                <div class="mt-3 rounded-control border border-mint-200 bg-mint-50 p-3 text-xs text-mint-900">
                    <p class="font-semibold">Konfirmasi Persetujuan Massal (F-26 v1.5):</p>
                    <p class="mt-1 leading-relaxed text-mint-800">
                        Anda akan menyetujui <strong x-text="selectedBulkIds.length"></strong> pendaftaran yang berstatus <em>Menunggu Verifikasi</em>. Tiket peserta akan langsung diterbitkan dan email notifikasi konfirmasi pendaftaran akan dikirimkan kepada masing-masing peserta.
                    </p>
                </div>

                <p class="mt-3 text-xs text-ink-600">
                    Pastikan Anda telah memeriksa mutasi rekening bank atau rekonsiliasi QRIS untuk memastikan seluruh dana pendaftar terpilih telah masuk.
                </p>

                <form method="POST" action="{{ route('organizer.verification.bulk-approve', $event) }}" class="mt-5 space-y-4">
                    @csrf
                    <template x-for="id in selectedBulkIds" :key="id">
                        <input type="hidden" name="registration_ids[]" :value="id">
                    </template>

                    <div class="flex items-center justify-end gap-2 pt-2 border-t border-ink-100">
                        <button
                            type="button"
                            x-on:click="showBulkApproveModal = false"
                            class="rounded-control border border-ink-300 px-3.5 py-2 text-xs font-semibold text-ink-700 hover:bg-ink-100"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            class="inline-flex items-center gap-1.5 rounded-control bg-mint-700 px-4 py-2 text-xs font-bold text-white shadow-sticker transition hover:bg-mint-800 focus:outline-none focus:ring-2 focus:ring-mint-500 focus:ring-offset-2 active:translate-x-0.5 active:translate-y-0.5"
                        >
                            <x-icon name="check-check" :size="15" />
                            <span>Ya, Setujui Semua Terpilih</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- MODAL PINTASAN KEYBOARD (F-26 v1.5) --}}
        <div
            x-show="showShortcutsModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink-900/60 backdrop-blur-xs"
            x-on:keydown.escape.window="showShortcutsModal = false"
        >
            <div
                x-on:click.outside="showShortcutsModal = false"
                class="w-full max-w-md rounded-card border-[1.5px] border-ink-900 bg-surface p-6 shadow-sticker"
            >
                <div class="flex items-start justify-between gap-4 border-b border-ink-100 pb-3">
                    <div class="flex items-center gap-2">
                        <x-icon name="keyboard" :size="18" class="text-cobalt-600" />
                        <h3 class="font-display text-base font-bold text-ink-900">
                            Pintasan Keyboard Verifikasi
                        </h3>
                    </div>
                    <button
                        type="button"
                        x-on:click="showShortcutsModal = false"
                        class="rounded-control p-1 text-ink-500 hover:bg-ink-100"
                    >
                        <x-icon name="x" :size="16" />
                    </button>
                </div>

                <p class="mt-3 text-xs text-ink-600">
                    Gunakan tombol keyboard untuk memverifikasi pendaftaran secara lebih cepat tanpa perlu memindahkan kursor mouse:
                </p>

                <div class="mt-4 divide-y divide-ink-100 text-xs">
                    <div class="flex items-center justify-between py-2">
                        <span class="text-ink-700">Setujui pembayaran</span>
                        <kbd class="rounded border border-ink-300 bg-paper px-2 py-0.5 font-mono font-bold text-ink-900">A</kbd>
                    </div>
                    <div class="flex items-center justify-between py-2">
                        <span class="text-ink-700">Minta revisi bukti pembayaran</span>
                        <kbd class="rounded border border-ink-300 bg-paper px-2 py-0.5 font-mono font-bold text-ink-900">R</kbd>
                    </div>
                    <div class="flex items-center justify-between py-2">
                        <span class="text-ink-700">Tolak pendaftaran permanen</span>
                        <kbd class="rounded border border-ink-300 bg-paper px-2 py-0.5 font-mono font-bold text-ink-900">X</kbd>
                    </div>
                    <div class="flex items-center justify-between py-2">
                        <span class="text-ink-700">Pindah ke pendaftar berikutnya</span>
                        <kbd class="rounded border border-ink-300 bg-paper px-2 py-0.5 font-mono font-bold text-ink-900">J</kbd>
                    </div>
                    <div class="flex items-center justify-between py-2">
                        <span class="text-ink-700">Pindah ke pendaftar sebelumnya</span>
                        <kbd class="rounded border border-ink-300 bg-paper px-2 py-0.5 font-mono font-bold text-ink-900">K</kbd>
                    </div>
                    <div class="flex items-center justify-between py-2">
                        <span class="text-ink-700">Buka / tutup panduan pintasan</span>
                        <kbd class="rounded border border-ink-300 bg-paper px-2 py-0.5 font-mono font-bold text-ink-900">?</kbd>
                    </div>
                    <div class="flex items-center justify-between py-2">
                        <span class="text-ink-700">Tutup modal aktif</span>
                        <kbd class="rounded border border-ink-300 bg-paper px-2 py-0.5 font-mono font-bold text-ink-900">Esc</kbd>
                    </div>
                </div>

                <div class="mt-5 pt-3 border-t border-ink-100 flex justify-end">
                    <button
                        type="button"
                        x-on:click="showShortcutsModal = false"
                        class="rounded-control bg-ink-900 px-4 py-2 text-xs font-semibold text-white hover:bg-ink-800"
                    >
                        Mengerti
                    </button>
                </div>
            </div>
        </div>

    </div>
@endsection

