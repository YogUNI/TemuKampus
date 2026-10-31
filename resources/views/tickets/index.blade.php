@extends('layouts.app')

@section('title', __('ticket.title'))

@section('content')
    @php
        // Peta tab → kunci terjemahan kosong, urutannya sama dengan F-21.
        $tabLabels = [
            'akan-datang' => __('ticket.tabs.akan-datang'),
            'menunggu' => __('ticket.tabs.menunggu'),
            'selesai' => __('ticket.tabs.selesai'),
            'dibatalkan' => __('ticket.tabs.dibatalkan'),
        ];
    @endphp

    <div class="mx-auto w-full max-w-[900px] px-4 py-8 sm:px-6 lg:px-8">

        <header>
            <h1 class="font-display text-3xl tracking-tight sm:text-4xl">{{ __('ticket.title') }}</h1>
            <p class="mt-2 max-w-prose text-sm leading-relaxed text-ink-600">{{ __('ticket.subtitle') }}</p>
        </header>

        {{-- Tab: tautan sungguhan supaya tab aktif bisa dibagikan dan di-refresh (F-21). --}}
        <nav aria-label="{{ __('ticket.tabs_label') }}" class="-mx-4 mt-6 overflow-x-auto px-4 sm:mx-0 sm:px-0">
            <ul class="flex w-max gap-1.5">
                @foreach ($tabLabels as $key => $label)
                    @php
                        $isActive = $key === $tab;
                        $showRevision = $key === 'menunggu' && $revisionCount > 0;
                    @endphp

                    <li>
                        <a
                            href="{{ route('tickets.index', ['tab' => $key]) }}"
                            @if ($isActive) aria-current="page" x-init="$el.scrollIntoView({ block: 'nearest', inline: 'center' })" @endif
                            class="flex min-h-11 items-center gap-2 rounded-control border-[1.5px] px-3.5 text-sm font-medium transition-[box-shadow,background-color,border-color] duration-150 {{ $isActive ? 'border-ink-900 bg-ink-900 text-white shadow-sticker' : 'border-ink-200 bg-surface text-ink-700 hover:border-ink-400' }}"
                        >
                            {{ $label }}
                            <span
                                class="inline-flex min-w-6 items-center justify-center rounded-chip px-1.5 py-0.5 text-xs font-semibold tabular {{ $showRevision ? 'bg-danger-100 text-danger-700' : ($isActive ? 'bg-white/20 text-white' : 'bg-ink-100 text-ink-600') }}"
                                @if ($showRevision) title="{{ __('ticket.revision_badge', ['count' => $revisionCount]) }}" @endif
                            >{{ $counts[$key] }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        <div class="mt-5 space-y-4">
            @forelse ($registrations as $registration)
                <div>
                    <x-ticket :registration="$registration" :href="route('tickets.show', $registration->ticket_code)" />

                    @if ($registration->status === \App\Enums\RegistrationStatus::NeedsRevision)
                        <div class="mt-2 flex flex-col sm:flex-row sm:items-center justify-between gap-3 rounded-control border-[1.5px] border-signal-500 bg-signal-100 p-3 text-sm leading-relaxed text-ink-800">
                            <div class="flex items-start gap-2">
                                <x-icon name="triangle-alert" :size="16" class="mt-0.5 shrink-0 text-signal-600" />
                            <span>
                                {{ $registration->review_note
                                    ? __('ticket.revision', ['note' => $registration->review_note])
                                    : __('ticket.revision_note') }}
                            </span>
                            </div>
                            <a
                                href="{{ route('tickets.show', $registration->ticket_code) }}"
                                class="inline-flex items-center gap-1 font-semibold text-cobalt-700 hover:text-cobalt-800 hover:underline shrink-0 text-xs sm:text-sm"
                            >
                                <span>Perbaiki Bukti</span>
                                <x-icon name="arrow-right" :size="14" />
                            </a>
                        </div>
                    @endif
                </div>
            @empty
                <x-empty-state
                    :title="__('ticket.empty.'.$tab.'.title')"
                    :body="__('ticket.empty.'.$tab.'.body')"
                >
                    <x-slot:action>
                        <x-button href="{{ route('events.index') }}" variant="{{ $tab === 'akan-datang' ? 'primary' : 'secondary' }}" size="sm">
                            {{ __('ticket.browse') }}
                        </x-button>
                    </x-slot:action>
                </x-empty-state>
            @endforelse
        </div>

        @if ($registrations->hasPages())
            <x-pagination :paginator="$registrations" class="mt-8" />
        @endif
    </div>
@endsection
