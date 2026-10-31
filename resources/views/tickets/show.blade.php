@extends('layouts.app')

@section('title', __('ticket.detail_heading', ['title' => $event->title]))

@section('content')
<div class="mx-auto w-full max-w-[760px] px-4 py-6 sm:px-6 sm:py-10 lg:px-8 space-y-6 sm:space-y-8" x-data="ticketPage()">
    {{-- Baris Navigasi & Aksi Atas --}}
    <div class="flex items-center justify-between gap-4 print:hidden">
        <a href="{{ route('tickets.index') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-cobalt-600 hover:text-cobalt-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500 rounded">
            <x-icon name="arrow-left" :size="16" />
            <span>{{ __('ticket.detail.my_tickets') }}</span>
        </a>

        <div class="flex items-center gap-2 sm:gap-3">
            <button
                type="button"
                @click="window.print()"
                class="inline-flex min-h-9 items-center gap-1.5 rounded-control border border-ink-200 bg-surface px-3 py-1.5 text-xs sm:text-sm font-medium text-ink-700 shadow-sm hover:bg-ink-50 hover:text-ink-900 transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500"
            >
                <x-icon name="printer" :size="15" />
                <span>{{ __('ticket.detail.print') }}</span>
            </button>

            <a
                href="{{ route('events.show', $event->slug) }}"
                class="inline-flex min-h-9 items-center gap-1 text-xs sm:text-sm font-medium text-cobalt-600 hover:text-cobalt-700 hover:underline"
            >
                <span>{{ __('ticket.detail.view_event') }}</span>
                <x-icon name="external-link" :size="13" />
            </a>
        </div>
    </div>

    {{-- Alert Flash Messages --}}
    @if (session('success'))
        <div class="rounded-card border border-emerald-200 bg-emerald-50 p-4 text-emerald-800 flex items-start gap-3 print:hidden">
            <x-icon name="check-circle" :size="20" class="mt-0.5 text-emerald-600 flex-shrink-0" />
            <div class="text-sm font-medium leading-relaxed">{{ session('success') }}</div>
        </div>
    @endif

    @if (session('info'))
        <div class="rounded-card border border-cobalt-200 bg-cobalt-50 p-4 text-cobalt-800 flex items-start gap-3 print:hidden">
            <x-icon name="info" :size="20" class="mt-0.5 text-cobalt-600 flex-shrink-0" />
            <div class="text-sm leading-relaxed">{{ session('info') }}</div>
        </div>
    @endif

    {{-- Stepper Status Alur Pendaftaran (F-20) --}}
    @if (! in_array($registration->status, [\App\Enums\RegistrationStatus::Rejected, \App\Enums\RegistrationStatus::Cancelled], true))
        <div class="rounded-card border border-ink-200 bg-surface p-4 sm:p-5 print:hidden">
            @php
                $currentStep = match ($registration->status) {
                    \App\Enums\RegistrationStatus::PendingVerification => 1,
                    \App\Enums\RegistrationStatus::NeedsRevision => 1,
                    \App\Enums\RegistrationStatus::Confirmed => 2,
                    default => 0,
                };
            @endphp
            <x-stepper
                :steps="[
                    __('ticket.stepper.submitted'),
                    __('ticket.stepper.verifying'),
                    __('ticket.stepper.confirmed'),
                ]"
                :current="$currentStep"
            />
        </div>
    @endif

    {{-- Kartu Tiket Utama (Anatomi x-ticket, DESIGN §4) --}}
    <div class="ticket-shape shadow-ticket overflow-hidden rounded-ticket border-[1.5px] border-ink-900 bg-surface">
        <div class="grid sm:grid-cols-[minmax(0,1fr)_13rem]">
            {{-- Bagian Badan Tiket --}}
            <div class="p-5 sm:p-6 space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <x-stamp :status="$registration->status" />
                    <span class="text-xs font-semibold uppercase tracking-wider text-ink-500">
                        {{ $event->category?->name ?? 'Acara Kampus' }}
                    </span>
                </div>

                <div>
                    <h1 class="font-display text-xl sm:text-2xl font-bold text-ink-900 leading-snug">
                        {{ $event->title }}
                    </h1>
                    <p class="mt-1 text-sm font-medium text-ink-600">{{ $event->organization->name }}</p>
                </div>

                {{-- Detail Waktu & Lokasi --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-3 border-t border-ink-100 text-xs sm:text-sm text-ink-700">
                    <div class="flex items-start gap-2">
                        <x-icon name="calendar" :size="16" class="text-ink-400 mt-0.5 flex-shrink-0" />
                        <div>
                            <span class="font-semibold text-ink-900 block">{{ $event->start_at?->translatedFormat('l, d F Y') }}</span>
                            <span class="text-ink-500">{{ $event->start_at?->format('H:i') }} WIB</span>
                        </div>
                    </div>

                    <div class="flex items-start gap-2">
                        <x-icon name="{{ $event->format->value === 'online' ? 'globe' : 'map-pin' }}" :size="16" class="text-ink-400 mt-0.5 flex-shrink-0" />
                        <div>
                            <span class="font-semibold text-ink-900 block">
                                {{ $event->format->value === 'online' ? 'Online' : ($event->location_name ?? 'Kampus Meruya') }}
                            </span>
                            @if ($event->isOffline() && $event->location_address)
                                <span class="text-ink-500 text-xs block truncate">{{ $event->location_address }}</span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Nama Pemegang Tiket --}}
                <div class="pt-2 text-xs text-ink-500">
                    Pemegang Tiket: <strong class="text-ink-900">{{ $user->name }}</strong>
                    @if ($user->nim)
                        ({{ $user->nim }})
                    @endif
                </div>
            </div>

            {{-- Bagian Sobekan Stub Kode Tiket --}}
            <div class="flex flex-col items-center justify-center gap-2 border-t-2 border-dashed border-ink-300 bg-canvas/40 px-5 py-6 text-center sm:border-l-2 sm:border-t-0">
                <span class="text-xs font-semibold uppercase tracking-wider text-ink-500">
                    {{ __('ticket.detail.ticket_code') }}
                </span>

                <div class="font-mono text-2xl sm:text-3xl font-extrabold tracking-widest text-ink-900 select-all">
                    {{ $registration->ticket_code }}
                </div>

                {{-- Tombol Salin Kode --}}
                <div class="print:hidden">
                    <button
                        type="button"
                        @click="copyCode('{{ $registration->ticket_code }}')"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-cobalt-600 hover:text-cobalt-700 focus-visible:outline-none focus-visible:ring-1 focus-visible:ring-cobalt-500 rounded px-1.5 py-0.5 transition-colors"
                    >
                        <span x-show="!copied" class="inline-flex items-center gap-1">
                            <x-icon name="copy" :size="13" />
                            <span>{{ __('ticket.detail.copy_code') }}</span>
                        </span>
                        <span x-show="copied" x-cloak class="inline-flex items-center gap-1 text-emerald-600">
                            <x-icon name="check" :size="13" />
                            <span>{{ __('ticket.detail.copied') }}</span>
                        </span>
                    </button>
                </div>

                <p class="text-[11px] text-ink-500 leading-tight mt-1">
                    {{ __('ticket.detail.show_at_door') }}
                </p>
            </div>
        </div>
    </div>

    {{-- Panel Status & Tindakan Berdasarkan Status (F-20) --}}

    {{-- 1. Status: PENDING_VERIFICATION --}}
    @if ($registration->status === \App\Enums\RegistrationStatus::PendingVerification)
        <x-card padded="true" class="space-y-4 border-amber-200 bg-amber-50/40">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center flex-shrink-0">
                    <x-icon name="clock" :size="20" />
                </div>
                <div class="space-y-1">
                    <h2 class="font-display text-base sm:text-lg font-semibold text-ink-900">
                        Menunggu Verifikasi Pembayaran
                    </h2>
                    <p class="text-xs sm:text-sm text-ink-600 leading-relaxed">
                        {{ __('ticket.detail.verified_within') }}
                    </p>
                </div>
            </div>

            @if ($event->is_paid)
                <div class="rounded-lg bg-surface p-4 border border-ink-200 grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                    <div>
                        <span class="text-xs font-medium text-ink-500 uppercase tracking-wider block">Total Pembayaran Ditransfer</span>
                        <span class="font-mono text-lg font-bold text-ink-900">{{ App\Support\Rupiah::format($registration->amount_due) }}</span>
                    </div>

                    @if ($registration->unique_code)
                        <div>
                            <span class="text-xs font-medium text-ink-500 uppercase tracking-wider block">Kode Unik</span>
                            <span class="font-mono text-lg font-bold text-signal-700">+{{ $registration->unique_code }}</span>
                        </div>
                    @endif
                </div>
            @endif

            @if ($registration->payment_proof_path)
                <div class="rounded-lg bg-surface p-3 border border-ink-200 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <a
                            href="{{ route('tickets.proof.show', $registration->ticket_code) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="group relative block h-12 w-12 flex-shrink-0 overflow-hidden rounded-md border border-ink-200 bg-ink-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500"
                        >
                            <img
                                src="{{ route('tickets.proof.show', $registration->ticket_code) }}"
                                alt="Bukti transfer pembayaran"
                                class="h-full w-full object-cover transition-transform group-hover:scale-105"
                                loading="lazy"
                            />
                        </a>
                        <div class="min-w-0">
                            <span class="text-xs font-semibold text-ink-900 block truncate">Bukti Transfer</span>
                            <span class="text-[11px] text-ink-500 block">Klik untuk melihat berkas asli</span>
                        </div>
                    </div>

                    <a
                        href="{{ route('tickets.proof.show', $registration->ticket_code) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-cobalt-600 hover:text-cobalt-700 hover:underline flex-shrink-0 p-1"
                    >
                        <span>Lihat Bukti</span>
                        <x-icon name="external-link" :size="13" />
                    </a>
                </div>
            @endif

            <div class="pt-2 flex flex-wrap items-center justify-between gap-3 print:hidden">
                <span class="text-xs text-ink-500">
                    Bukti telah tersimpan dan antrean verifikasi sedang diproses panitia.
                </span>

                @if ($registration->canBeCancelled())
                    <button
                        type="button"
                        x-on:click="$dispatch('open-modal', 'cancel-registration-modal')"
                        class="text-xs font-medium text-danger-600 hover:text-danger-700 hover:underline cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger-500 rounded"
                    >
                        {{ __('ticket.detail.cancel_registration') }}
                    </button>
                @endif
            </div>
        </x-card>
    @endif

    {{-- 2. Status: NEEDS_REVISION --}}
    @if ($registration->status === \App\Enums\RegistrationStatus::NeedsRevision)
        <x-card padded="true" class="space-y-4 border-signal-300 bg-signal-50/50">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-full bg-signal-100 text-signal-800 flex items-center justify-center flex-shrink-0">
                    <x-icon name="alert-triangle" :size="20" />
                </div>
                <div class="space-y-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="font-display text-base sm:text-lg font-semibold text-ink-900">
                            {{ __('ticket.detail.revision_title') }}
                        </h2>
                        @php
                            $resubmitCount = $registration->resubmitCount();
                        @endphp
                        @if ($resubmitCount > 0)
                            <x-badge tone="amber" class="text-[11px]">
                                {{ __('ticket.detail.resubmit_count_badge', ['current' => $resubmitCount + 1, 'max' => 5]) }}
                            </x-badge>
                        @endif
                    </div>
                    <p class="text-xs sm:text-sm text-ink-700 leading-relaxed">
                        {{ __('ticket.detail.revision_help') }}
                    </p>
                </div>
            </div>

            @if ($registration->review_note)
                <div class="rounded-lg bg-surface p-4 border border-signal-200">
                    <span class="text-xs font-semibold text-signal-800 uppercase tracking-wider block">Catatan dari Panitia:</span>
                    <blockquote class="mt-1 text-sm text-ink-900 italic font-medium">
                        "{{ $registration->review_note }}"
                    </blockquote>
                </div>
            @endif

            @if ($registration->payment_proof_path)
                <div class="rounded-lg bg-surface p-3 border border-signal-200 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <a
                            href="{{ route('tickets.proof.show', $registration->ticket_code) }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="group relative block h-12 w-12 flex-shrink-0 overflow-hidden rounded-md border border-signal-200 bg-signal-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500"
                        >
                            <img
                                src="{{ route('tickets.proof.show', $registration->ticket_code) }}"
                                alt="Bukti transfer sebelumnya"
                                class="h-full w-full object-cover transition-transform group-hover:scale-105"
                                loading="lazy"
                            />
                        </a>
                        <div class="min-w-0">
                            <span class="text-xs font-semibold text-ink-900 block truncate">Bukti Transfer Sebelumnya</span>
                            <span class="text-[11px] text-ink-500 block">Klik untuk melihat berkas asli</span>
                        </div>
                    </div>

                    <a
                        href="{{ route('tickets.proof.show', $registration->ticket_code) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-cobalt-600 hover:text-cobalt-700 hover:underline flex-shrink-0 p-1"
                    >
                        <span>Lihat Bukti</span>
                        <x-icon name="external-link" :size="13" />
                    </a>
                </div>
            @endif

            @if (! $registration->canResubmitProof())
                <div class="rounded-lg border border-danger-200 bg-danger-50 p-3 text-xs sm:text-sm text-danger-900 flex items-start gap-2.5">
                    <x-icon name="alert-circle" :size="18" class="text-danger-700 flex-shrink-0 mt-0.5" />
                    <div>
                        <span class="font-medium block">{{ __('ticket.detail.resubmit_limit_reached') }}</span>
                        @if ($event->organization->contact_email)
                            <span class="mt-1 block text-ink-700">Kontak: <a href="mailto:{{ $event->organization->contact_email }}" class="text-cobalt-600 hover:underline font-semibold">{{ $event->organization->contact_email }}</a></span>
                        @endif
                    </div>
                </div>
            @endif

            <div class="pt-2 flex flex-wrap items-center gap-3 print:hidden">
                @if ($registration->canResubmitProof())
                    <x-button
                        type="button"
                        x-on:click="$dispatch('open-modal', 'resubmit-proof-modal')"
                        variant="primary"
                        size="md"
                        class="bg-signal-500 hover:bg-signal-600 text-white cursor-pointer"
                    >
                        <x-icon name="upload" :size="16" />
                        <span>{{ __('ticket.detail.resubmit_btn') }}</span>
                    </x-button>
                @endif

                @if ($registration->canBeCancelled())
                    <button
                        type="button"
                        x-on:click="$dispatch('open-modal', 'cancel-registration-modal')"
                        class="text-xs sm:text-sm font-medium text-danger-600 hover:text-danger-700 hover:underline px-2 py-1 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger-500 rounded"
                    >
                        {{ __('ticket.detail.cancel_registration') }}
                    </button>
                @endif
            </div>
        </x-card>
    @endif

    {{-- 3. Status: CONFIRMED (Akses Rahasia BR-13) --}}
    @if ($registration->status === \App\Enums\RegistrationStatus::Confirmed)
        <x-card padded="true" class="space-y-5 border-emerald-300 bg-emerald-50/30">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-full bg-emerald-100 text-emerald-700 flex items-center justify-center flex-shrink-0">
                    <x-icon name="check" :size="20" />
                </div>
                <div>
                    <h2 class="font-display text-base sm:text-lg font-semibold text-ink-900">
                        {{ __('ticket.detail.confirmed') }}
                    </h2>
                    <p class="text-xs sm:text-sm text-ink-600 mt-0.5">
                        {{ __('ticket.detail.help') }}
                    </p>
                </div>
            </div>

            {{-- Link Grup WhatsApp Peserta (BR-13: HANYA TAMPIL KETIKA STATUS CONFIRMED) --}}
            @if ($event->wa_group_link)
                <div class="rounded-xl border border-emerald-300/80 bg-surface p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <x-icon name="message-circle" :size="18" class="text-emerald-600" />
                            <span class="font-display font-semibold text-sm sm:text-base text-ink-900">{{ __('ticket.detail.wa_group') }}</span>
                        </div>
                        <p class="text-xs sm:text-sm text-ink-600 leading-relaxed">
                            {{ __('ticket.detail.wa_group_help') }}
                        </p>
                    </div>

                    <div class="flex-shrink-0 print:hidden">
                        <x-button
                            href="{{ $event->wa_group_link }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            variant="primary"
                            size="md"
                            class="w-full sm:w-auto bg-emerald-600 hover:bg-emerald-700 text-white"
                        >
                            <x-icon name="message-circle" :size="16" />
                            <span>{{ __('ticket.detail.wa_btn') }}</span>
                        </x-button>
                    </div>
                </div>
            @endif

            {{-- Link Pertemuan Online (BR-13: HANYA TAMPIL KETIKA STATUS CONFIRMED) --}}
            @if ($event->isOnline() && $event->online_url)
                <div class="rounded-xl border border-cobalt-200 bg-surface p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2">
                            <x-icon name="video" :size="18" class="text-cobalt-600" />
                            <span class="font-display font-semibold text-sm sm:text-base text-ink-900">{{ __('ticket.detail.online_meeting') }}</span>
                        </div>
                        <p class="text-xs text-ink-600">
                            Gunakan tautan resmi berikut untuk masuk ke sesi acara.
                        </p>
                    </div>

                    <div class="flex-shrink-0 print:hidden">
                        <x-button
                            href="{{ $event->online_url }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            variant="primary"
                            size="md"
                        >
                            <x-icon name="external-link" :size="15" />
                            <span>{{ __('ticket.detail.meeting_btn') }}</span>
                        </x-button>
                    </div>
                </div>
            @endif

            @if ($registration->payment_proof_path)
                <div class="pt-2 border-t border-emerald-200/60 flex items-center justify-between text-xs text-ink-600">
                    <span class="text-ink-500">Bukti pembayaran telah diverifikasi panitia.</span>
                    <a
                        href="{{ route('tickets.proof.show', $registration->ticket_code) }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex items-center gap-1 font-semibold text-cobalt-600 hover:text-cobalt-700 hover:underline"
                    >
                        <span>Lihat Bukti Bayar</span>
                        <x-icon name="external-link" :size="12" />
                    </a>
                </div>
            @endif

            {{-- Baris Tombol Kalender & Pembatalan --}}
            <div class="pt-2 flex flex-wrap items-center justify-between gap-3 print:hidden">
                <x-button
                    href="{{ route('events.calendar', $event->slug) }}"
                    variant="secondary"
                    size="sm"
                >
                    <x-icon name="calendar-plus" :size="15" />
                    <span>{{ __('ticket.detail.calendar') }}</span>
                </x-button>

                @if ($registration->canBeCancelled())
                    <button
                        type="button"
                        x-on:click="$dispatch('open-modal', 'cancel-registration-modal')"
                        class="text-xs font-medium text-ink-500 hover:text-danger-600 hover:underline cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger-500 rounded"
                    >
                        {{ __('ticket.detail.cancel_registration') }}
                    </button>
                @endif
            </div>
        </x-card>
    @endif

    {{-- 4. Status: REJECTED --}}
    @if ($registration->status === \App\Enums\RegistrationStatus::Rejected)
        <x-card padded="true" class="space-y-4 border-danger-200 bg-danger-50/40">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-full bg-danger-100 text-danger-700 flex items-center justify-center flex-shrink-0">
                    <x-icon name="x-circle" :size="20" />
                </div>
                <div class="space-y-1">
                    <h2 class="font-display text-base sm:text-lg font-semibold text-ink-900">
                        {{ __('ticket.detail.rejected_title') }}
                    </h2>
                    <p class="text-xs sm:text-sm text-ink-700 leading-relaxed">
                        {{ __('ticket.detail.rejected_help') }}
                    </p>
                </div>
            </div>

            @if ($registration->review_note)
                <div class="rounded-lg bg-surface p-4 border border-danger-200">
                    <span class="text-xs font-semibold text-danger-800 uppercase tracking-wider block">Alasan Penolakan:</span>
                    <blockquote class="mt-1 text-sm text-ink-900 italic font-medium">
                        "{{ $registration->review_note }}"
                    </blockquote>
                </div>
            @endif

            <div class="text-xs sm:text-sm text-ink-600 pt-1">
                {{ __('ticket.detail.rejected_contact') }}
                <strong class="text-ink-900">{{ $event->organization->name }}</strong>
                @if ($event->organization->contact_email)
                    (<a href="mailto:{{ $event->organization->contact_email }}" class="text-cobalt-600 hover:underline">{{ $event->organization->contact_email }}</a>)
                @endif
            </div>
        </x-card>
    @endif

    {{-- 5. Status: CANCELLED --}}
    @if ($registration->status === \App\Enums\RegistrationStatus::Cancelled)
        <x-card padded="true" class="space-y-4 border-ink-200 bg-canvas/60">
            <div class="flex items-start gap-3">
                <div class="w-10 h-10 rounded-full bg-ink-200 text-ink-600 flex items-center justify-center flex-shrink-0">
                    <x-icon name="x" :size="20" />
                </div>
                <div class="space-y-1">
                    <h2 class="font-display text-base sm:text-lg font-semibold text-ink-900">
                        {{ __('ticket.detail.cancelled_title') }}
                    </h2>
                    <p class="text-xs sm:text-sm text-ink-600 leading-relaxed">
                        {{ __('ticket.detail.cancelled_help') }}
                        @if ($registration->cancelled_at)
                            (Waktu pembatalan: {{ $registration->cancelled_at->translatedFormat('d F Y, H:i') }} WIB).
                        @endif
                    </p>
                </div>
            </div>

            @if ($event->isRegistrable())
                <div class="pt-2 print:hidden">
                    <x-button
                        href="{{ route('registrations.create', $event->slug) }}"
                        variant="primary"
                        size="sm"
                    >
                        <x-icon name="ticket" :size="15" />
                        <span>{{ __('ticket.detail.re_register') }}</span>
                    </x-button>
                </div>
            @endif
        </x-card>
    @endif

    {{-- Data Lengkap Peserta (Read-only) --}}
    <x-card padded="true" class="space-y-3">
        <h3 class="font-display text-base font-semibold text-ink-900">
            Data Peserta Terdaftar
        </h3>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-3 border-t border-ink-100 text-xs sm:text-sm">
            <div>
                <span class="text-xs text-ink-500 block uppercase font-medium">{{ __('ticket.detail.participant') }}</span>
                <span class="font-semibold text-ink-900">{{ $user->name }}</span>
            </div>

            <div>
                <span class="text-xs text-ink-500 block uppercase font-medium">{{ __('ticket.detail.email') }}</span>
                <span class="font-semibold text-ink-900">{{ $user->email }}</span>
            </div>

            <div>
                <span class="text-xs text-ink-500 block uppercase font-medium">{{ __('ticket.detail.phone') }}</span>
                <span class="font-mono font-semibold text-ink-900">{{ $user->phone ?? '–' }}</span>
            </div>

            <div>
                <span class="text-xs text-ink-500 block uppercase font-medium">{{ __('ticket.detail.nim') }}</span>
                <span class="font-mono font-semibold text-ink-900">{{ $user->nim ?? '–' }}</span>
            </div>

            @if ($user->studyProgram)
                <div class="sm:col-span-2">
                    <span class="text-xs text-ink-500 block uppercase font-medium">{{ __('ticket.detail.study_program') }}</span>
                    <span class="font-semibold text-ink-900">
                        {{ $user->studyProgram->name }} ({{ $user->studyProgram->faculty?->name ?? '' }})
                    </span>
                </div>
            @endif
        </div>
    </x-card>
