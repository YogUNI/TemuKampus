@extends('layouts.app')

@section('title', __('ticket.detail_heading', ['title' => $event->title]))

@section('content')
    @php
        $status = $registration->status;

        $isConfirmed = $status === \App\Enums\RegistrationStatus::Confirmed;
        $isPending = $status === \App\Enums\RegistrationStatus::PendingVerification;
        $isRevision = $status === \App\Enums\RegistrationStatus::NeedsRevision;
        $isRejected = $status === \App\Enums\RegistrationStatus::Rejected;
        $isCancelled = $status === \App\Enums\RegistrationStatus::Cancelled;
        $eventCancelled = $event->isCancelled();

        $hasProof = filled($registration->payment_proof_path);
        $proofUrl = $hasProof ? route('tickets.proof.show', $registration->ticket_code) : null;

        // Garis sobek dipatok 268 px (tinggi blok atas di ≥640 px) supaya takik
        // kartu (.ticket-shape) selalu duduk tepat di garisnya.
        $tearY = 268;

        // Tahapan: 0 Terkirim, 1 Diverifikasi, 2 Terkonfirmasi, 3 Hadir.
        // "Hadir" memakai kolom checked_in_at yang diisi panitia saat check-in.
        $currentStep = match (true) {
            $isConfirmed && filled($registration->checked_in_at) => 3,
            $isConfirmed => 2,
            $isPending, $isRevision => 1,
            default => 0,
        };

        $resubmitCount = $isRevision ? $registration->resubmitCount() : 0;
    @endphp

    <div class="mx-auto w-full max-w-[1200px] px-4 pb-16 pt-6 sm:px-6 lg:px-8" x-data="ticketPage()">

        {{-- Navigasi ringan: kembali ke daftar, buka acara, cetak. --}}
        <div class="flex flex-wrap items-center justify-between gap-3 print:hidden">
            <a
                href="{{ route('tickets.index') }}"
                class="inline-flex min-h-11 items-center gap-1.5 rounded text-sm font-semibold text-ink-500 transition-colors hover:text-cobalt-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500"
            >
                <x-icon name="arrow-left" :size="16" />
                {{ __('ticket.detail.my_tickets') }}
            </a>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    x-on:click="window.print()"
                    class="inline-flex min-h-10 items-center gap-2 rounded-[10px] border-[1.5px] border-ink-200 bg-surface px-3.5 text-sm font-semibold text-ink-700 transition-colors hover:border-ink-900 hover:text-ink-900"
                >
                    <x-icon name="printer" :size="15" />
                    {{ __('ticket.detail.print') }}
                </button>

                <a
                    href="{{ route('events.show', $event->slug) }}"
                    class="inline-flex min-h-10 items-center gap-1.5 rounded-[10px] px-3 text-sm font-semibold text-cobalt-600 transition-colors hover:text-cobalt-700"
                >
                    {{ __('ticket.detail.view_event') }}
                    <x-icon name="external-link" :size="14" />
                </a>
            </div>
        </div>

        {{-- Kode tiket jadi judul halaman: itu identitas yang dicari peserta. --}}
        <h1 class="mb-6 mt-1.5 font-display text-[30px] font-extrabold leading-[1.05] tracking-[-0.03em] sm:text-[36px]">
            Tiket {{ $registration->ticket_code }}
        </h1>

        {{-- Pesan hasil aksi (batal, kirim ulang bukti). --}}
        @if (session('success'))
            <div class="mb-5 flex items-start gap-3 rounded-[12px] border-[1.5px] border-mint-700 bg-mint-100 p-4 text-sm font-medium text-mint-700 print:hidden">
                <x-icon name="check-circle" :size="18" class="mt-0.5 shrink-0" />
                <p class="leading-relaxed">{{ session('success') }}</p>
            </div>
        @endif

        @if (session('info'))
            <div class="mb-5 flex items-start gap-3 rounded-[12px] border-[1.5px] border-cobalt-200 bg-cobalt-50 p-4 text-sm font-medium text-cobalt-700 print:hidden">
                <x-icon name="info" :size="18" class="mt-0.5 shrink-0" />
                <p class="leading-relaxed">{{ session('info') }}</p>
            </div>
        @endif

        <div class="grid gap-8 lg:grid-cols-[minmax(0,1fr)_340px] lg:items-start">

            {{-- KIRI: tiket, tahapan, data peserta --}}
            <div class="min-w-0">

                {{-- Kartu tiket --}}
                <div
                    class="ticket-shape overflow-hidden rounded-[24px] border-[1.5px] border-ink-900 bg-surface"
                    style="--notch-y: {{ $tearY + 1.5 }}px"
                >
                    <div class="flex flex-col gap-5 p-5 sm:h-[268px] sm:flex-row sm:gap-6 sm:p-7">
                        {{-- Poster acara: wajah tiket, bukan hiasan. --}}
                        <div class="relative h-[130px] w-full shrink-0 overflow-hidden rounded-[14px] bg-cobalt-500 sm:h-[188px] sm:w-[150px]">
                            @if ($event->poster_path)
                                <img
                                    src="{{ $event->posterUrl() }}"
                                    alt="{{ $event->posterAlt() }}"
                                    class="h-full w-full object-cover"
                                >
                            @else
                                <span class="pointer-events-none absolute -right-8 -top-8 h-[120px] w-[120px] rounded-full bg-signal-500" aria-hidden="true"></span>
                                <span class="pointer-events-none absolute left-3.5 top-4 h-11 w-11 rounded-[11px] border-[3px] border-white" aria-hidden="true"></span>
                                <span class="absolute inset-x-3.5 bottom-3 line-clamp-2 font-display text-[15px] font-extrabold leading-none tracking-[-0.02em] text-white">
                                    {{ $event->title }}
                                </span>
                            @endif
                        </div>

                        <div class="min-w-0">
                            <x-stamp :status="$status" />

                            <h2 class="mt-3 line-clamp-2 font-display text-[22px] font-extrabold leading-[1.15] tracking-[-0.02em] text-ink-900 sm:text-[28px]">
                                {{ $event->title }}
                            </h2>

                            <p class="mt-1.5 truncate text-sm text-ink-500">{{ $event->organization->name }}</p>

                            <p class="mt-3 text-[15px] font-semibold text-ink-900">
                                {{ $event->start_at?->translatedFormat('l, j F Y, H.i') }} WIB
                            </p>

                            <p class="truncate text-sm text-ink-500">
                                {{ $event->isOnline() ? __('ticket.detail.online_meeting') : ($event->location_name ?: $event->format->label()) }}
                            </p>
                        </div>
                    </div>

                    {{-- Garis sobek: takik kartu duduk tepat di sini. --}}
                    <div class="mx-5 border-t-2 border-dashed border-ink-200"></div>

                    {{-- Kode tiket: teks terbesar di halaman. --}}
                    <div class="flex flex-col gap-4 px-5 py-5 sm:flex-row sm:items-center sm:justify-between sm:px-8 sm:py-6">
                        <div class="min-w-0">
                            <p class="text-[13px] text-ink-500">{{ __('ticket.detail.ticket_code') }}</p>
                            <p class="mt-0.5 select-all font-display text-[34px] font-extrabold leading-none tracking-[0.02em] text-ink-900 sm:text-[44px]">
                                {{ $registration->ticket_code }}
                            </p>

                            <p class="mt-2 truncate text-[13px] text-ink-500">
                                {{ __('ticket.detail.participant') }}:
                                <span class="font-semibold text-ink-900">{{ $user->name }}</span>
                                @if ($user->nim)
                                    <span class="tabular">({{ $user->nim }})</span>
                                @endif
                            </p>

                            <button
                                type="button"
                                x-on:click="copyCode('{{ $registration->ticket_code }}')"
                                class="mt-2 inline-flex min-h-9 items-center gap-1.5 rounded text-[13px] font-semibold text-cobalt-600 transition-colors hover:text-cobalt-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500 print:hidden"
                            >
                                <template x-if="!copied">
                                    <span class="inline-flex items-center gap-1.5">
                                        <x-icon name="copy" :size="14" />
                                        {{ __('ticket.detail.copy_code') }}
                                    </span>
                                </template>
                                <template x-if="copied">
                                    <span class="inline-flex items-center gap-1.5 text-mint-600">
                                        <x-icon name="check" :size="14" />
                                        {{ __('ticket.detail.copied') }}
                                    </span>
                                </template>
                            </button>
                        </div>

                        <div class="flex shrink-0 flex-col items-center gap-2 sm:items-end">
                            @if ($isConfirmed)
                                {{-- QR berisi ticket_code yang sama dengan yang
                                     dipindai kamera aplikasi panitia. --}}
                                <x-ticket-qr :code="$registration->ticket_code" :size="176" />

                                <p class="max-w-[200px] text-center text-[12px] leading-relaxed text-ink-500 sm:text-right">
                                    {{ __('ticket.detail.show_at_door') }}
                                </p>
                            @else
                                <p class="max-w-[240px] text-[13px] leading-relaxed text-ink-500 sm:text-right">
                                    {{ __('ticket.detail.show_at_door') }}
                                </p>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Tahapan pendaftaran: hanya untuk tiket yang masih berjalan. --}}
                @unless ($isRejected || $isCancelled)
                    <div class="mt-6 rounded-[16px] border-[1.5px] border-ink-200 bg-surface px-5 py-5 print:hidden">
                        <x-stepper
                            :steps="[
                                __('ticket.stepper.submitted'),
                                __('ticket.stepper.verifying'),
                                __('ticket.stepper.confirmed'),
                                __('ticket.stepper.attended'),
                            ]"
                            :current="$currentStep"
                        />
                    </div>
                @endunless

                {{-- Data peserta (rujukan, bukan aksi). --}}
                <section class="mt-6 rounded-[16px] border-[1.5px] border-ink-200 bg-surface p-5" aria-labelledby="judul-data-peserta">
                    <h2 id="judul-data-peserta" class="font-display text-[17px] font-extrabold tracking-[-0.01em] text-ink-900">
                        {{ __('ticket.detail.participant') }}
                    </h2>

                    <dl class="mt-4 grid gap-x-6 gap-y-3.5 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="text-[13px] text-ink-500">{{ __('ticket.detail.participant') }}</dt>
                            <dd class="mt-0.5 font-semibold text-ink-900">{{ $user->name }}</dd>
                        </div>

                        <div>
                            <dt class="text-[13px] text-ink-500">{{ __('ticket.detail.email') }}</dt>
                            <dd class="mt-0.5 truncate font-semibold text-ink-900">{{ $user->email }}</dd>
                        </div>

                        <div>
                            <dt class="text-[13px] text-ink-500">{{ __('ticket.detail.phone') }}</dt>
                            <dd class="mt-0.5 font-semibold tabular text-ink-900">{{ $user->phone ?? '–' }}</dd>
                        </div>

                        <div>
                            <dt class="text-[13px] text-ink-500">{{ __('ticket.detail.nim') }}</dt>
                            <dd class="mt-0.5 font-semibold tabular text-ink-900">{{ $user->nim ?? '–' }}</dd>
                        </div>

                        @if ($user->studyProgram)
                            <div class="sm:col-span-2">
                                <dt class="text-[13px] text-ink-500">{{ __('ticket.detail.study_program') }}</dt>
                                <dd class="mt-0.5 font-semibold text-ink-900">
                                    {{ $user->studyProgram->name }}
                                    @if ($user->studyProgram->faculty)
                                        <span class="font-normal text-ink-500">— {{ $user->studyProgram->faculty->name }}</span>
                                    @endif
                                </dd>
                            </div>
                        @endif
                    </dl>
                </section>
            </div>

            {{-- KANAN: rel aksi, isinya menyesuaikan status tiket. --}}
            <aside class="grid gap-4 lg:sticky lg:top-24 print:hidden">

                {{-- Kartu aksi utama --}}
                <div class="rounded-[16px] border-[1.5px] border-ink-900 bg-surface p-5">

                    @if ($eventCancelled)
                        {{-- Acara batal oleh penyelenggara: link WA/online dimatikan (BR-15). --}}
                        <div class="rounded-[12px] border-[1.5px] border-danger-500 bg-danger-100 p-3.5">
                            <p class="flex items-center gap-1.5 text-sm font-bold text-danger-700">
                                <x-icon name="ban" :size="16" />
                                {{ __('ticket.detail.event_cancelled_title') }}
                            </p>
                            <p class="mt-1 text-[13px] leading-relaxed text-danger-700/90">
                                {{ $event->cancellation_reason ?? __('ticket.detail.event_cancelled_default') }}
                            </p>
                        </div>

                        @if ($isConfirmed)
                            <p class="mt-3 text-[13px] leading-relaxed text-ink-500">{{ __('ticket.detail.event_cancelled_note') }}</p>
                        @endif
                    @elseif ($isConfirmed)
                        @php
                            // Bila tidak ada grup WA maupun sesi online, kalender naik jadi aksi utama.
                            $hasPrimaryAction = filled($event->wa_group_link)
                                || ($event->isOnline() && filled($event->online_url));
                        @endphp

                        @if ($event->wa_group_link)
                            <p class="text-[13px] font-semibold text-ink-500">{{ __('ticket.detail.wa_group') }}</p>

                            <x-button
                                href="{{ $event->wa_group_link }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                weight="bold"
                                class="mt-2 h-12 w-full rounded-[12px]"
                            >
                                <x-icon name="message-circle" :size="16" />
                                {{ __('ticket.detail.wa_btn') }}
                            </x-button>
                            <p class="mt-2 text-[13px] leading-relaxed text-ink-500">{{ __('ticket.detail.wa_group_help') }}</p>
                        @endif

                        @if ($event->isOnline() && $event->online_url)
                            <x-button
                                href="{{ $event->online_url }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                variant="{{ $event->wa_group_link ? 'secondary' : 'primary' }}"
                                weight="bold"
                                class="{{ $event->wa_group_link ? 'mt-2.5' : '' }} h-12 w-full rounded-[12px]"
                            >
                                <x-icon name="video" :size="16" />
                                {{ __('ticket.detail.meeting_btn') }}
                            </x-button>
                        @endif

                        <x-button
                            href="{{ route('events.calendar', $event->slug) }}"
                            variant="{{ $hasPrimaryAction ? 'secondary' : 'primary' }}"
                            weight="bold"
                            class="{{ $hasPrimaryAction ? 'mt-2.5' : '' }} h-11 w-full rounded-[12px]"
                        >
                            <x-icon name="calendar-plus" :size="15" />
                            {{ __('ticket.detail.calendar') }}
                        </x-button>

                    @elseif ($isPending)
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                                <x-icon name="clock" :size="18" />
                            </span>
                            <div class="min-w-0">
                                <p class="font-display text-[15px] font-bold text-ink-900">{{ __('ticket.detail.verifying_title') }}</p>
                                <p class="mt-1 text-[13px] leading-relaxed text-ink-500">{{ __('ticket.detail.verified_within') }}</p>
                            </div>
                        </div>

                        @if ($event->is_paid)
                            <dl class="mt-4 grid gap-2 rounded-[12px] border-[1.5px] border-ink-200 bg-paper px-4 py-3 text-sm">
                                <div class="flex items-center justify-between gap-3">
                                    <dt class="text-ink-500">{{ __('ticket.detail.transferred') }}</dt>
                                    <dd class="font-bold tabular text-ink-900">{{ \App\Support\Rupiah::format($registration->amount_due) }}</dd>
                                </div>

                                @if ($registration->unique_code)
                                    <div class="flex items-center justify-between gap-3">
                                        <dt class="text-ink-500">Kode unik</dt>
                                        <dd class="font-bold tabular text-signal-700">+{{ $registration->unique_code }}</dd>
                                    </div>
                                @endif
                            </dl>
                        @endif

                    @elseif ($isRevision)
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-signal-100 text-signal-700">
                                <x-icon name="triangle-alert" :size="18" />
                            </span>
                            <div class="min-w-0">
                                <p class="font-display text-[15px] font-bold text-ink-900">{{ __('ticket.detail.revision_title') }}</p>
                                <p class="mt-1 text-[13px] leading-relaxed text-ink-500">{{ __('ticket.detail.revision_help') }}</p>
                            </div>
                        </div>

                        @if ($registration->review_note)
                            <blockquote class="mt-3 rounded-[10px] border-l-[3px] border-signal-500 bg-signal-100 px-3.5 py-2.5 text-[13px] font-medium leading-relaxed text-ink-800">
                                {{ $registration->review_note }}
                            </blockquote>
                        @endif

                        @if ($resubmitCount > 0)
                            <p class="mt-2 text-[12px] text-ink-500">
                                {{ __('ticket.detail.resubmit_count_badge', ['current' => $resubmitCount + 1, 'max' => 5]) }}
                            </p>
                        @endif

                        @if ($registration->canResubmitProof())
                            <x-button
                                type="button"
                                weight="bold"
                                class="mt-4 h-12 w-full rounded-[12px]"
                                x-on:click="$dispatch('open-modal', 'resubmit-proof-modal')"
                            >
                                <x-icon name="upload" :size="16" />
                                {{ __('ticket.detail.resubmit_btn') }}
                            </x-button>
                        @else
                            <p class="mt-4 rounded-[10px] bg-ink-100 px-3.5 py-2.5 text-[13px] font-medium text-ink-700">
                                {{ __('ticket.detail.resubmit_limit_reached') }}
                            </p>
                        @endif

                    @elseif ($isRejected)
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-danger-100 text-danger-700">
                                <x-icon name="x-circle" :size="18" />
                            </span>
                            <div class="min-w-0">
                                <p class="font-display text-[15px] font-bold text-ink-900">{{ __('ticket.detail.rejected_title') }}</p>
                                <p class="mt-1 text-[13px] leading-relaxed text-ink-500">{{ __('ticket.detail.rejected_help') }}</p>
                            </div>
                        </div>

                        @if ($registration->review_note)
                            <blockquote class="mt-3 rounded-[10px] border-l-[3px] border-danger-500 bg-danger-100 px-3.5 py-2.5 text-[13px] font-medium leading-relaxed text-ink-800">
                                {{ $registration->review_note }}
                            </blockquote>
                        @endif

                        <p class="mt-3 text-[13px] leading-relaxed text-ink-500">
                            {{ __('ticket.detail.rejected_contact') }}
                            <span class="font-semibold text-ink-900">{{ $event->organization->name }}</span>
                            @if ($event->organization->contact_email)
                                <a href="mailto:{{ $event->organization->contact_email }}" class="font-semibold text-cobalt-600 hover:underline">
                                    {{ $event->organization->contact_email }}
                                </a>
                            @endif
                        </p>

                        <x-button href="{{ route('events.index') }}" variant="secondary" weight="bold" class="mt-4 h-11 w-full rounded-[12px]">
                            {{ __('ticket.browse') }}
                        </x-button>

                    @elseif ($isCancelled)
                        <div class="flex items-start gap-3">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-ink-200 text-ink-600">
                                <x-icon name="x" :size="18" />
                            </span>
                            <div class="min-w-0">
                                <p class="font-display text-[15px] font-bold text-ink-900">{{ __('ticket.detail.cancelled_title') }}</p>
                                <p class="mt-1 text-[13px] leading-relaxed text-ink-500">
                                    {{ __('ticket.detail.cancelled_help') }}
                                    @if ($registration->cancelled_at)
                                        ({{ $registration->cancelled_at->translatedFormat('j F Y, H.i') }} WIB)
                                    @endif
                                </p>
                            </div>
                        </div>

                        @if ($event->isRegistrable())
                            <x-button href="{{ route('registrations.create', $event->slug) }}" weight="bold" class="mt-4 h-11 w-full rounded-[12px]">
                                <x-icon name="ticket" :size="15" />
                                {{ __('ticket.detail.re_register') }}
                            </x-button>
                        @endif
                    @endif
                </div>

                {{-- Bukti bayar: gambar aslinya, nominal, dan status verifikasi. --}}
                @if ($event->is_paid && $hasProof)
                    <div class="rounded-[16px] border-[1.5px] border-ink-200 bg-surface p-5">
                        <p class="font-display text-[15px] font-bold text-ink-900">{{ __('ticket.detail.proof_transfer') }}</p>

                        <a
                            href="{{ $proofUrl }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="mt-2.5 block overflow-hidden rounded-[12px] border-[1.5px] border-ink-200 bg-ink-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500"
                            title="Buka bukti transfer"
                        >
                            <img
                                src="{{ $proofUrl }}"
                                alt="Bukti transfer pembayaran"
                                class="h-[110px] w-full object-cover"
                                loading="lazy"
                            >
                        </a>

                        <p class="mt-2.5 font-display text-[20px] font-extrabold tracking-[-0.01em] text-ink-900 tabular">
                            {{ \App\Support\Rupiah::format($registration->amount_due) }}
                        </p>

                        <p class="mt-0.5 text-[13px] text-ink-500">
                            @if ($registration->verified_at)
                                {{ __('ticket.detail.verified_on', ['date' => $registration->verified_at->translatedFormat('j M Y')]) }}
                            @else
                                {{ __('ticket.detail.verifying_title') }}
                            @endif
                        </p>
                    </div>
                @endif

                {{-- Pembatalan: tindakan merusak, jadi ditempatkan paling bawah dan berupa tautan. --}}
                @if ($registration->canBeCancelled())
                    <button
                        type="button"
                        x-on:click="$dispatch('open-modal', 'cancel-registration-modal')"
                        class="min-h-11 rounded-[10px] text-center text-sm font-semibold text-ink-500 underline decoration-1 underline-offset-4 transition-colors hover:text-danger-600 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-danger-500"
                    >
                        {{ __('ticket.detail.cancel_registration') }}
                    </button>
                @endif
            </aside>
        </div>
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
