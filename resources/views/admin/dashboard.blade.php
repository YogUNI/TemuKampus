@extends('layouts.panel')

@section('title', __('admin.dashboard.title'))
@section('context', __('admin.dashboard.context'))

@section('content')
    <div class="mx-auto w-full max-w-[1180px]">

        {{-- Konteks data + catatan cache --}}
        <div class="flex flex-wrap items-center justify-between gap-2">
            <p class="text-sm text-ink-600">{{ __('admin.dashboard.as_of', ['date' => $asOf]) }}</p>
            <p class="flex items-center gap-1.5 text-xs text-ink-500">
                <x-icon name="info" :size="14" />
                {{ __('admin.dashboard.cache_note') }}
            </p>
        </div>

        {{-- Empat angka utama (DESIGN §6.7) --}}
        <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
            <x-stat
                :label="__('admin.dashboard.cards.users')"
                :value="$usersTotal"
                :hint="__('admin.dashboard.cards.users_hint', ['count' => $usersNew7d])"
                icon="users"
            />

            <x-stat
                :label="__('admin.dashboard.cards.organizations')"
                :value="$organizationsActive"
                :hint="__('admin.dashboard.cards.organizations_hint')"
                icon="building"
            />

            <x-stat
                :label="__('admin.dashboard.cards.events')"
                :value="$eventsUpcoming"
                :hint="__('admin.dashboard.cards.events_hint')"
                icon="calendar"
            />

            <a href="{{ url('/admin/pengajuan') }}" class="block rounded-card focus-visible:outline-none">
                <x-stat
                    :label="__('admin.dashboard.cards.applications')"
                    :value="$applicationsPending"
                    :hint="__('admin.dashboard.cards.applications_hint')"
                    icon="inbox"
                    tone="highlight"
                    class="h-full transition-transform duration-150 hover:-translate-y-0.5"
                />
            </a>
        </div>

        {{-- Metrik pendukung: pendaftaran 30 hari --}}
        <div class="mt-3 flex items-center gap-3 rounded-card border-[1.5px] border-ink-200 bg-paper px-4 py-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] bg-cobalt-500 text-white">
                <x-icon name="ticket" :size="18" />
            </span>
            <p class="text-sm text-ink-600">
                <span class="font-display text-lg font-semibold tabular text-ink-900">{{ $registrations30d }}</span>
                {{ __('admin.dashboard.cards.registrations') }}
            </p>
        </div>

        {{-- Dua kolom: pengajuan & aktivitas --}}
        <div class="mt-6 grid gap-5 lg:grid-cols-2">

            <section class="rounded-card border-[1.5px] border-ink-200 bg-surface p-5" aria-labelledby="judul-pengajuan">
                <div class="flex items-center justify-between gap-3">
                    <h2 id="judul-pengajuan" class="font-display text-lg font-semibold tracking-tight">
                        {{ __('admin.dashboard.panels.applications') }}
                    </h2>

                    @if ($applicationsPending > 0)
                        <span class="inline-flex min-w-6 items-center justify-center rounded-chip bg-signal-100 px-1.5 py-0.5 text-xs font-semibold tabular text-ink-900">
                            {{ $applicationsPending }}
                        </span>
                    @endif
                </div>

                @forelse ($applications as $application)
                    <div class="mt-3 flex items-start gap-3 rounded-control border border-ink-200 p-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[9px] bg-ink-900 font-display text-xs font-bold text-white">
                            {{ mb_strtoupper(mb_substr($application['organization'], 0, 2)) }}
                        </span>

                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold text-ink-900">{{ $application['organization'] }}</p>
                            <p class="mt-0.5 truncate text-sm text-ink-600">{{ $application['applicant'] }}</p>
                            <p class="mt-1 text-xs tabular text-ink-500">{{ $application['created_at'] }}</p>
                        </div>

                        <x-button
                            href="{{ url('/admin/pengajuan/'.$application['id']) }}"
                            variant="secondary"
                            size="sm"
                            class="shrink-0"
                        >
                            {{ __('admin.dashboard.panels.review') }}
                        </x-button>
                    </div>
                @empty
                    <div class="mt-4 rounded-control border border-dashed border-ink-200 px-4 py-6 text-center">
                        <p class="text-sm font-medium text-ink-900">{{ __('admin.dashboard.panels.applications_empty') }}</p>
                        <p class="mt-1 text-sm text-ink-500">{{ __('admin.dashboard.panels.applications_empty_hint') }}</p>
                    </div>
                @endforelse

                @if ($applications !== [])
                    <a href="{{ url('/admin/pengajuan') }}" class="mt-4 inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-cobalt-600 hover:text-cobalt-700">
                        {{ __('admin.dashboard.panels.applications_all') }}
                        <x-icon name="arrow-right" :size="16" />
                    </a>
                @endif
            </section>

            <section class="rounded-card border-[1.5px] border-ink-200 bg-surface p-5" aria-labelledby="judul-aktivitas">
                <h2 id="judul-aktivitas" class="font-display text-lg font-semibold tracking-tight">
                    {{ __('admin.dashboard.panels.activity') }}
                </h2>

                @if ($logs === [])
                    <div class="mt-4 rounded-control border border-dashed border-ink-200 px-4 py-6 text-center">
                        <p class="text-sm font-medium text-ink-900">{{ __('admin.dashboard.panels.activity_empty') }}</p>
                        <p class="mt-1 text-sm text-ink-500">{{ __('admin.dashboard.panels.activity_empty_hint') }}</p>
                    </div>
                @else
                    <ol class="mt-3 divide-y divide-ink-100">
                        @foreach ($logs as $log)
                            <li class="flex gap-3 py-2.5">
                                <span class="w-20 shrink-0 text-xs leading-5 tabular text-ink-500">{{ $log['time'] }}</span>

                                <div class="min-w-0">
                                    <p class="text-sm font-medium text-ink-900">{{ $log['action'] }}</p>
                                    <p class="mt-0.5 truncate text-xs text-ink-600">{{ $log['target'] }}</p>
                                    <p class="mt-0.5 truncate text-xs text-ink-500">{{ __('admin.dashboard.by_actor', ['name' => $log['actor']]) }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>
        </div>

        {{-- Akun dengan prodi tak dikenal (F-29) --}}
        <section class="mt-6 rounded-card border-[1.5px] border-ink-200 bg-surface p-5" aria-labelledby="judul-prodi">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 id="judul-prodi" class="font-display text-lg font-semibold tracking-tight">
                    {{ __('admin.dashboard.panels.unknown') }}
                </h2>

                @if ($unknownPrograms !== [])
                    <a href="{{ url('/admin/pengguna') }}" class="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-cobalt-600 hover:text-cobalt-700">
                        {{ __('admin.dashboard.panels.unknown_all') }}
                        <x-icon name="arrow-right" :size="16" />
                    </a>
                @endif
            </div>

            @if ($unknownPrograms === [])
                <p class="mt-3 flex items-center gap-2 rounded-control border border-mint-500 bg-mint-100 px-3 py-2.5 text-sm text-mint-700">
                    <x-icon name="check" :size="16" />
                    {{ __('admin.dashboard.panels.unknown_empty') }}
                </p>
            @else
                <p class="mt-2 text-sm leading-relaxed text-ink-600">{{ __('admin.dashboard.panels.unknown_hint') }}</p>

                <ul class="mt-3 divide-y divide-ink-100">
                    @foreach ($unknownPrograms as $account)
                        <li class="flex flex-wrap items-center gap-x-3 gap-y-1 py-2.5">
                            <span class="text-sm font-medium text-ink-900">{{ $account['name'] }}</span>
                            <span class="rounded-badge bg-ink-100 px-2 py-0.5 text-xs tabular text-ink-700">{{ $account['nim'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
@endsection