</div>

@if ($registration->canBeCancelled())
    <x-modal name="cancel-registration-modal" :title="__('ticket.detail.cancel_modal_title')">
        <form method="POST" action="{{ route('tickets.cancel', $registration->ticket_code) }}" class="space-y-4">
            @csrf

            <p class="text-xs sm:text-sm text-ink-700 leading-relaxed">
                {{ __('ticket.detail.cancel_modal_confirm', ['title' => $event->title]) }}
            </p>

            @if ($event->is_paid)
                <div class="rounded-lg border border-signal-200 bg-signal-50 p-3 text-xs sm:text-sm text-signal-900 flex items-start gap-2.5">
                    <x-icon name="alert-triangle" :size="18" class="text-signal-700 shrink-0 mt-0.5" />
                    <span>{{ __('ticket.detail.cancel_modal_paid_notice') }}</span>
                </div>
            @endif

            <p class="text-xs text-ink-500">
                {{ __('ticket.detail.cancel_modal_quota_notice') }}
            </p>

            <div class="pt-2 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">
                <x-button
                    type="button"
                    variant="secondary"
                    size="md"
                    x-on:click="close()"
                >
                    {{ __('ticket.detail.cancel_modal_back') }}
                </x-button>

                <x-button
                    type="submit"
                    variant="danger"
                    size="md"
                >
                    <x-icon name="x" :size="16" />
                    <span>{{ __('ticket.detail.cancel_modal_submit') }}</span>
                </x-button>
            </div>
        </form>
    </x-modal>
