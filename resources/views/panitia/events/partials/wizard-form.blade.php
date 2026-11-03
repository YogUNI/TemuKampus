@php
    /*
     * Teks yang dibutuhkan JavaScript (validasi ringan, ringkasan syarat,
     * pratinjau kartu) dikirim dari lang/id/event.php supaya tidak ada
     * string Indonesia yang ditulis ulang di app.js.
     */
    $i18n = [
        'steps' => [
            __('event.wizard.steps.info'),
            __('event.wizard.steps.schedule'),
            __('event.wizard.steps.participants'),
            __('event.wizard.steps.payment'),
        ],
        'required' => __('event.wizard.required'),
        'title_rule' => __('event.wizard.title_rule'),
        'online_rule' => __('event.wizard.online_rule'),
        'end_rule' => __('event.wizard.end_rule'),
        'restricted_rule' => __('event.wizard.restricted_rule'),
        'cohort_rule' => __('event.wizard.cohort_rule'),
        'slug_rule' => __('event.wizard.slug_rule'),
        'end_rule_days' => __('event.wizard.end_rule_days'),
        'md_bold' => __('event.wizard.md_bold'),
        'md_italic' => __('event.wizard.md_italic'),
        'md_list' => __('event.wizard.md_list'),
        'md_link' => __('event.wizard.md_link'),
        'summary_public' => __('event.wizard.participants.summary_public'),
        'summary_umb' => __('event.wizard.participants.summary_umb'),
        'summary_restricted' => __('event.wizard.participants.summary_restricted'),
        'summary_empty' => __('event.wizard.participants.summary_empty'),
        'cohort_from' => __('event.wizard.participants.cohort_from'),
        'cohort_until' => __('event.wizard.participants.cohort_until'),
        'cohort_between' => __('event.wizard.participants.cohort_between'),
        'cohort_single' => __('event.wizard.participants.cohort_single'),
        'empty_title' => __('event.wizard.preview.empty_title'),
        'empty_date' => __('event.wizard.preview.empty_date'),
        'empty_place' => __('event.wizard.preview.empty_place'),
        'badge_free' => __('event.wizard.preview.badge_free'),
        'badge_no_quota' => __('event.wizard.preview.badge_no_quota'),
        'badge_quota' => __('event.wizard.preview.badge_quota'),
        'format_offline' => __('event.wizard.schedule.format_offline'),
        'format_online' => __('event.wizard.schedule.format_online'),
        'format_hybrid' => __('event.wizard.schedule.format_hybrid'),
        'badge_skp' => __('event.wizard.preview.badge_skp'),
        'badge_audience_umb' => __('event.wizard.preview.badge_audience_umb'),
        'badge_audience_restricted' => __('event.wizard.preview.badge_audience_restricted'),
    ];
@endphp

