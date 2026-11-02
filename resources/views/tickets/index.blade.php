@extends('layouts.app')

@section('title', __('ticket.title'))

@section('content')
    @php
        // Peta tab → label, urutannya sama dengan F-21.
        $tabLabels = [
            'akan-datang' => __('ticket.tabs.akan-datang'),
            'menunggu' => __('ticket.tabs.menunggu'),
            'selesai' => __('ticket.tabs.selesai'),
            'dibatalkan' => __('ticket.tabs.dibatalkan'),
        ];

        // Tinggi blok atas kartu dipatok supaya garis sobek (dan takiknya) selalu
        // berada di ketinggian yang sama pada semua kartu dalam satu baris grid.
        $tearY = 178;
    @endphp

    <div class="mx-auto w-full max-w-[1200px] px-4 py-8 sm:px-6 lg:px-8">

        {{-- Kepala halaman: judul di kiri, jalan keluar ke katalog di kanan. --}}
        <header class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="font-display text-[32px] font-extrabold leading-[1.05] tracking-[-0.03em] sm:text-[40px]">
                    {{ __('ticket.title') }}
                </h1>
                <p class="mt-2 max-w-[46ch] text-[15px] leading-relaxed text-ink-500">
                    {{ __('ticket.subtitle') }}
                </p>
            </div>

            <x-button href="{{ route('events.index') }}" variant="secondary" weight="bold" class="shrink-0">
                <x-icon name="search" :size="16" /> {{ __('ticket.browse') }}
            </x-button>
        </header>

        {{-- Tab: tautan sungguhan supaya tab aktif bisa dibagikan dan di-refresh (F-21). --}}
        <nav aria-label="{{ __('ticket.tabs_label') }}" class="-mx-4 mt-7 overflow-x-auto px-4 sm:mx-0 sm:overflow-visible sm:px-0">
            <ul class="flex w-max gap-2 sm:w-auto sm:flex-wrap">
                @foreach ($tabLabels as $key => $label)
                    @php
                        $isActive = $key === $tab;
                        $showRevision = $key === 'menunggu' && $revisionCount > 0;
                    @endphp

                    <li>
                        <a
                            href="{{ route('tickets.index', ['tab' => $key]) }}"
                            @if ($isActive) aria-current="page" x-init="$el.scrollIntoView({ block: 'nearest', inline: 'center' })" @endif
                            class="inline-flex min-h-11 items-center gap-2 whitespace-nowrap rounded-full border-[1.5px] border-ink-900 px-4 text-sm font-semibold transition-colors duration-150 {{ $isActive ? 'bg-ink-900 text-white' : 'bg-surface text-ink-900 hover:bg-ink-100' }}"
                        >
                            {{ $label }}
                            <span
                                class="inline-flex min-w-6 items-center justify-center rounded-full px-1.5 py-0.5 text-xs font-bold tabular {{ $showRevision ? 'bg-danger-100 text-danger-700' : ($isActive ? 'bg-white/20 text-white' : 'bg-ink-100 text-ink-600') }}"
                                @if ($showRevision) title="{{ __('ticket.revision_badge', ['count' => $revisionCount]) }}" @endif
                            >{{ $counts[$key] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        {{-- Peringatan revisi: satu-satunya hal yang mendesak di halaman ini. --}}
        @if ($revisionCount > 0 && $tab !== 'menunggu')
            <div class="mt-5 flex flex-wrap items-center gap-3 rounded-[12px] border-[1.5px] border-signal-500 bg-signal-100 px-4 py-3">
                <x-icon name="triangle-alert" :size="18" class="shrink-0 text-signal-600" />
                <p class="text-sm font-semibold text-ink-800">
                    {{ __('ticket.revision_alert', ['count' => $revisionCount]) }}
                </p>
                <a
                    href="{{ route('tickets.index', ['tab' => 'menunggu']) }}"
                    class="ml-auto inline-flex min-h-9 items-center gap-1 text-sm font-bold text-ink-900 underline decoration-2 underline-offset-2 hover:text-cobalt-700"
                >
                    {{ __('ticket.revision_alert_link') }}
                    <x-icon name="arrow-right" :size="14" />
                </a>
            </div>
        @endif

        {{-- Daftar tiket: dua kolom di desktop supaya lebar halaman terpakai penuh. --}}
        <div class="mt-6 grid gap-5 md:grid-cols-2 md:items-start">
            @forelse ($registrations as $registration)
                @php
                    $event = $registration->event;
                    $status = $registration->status;
                    $isPast = $event?->hasEnded() ?? false;
                    $ticketUrl = route('tickets.show', $registration->ticket_code);

                    // Satu tombol per kartu, dipilih menurut apa yang benar-benar bisa dikerjakan.
                    [$actionLabel, $actionVariant] = match (true) {
                        $status === \App\Enums\RegistrationStatus::NeedsRevision => [__('ticket.action_fix'), 'primary'],
                        $status === \App\Enums\RegistrationStatus::PendingVerification => [__('ticket.action_status'), 'secondary'],
                        $status === \App\Enums\RegistrationStatus::Confirmed && ! $isPast => [__('ticket.action_open'), 'primary'],
                        default => [__('ticket.action_view'), 'secondary'],
                    };
                @endphp

                <article
                    class="ticket-shape ticket-lift group relative overflow-hidden rounded-[20px] border-[1.5px] border-ink-900 bg-surface"
                    style="--notch-y: {{ $tearY }}px"
                >
                    {{-- Blok atas: identitas acara, tinggi dipatok agar sobekan sejajar. --}}
                    <div class="flex h-[178px] flex-col px-[22px] pt-5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="line-clamp-2 font-display text-[19px] font-bold leading-[1.2] tracking-[-0.01em] text-ink-900">
                                    <a href="{{ $ticketUrl }}" class="hover:text-cobalt-700">{{ $event?->title }}</a>
                                </h3>
                                <p class="mt-1 truncate text-[13px] text-ink-500">{{ $event?->organization?->name }}</p>
                            </div>

                            @if ($isPast && $status === \App\Enums\RegistrationStatus::Confirmed)
                                <span class="inline-flex shrink-0 -rotate-3 items-center gap-1.5 rounded-badge border-2 border-ink-400 bg-ink-100 px-2.5 py-1 font-display text-sm font-bold text-ink-600">
                                    {{ __('ticket.stamp_past') }}
                                </span>
                            @else
                                <x-stamp :status="$status" class="shrink-0" />
                            @endif
                        </div>

                        <dl class="mt-auto grid gap-1.5 pb-4 text-sm">
                            <div class="flex items-center gap-2">
                                <x-icon name="calendar" :size="16" class="shrink-0 text-ink-400" />
                                <dt class="sr-only">{{ __('ticket.event_info.date') }}</dt>
                                <dd class="truncate text-ink-700">{{ $event?->start_at?->translatedFormat('l, j F Y') }}</dd>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-icon name="clock" :size="16" class="shrink-0 text-ink-400" />
                                <dt class="sr-only">{{ __('ticket.event_info.time') }}</dt>
                                <dd class="truncate text-ink-700">
                                    {{ $event?->start_at?->translatedFormat('H.i') }}–{{ $event?->end_at?->translatedFormat('H.i') }} WIB
                                </dd>
                            </div>
                            <div class="flex items-center gap-2">
                                <x-icon name="map-pin" :size="16" class="shrink-0 text-ink-400" />
                                <dt class="sr-only">{{ __('ticket.event_info.location') }}</dt>
                                <dd class="truncate text-ink-700">{{ $event?->location_name ?: $event?->format?->label() }}</dd>
                            </div>
                        </dl>
                    </div>

                    {{-- Garis sobek: takik kartu (.ticket-shape) dipusatkan tepat di garis ini. --}}
                    <div class="border-t-2 border-dashed border-ink-200"></div>

                    {{-- Blok bawah: kode tiket (elemen terbesar) + satu aksi. --}}
                    <div class="flex items-center justify-between gap-3 px-[22px] py-4">
                        <div class="min-w-0">
                            <p class="text-[11px] font-medium text-ink-500">{{ __('ticket.ticket_code') }}</p>
                            <p class="mt-0.5 font-display text-[20px] font-extrabold leading-none tracking-[0.03em] text-ink-900">
                                {{ $registration->ticket_code }}
                            </p>
                        </div>

                        <x-button :href="$ticketUrl" :variant="$actionVariant" size="sm" weight="bold" class="shrink-0">
                            {{ $actionLabel }}
                            @if ($actionVariant === 'primary')
                                <x-icon name="arrow-right" :size="15" />
                            @endif
                        </x-button>
                    </div>

                    {{-- Catatan revisi menempel di kartunya sendiri, bukan di tempat lain. --}}
                    @if ($status === \App\Enums\RegistrationStatus::NeedsRevision)
                        <div class="flex items-start gap-2 border-t-[1.5px] border-signal-500 bg-signal-100 px-[22px] py-3 text-[13px] leading-relaxed text-ink-800">
                            <x-icon name="triangle-alert" :size="15" class="mt-0.5 shrink-0 text-signal-600" />
                            <p>
                                {{ $registration->review_note
                                    ? __('ticket.revision', ['note' => $registration->review_note])
                                    : __('ticket.revision_note') }}
                            </p>
                        </div>
                    @endif
                </article>
            @empty
                <div class="md:col-span-2">
                    <x-empty-state
                        :title="__('ticket.empty.'.$tab.'.title')"
                        :body="__('ticket.empty.'.$tab.'.body')"
                    >
                        <x-slot:action>
                            <x-button href="{{ route('events.index') }}" variant="{{ $tab === 'akan-datang' ? 'primary' : 'secondary' }}" size="sm" weight="bold">
                                {{ __('ticket.browse') }}
                            </x-button>
                        </x-slot:action>
                    </x-empty-state>
                </div>
            @endforelse
        </div>

        @if ($registrations->hasPages())
            <x-pagination :paginator="$registrations" class="mt-10" />
        @endif
    </div>
@endsection