@endif

@if ($registration->canResubmitProof())
    <x-modal name="resubmit-proof-modal" :title="__('ticket.detail.resubmit_modal_title')">
        <form
            method="POST"
            action="{{ route('tickets.proof.update', $registration->ticket_code) }}"
            enctype="multipart/form-data"
            x-data="resubmitDropzone()"
            class="space-y-4"
        >
            @csrf

            <p class="text-xs sm:text-sm text-ink-600 leading-relaxed">
                {{ __('ticket.detail.resubmit_modal_help') }}
            </p>

            {{-- Error Message --}}
            <div x-show="errorMessage" x-cloak class="rounded-lg border border-danger-200 bg-danger-50 p-3 text-xs text-danger-800 flex items-start gap-2">
                <x-icon name="alert-circle" :size="16" class="text-danger-600 shrink-0 mt-0.5" />
                <span x-text="errorMessage"></span>
            </div>

            {{-- Dropzone Area --}}
            <div class="space-y-2">
                {{-- Dropzone when empty --}}
                <div
                    x-show="!previewUrl"
                    @dragover.prevent="dragover = true"
                    @dragleave.prevent="dragover = false"
                    @drop.prevent="handleDrop($event)"
                    @click="$refs.proofInput.click()"
                    :class="dragover ? 'border-cobalt-500 bg-cobalt-50/50' : 'border-ink-300 hover:border-cobalt-400 bg-canvas/60 hover:bg-canvas'"
                    class="rounded-xl border-2 border-dashed p-6 text-center cursor-pointer transition-colors duration-150 ease-snap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500"
                    tabindex="0"
                    @keydown.enter.prevent="$refs.proofInput.click()"
                    @keydown.space.prevent="$refs.proofInput.click()"
                >
                    <div class="mx-auto w-10 h-10 rounded-full bg-cobalt-50 text-cobalt-600 flex items-center justify-center">
                        <x-icon name="upload" :size="20" />
                    </div>
                    <p class="mt-2.5 text-xs sm:text-sm font-medium text-ink-900">
                        Seret & lepas bukti baru di sini, atau <span class="text-cobalt-600 underline">pilih berkas</span>
                    </p>
                    <p class="mt-1 text-[11px] text-ink-500">
                        JPG, PNG, atau WebP — Maks. 4 MB (Min. 300×300 px)
                    </p>
                </div>

                {{-- Preview when selected --}}
                <div x-show="previewUrl" x-cloak class="rounded-xl border border-ink-200 bg-surface p-3 sm:p-4">
                    <div class="flex items-center gap-3">
                        <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-lg overflow-hidden bg-ink-100 border border-ink-200 shrink-0">
                            <img :src="previewUrl" alt="Pratinjau Bukti Baru" class="w-full h-full object-cover" />
                        </div>
                        <div class="flex-1 min-w-0">
                            <p class="text-xs sm:text-sm font-semibold text-ink-900 truncate" x-text="fileName"></p>
                            <p class="text-[11px] text-ink-500 mt-0.5" x-text="fileSize"></p>
                            <div class="mt-1.5 flex items-center gap-3">
                                <button
                                    type="button"
                                    @click="$refs.proofInput.click()"
                                    class="text-xs font-medium text-cobalt-600 hover:text-cobalt-700 hover:underline cursor-pointer"
                                >
                                    Ganti foto
                                </button>
                                <button
                                    type="button"
                                    @click="removeFile()"
                                    class="text-xs font-medium text-danger-600 hover:text-danger-700 hover:underline cursor-pointer"
                                >
                                    Hapus
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <input
                    x-ref="proofInput"
                    type="file"
                    name="payment_proof"
                    accept="image/jpeg,image/png,image/webp"
                    class="sr-only"
                    @change="handleFileSelect($event)"
                />
            </div>

            <div class="pt-2 flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-2">
                <x-button
                    type="button"
                    variant="secondary"
                    size="md"
                    x-on:click="close()"
                >
                    {{ __('ticket.detail.cancel_modal_back') }}
                </x-button>

                <x-button
                    type="submit"
                    variant="primary"
                    size="md"
                    ::disabled="!hasFile"
                    class="bg-signal-500 hover:bg-signal-600 text-white border-signal-500"
                >
                    <x-icon name="upload" :size="16" />
                    <span>{{ __('ticket.detail.resubmit_modal_submit') }}</span>
                </x-button>
            </div>
        </form>
    </x-modal>