<div x-data="eventWizard({{ Js::from($initial ?? []) }}, {{ Js::from($i18n) }})" class="mx-auto w-full max-w-[1180px]">

    {{-- Kepala halaman --}}
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
            <p class="text-xs font-medium text-ink-500">{{ __('event.wizard.organization') }}</p>
            <div class="mt-1.5 flex items-center gap-2">
                <span class="flex h-8 w-8 items-center justify-center rounded-[9px] bg-ink-900 font-display text-xs font-bold text-white">
                    {{ $organization->initials() }}
                </span>
                <span class="text-sm font-semibold text-ink-900">{{ $organization->name }}</span>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            @if (isset($event) && $event->hidden_at !== null)
                <span class="inline-flex items-center gap-1.5 rounded-badge border border-danger-700 bg-danger-100 px-2.5 py-1 text-sm font-medium text-danger-700">
                    <x-icon name="shield-alert" :size="14" />
                    Disembunyikan Superadmin
                </span>
            @elseif (isset($event) && $event->isCancelled())
                <span class="inline-flex items-center gap-1.5 rounded-badge border border-danger-700 bg-danger-100 px-2.5 py-1 text-sm font-medium text-danger-700">
                    <x-icon name="ban" :size="14" />
                    Dibatalkan
                </span>
            @elseif (isset($event) && $event->isPublished())
                <span class="inline-flex items-center gap-1.5 rounded-badge border border-mint-700 bg-mint-100 px-2.5 py-1 text-sm font-medium text-mint-700">
                    <x-icon name="check" :size="14" />
                    Dipublikasikan
                </span>
            @else
                <span class="inline-flex items-center gap-1.5 rounded-badge border border-amber-700 bg-amber-100 px-2.5 py-1 text-sm font-medium text-amber-700">
                    <x-icon name="info" :size="14" />
                    {{ __('event.wizard.draft_badge') }}
                </span>
            @endif

            @if (isset($event))
                <a
                    href="{{ route('organizer.events.preview', $event) }}"
                    class="inline-flex min-h-11 items-center gap-1.5 rounded-control border-[1.5px] border-ink-900 bg-surface px-3 py-1.5 text-sm font-semibold text-ink-900 transition hover:bg-ink-50"
                >
                    <x-icon name="eye" :size="16" />
                    Pratinjau & Publikasi
                </a>
            @endif
        </div>
    </div>

    @if (isset($event) && $event->hidden_at !== null)
        <div class="mt-4 flex items-start gap-3 rounded-control border-[1.5px] border-danger-500 bg-danger-50 p-4 text-sm text-danger-800">
            <x-icon name="shield-alert" :size="20" class="mt-0.5 shrink-0 text-danger-600" />
            <div>
                <p class="font-bold">Acara ini disembunyikan dari katalog oleh Superadmin (BR-15).</p>
                <p class="mt-1 text-ink-700"><strong>Alasan:</strong> {{ $event->hidden_reason ?: 'Tidak ada alasan yang dicatat.' }}</p>
                <p class="mt-1 text-xs text-ink-500">Tombol simpan dan publikasikan dinonaktifkan. Hubungi admin lewat menu Bantuan untuk peninjauan kembali.</p>
            </div>
        </div>
    @endif

    <div class="mt-4 flex items-start gap-2 rounded-control border-[1.5px] border-cobalt-200 bg-cobalt-50 p-3 text-sm leading-relaxed text-ink-700">
        <x-icon name="info" :size="16" class="mt-0.5 shrink-0 text-cobalt-600" />
        <p>{{ __('event.wizard.preview_note') }}</p>
    </div>

    @if (session('status'))
        <div role="status" class="mt-4 flex items-center gap-2 rounded-control border-[1.5px] border-mint-500 bg-mint-50 p-3 text-sm font-medium text-mint-700">
            <x-icon name="check" :size="16" class="text-mint-600" />
            <p>{{ session('status') }}</p>
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="mt-4 rounded-control border-[1.5px] border-danger-500 bg-danger-100 p-3 text-sm text-danger-700">
            <p class="flex items-center gap-1.5 font-medium">
                <x-icon name="triangle-alert" :size="16" />
                Ada yang perlu diperbaiki:
            </p>
            <ul class="mt-1 list-disc space-y-0.5 pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Stepper dengan penanda galat per langkah --}}
    <ol class="mt-5 flex flex-wrap items-center gap-x-1.5 gap-y-2" aria-label="Tahapan">
        <template x-for="(label, index) in steps" :key="index">
            <li class="flex items-center gap-2">
                <button
                    type="button"
                    x-on:click="goTo(index)"
                    x-bind:aria-current="step === index ? 'step' : null"
                    class="flex min-h-11 items-center gap-2 rounded-control px-1.5 text-left hover:bg-ink-100/60"
                >
                    <span
                        class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border-[1.5px] text-xs font-semibold tabular"
                        x-bind:class="stepHasError(index)
                            ? 'border-danger-500 bg-danger-100 text-danger-700'
                            : (index < step
                                ? 'border-mint-700 bg-mint-100 text-mint-700'
                                : (index === step
                                    ? 'border-cobalt-500 bg-cobalt-500 text-white'
                                    : 'border-ink-200 bg-surface text-ink-400'))"
                    >
                        <span x-show="stepHasError(index)" aria-hidden="true"><x-icon name="triangle-alert" :size="13" /></span>
                        <span x-show="!stepHasError(index) && index < step" aria-hidden="true"><x-icon name="check" :size="13" /></span>
                        <span x-show="!stepHasError(index) && index >= step" x-text="index + 1"></span>
                    </span>

                    <span
                        class="text-sm"
                        x-bind:class="index === step ? 'font-semibold text-ink-900' : 'text-ink-600'"
                        x-text="label"
                    ></span>
                </button>

                <span x-show="index < steps.length - 1" aria-hidden="true" class="h-px w-4 bg-ink-200 sm:w-8"></span>
            </li>
        </template>
    </ol>

    <p x-show="Object.keys(errors).length > 0" x-cloak class="mt-2 flex items-center gap-1.5 text-sm text-danger-600">
        <x-icon name="triangle-alert" :size="14" />
        {{ __('event.wizard.step_error') }}
    </p>

    <div class="mt-6 grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem] xl:items-start xl:gap-8">

        <form
            method="POST"
            action="{{ $mode === 'edit' ? route('organizer.events.update', $event) : route('organizer.events.store') }}"
            enctype="multipart/form-data"
            class="min-w-0 space-y-5"
        >
            @csrf
            @if (isset($mode) && $mode === 'edit')
                @method('PUT')
            @endif

            @include('panitia.events.steps.info')
            @include('panitia.events.steps.schedule')
            @include('panitia.events.steps.participants')
            @include('panitia.events.steps.payment')

            {{-- Navigasi langkah --}}
            <div class="sticky bottom-0 z-20 -mx-4 mt-2 flex flex-wrap items-center gap-2 border-t border-ink-200 bg-paper/95 px-4 py-3 backdrop-blur-sm sm:-mx-6 sm:px-6 xl:static xl:mx-0 xl:border-0 xl:bg-transparent xl:px-0 xl:py-0 xl:backdrop-blur-none">
                <x-button type="button" variant="secondary" x-show="step > 0" x-on:click="back()">
                    {{ __('event.wizard.nav.back') }}
                </x-button>

                <div class="ml-auto flex flex-wrap items-center gap-2">
                    <x-button
                        type="submit"
                        variant="secondary"
                        :disabled="isset($event) && $event->hidden_at !== null"
                    >
                        {{ __('event.wizard.nav.save_draft') }}
                    </x-button>

                    <x-button type="button" x-show="step < 3" x-on:click="next()">
                        {{ __('event.wizard.nav.next') }}
                    </x-button>

                    @if (isset($event))
                        <a
                            href="{{ route('organizer.events.preview', $event) }}"
                            x-show="step === 3"
                            class="inline-flex min-h-11 items-center gap-1.5 rounded-control bg-cobalt-500 px-4 py-2 text-sm font-semibold text-white transition hover:bg-cobalt-600 {{ $event->hidden_at !== null ? 'opacity-50 pointer-events-none' : '' }}"
                        >
                            <x-icon name="eye" :size="16" />
                            Pratinjau & Publikasikan
                        </a>
                    @else
                        <x-button
                            type="button"
                            x-show="step === 3"
                            disabled
                            title="{{ __('event.wizard.save_locked') }}"
                        >
                            {{ __('event.wizard.nav.publish') }}
                        </x-button>
                    @endif

                    <x-button
                        type="button"
                        variant="ghost"
                        class="xl:hidden"
                        x-on:click="$dispatch('open-modal', 'pratinjau-event')"
                    >
                        {{ __('event.wizard.nav.preview') }}
                    </x-button>
                </div>
            </div>
        </form>

        {{-- Panel kanan: berubah mengikuti langkah (poster → kartu event) --}}
        <aside class="hidden xl:sticky xl:top-6 xl:block">
            <div x-show="step === 0" class="space-y-4">
                @include('panitia.events.partials.poster-preview')
            </div>

            <div x-show="step === 1" x-cloak>
                @include('panitia.events.partials.schedule-summary')
            </div>

            <div x-show="step === 2" x-cloak>
                @include('panitia.events.partials.participants-panel')
            </div>

            <div x-show="step === 3" x-cloak>
                @include('panitia.events.partials.transfer-preview')
            </div>
        </aside>
    </div>

    {{-- Pratinjau kartu (mobile) — dibuka lewat tombol "Lihat pratinjau" --}}
    <x-modal name="pratinjau-event" :title="__('event.wizard.nav.preview_label')">
        @include('panitia.events.partials.preview')
    </x-modal>
</div>