@endif

<script>
function resubmitDropzone() {
    return {
        dragover: false,
        previewUrl: null,
        fileName: '',
        fileSize: '',
        hasFile: false,
        errorMessage: null,

        handleFileSelect(event) {
            const file = event.target.files[0];
            if (file) {
                this.processFile(file);
            }
        },

        handleDrop(event) {
            this.dragover = false;
            const file = event.dataTransfer.files[0];
            if (file) {
                this.$refs.proofInput.files = event.dataTransfer.files;
                this.processFile(file);
            }
        },

        processFile(file) {
            this.errorMessage = null;

            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            if (!allowedTypes.includes(file.type)) {
                this.errorMessage = 'Format berkas harus berupa JPG, PNG, atau WebP.';
                this.removeFile();
                return;
            }

            if (file.size > 4 * 1024 * 1024) {
                this.errorMessage = 'Ukuran berkas melebihi batas maksimal 4 MB.';
                this.removeFile();
                return;
            }

            this.fileName = file.name;
            this.fileSize = (file.size / 1024).toFixed(1) + ' KB';
            if (file.size > 1024 * 1024) {
                this.fileSize = (file.size / (1024 * 1024)).toFixed(2) + ' MB';
            }

            const reader = new FileReader();
            reader.onload = (e) => {
                this.previewUrl = e.target.result;
                this.hasFile = true;
            };
            reader.readAsDataURL(file);
        },

        removeFile() {
            this.previewUrl = null;
            this.fileName = '';
            this.fileSize = '';
            this.hasFile = false;
            if (this.$refs.proofInput) {
                this.$refs.proofInput.value = '';
            }
        }
    };
}
function ticketPage() {
    return {
        copied: false,

        copyCode(code) {
            if (navigator.clipboard && window.isSecureContext) {
                navigator.clipboard.writeText(code).then(() => {
                    this.showCopied();
                }).catch(() => {
                    this.fallbackCopy(code);
                });
            } else {
                this.fallbackCopy(code);
            }
        },

        fallbackCopy(text) {
            const textArea = document.createElement('textarea');
            textArea.value = text;
            textArea.style.position = 'fixed';
            textArea.style.left = '-999999px';
            document.body.appendChild(textArea);
            textArea.focus();
            textArea.select();
            try {
                document.execCommand('copy');
                this.showCopied();
            } catch (err) {
                // Abaikan jika copy diblokir browser
            }
            document.body.removeChild(textArea);
        },

        showCopied() {
            this.copied = true;
            setTimeout(() => this.copied = false, 2000);
        }
    };
}
</script>

<style>
@media print {
    header, footer, nav, .print\:hidden {
        display: none !important;
    }
    body {
        background: white !important;
        padding-bottom: 0 !important;
    }
    .ticket-shape {
        box-shadow: none !important;
        border: 2px solid black !important;
    }
}
</style>
@endsection
