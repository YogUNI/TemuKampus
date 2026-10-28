{{--
    Pratinjau kartu event yang ikut berubah saat form diisi (F-10).
    Kelas visualnya sama dengan x-event-card supaya tidak ada dua gaya kartu.
--}}
<div class="rounded-card border-[1.5px] border-ink-200 bg-surface p-3">
    <p class="flex items-center gap-1.5 px-0.5 pb-2 text-xs font-medium text-ink-500">
        <x-icon name="eye" :size="14" />
        {{ __('event.wizard.nav.preview_label') }}
    </p>

    <div class="relative aspect-[4/5] w-full overflow-hidden rounded-[14px] border-[1.5px] border-ink-900">
        <template x-if="form.posterUrl">
            <img :src="form.posterUrl" alt="" class="h-full w-full object-cover">
        </template>

        <template x-if="!form.posterUrl">
            <div class="flex h-full w-full items-center justify-center bg-cobalt-500">
                <span class="font-display text-5xl font-bold tracking-tight text-white" x-text="previewInitials"></span>
            </div>
        </template>

        <span
            class="absolute left-2 top-2 rounded-badge bg-surface px-2 py-0.5 text-xs font-semibold text-ink-900"
            x-text="previewPrice"
        ></span>
    </div>

    <h3 class="mt-3 line-clamp-2 font-display text-base font-semibold leading-snug text-ink-900" x-text="previewTitle"></h3>
    <p class="mt-1 text-sm text-ink-600">{{ $organization->name }}</p>

    <div class="mt-2 space-y-1 text-xs text-ink-600">
        <p class="flex items-center gap-1.5">
            <x-icon name="calendar" :size="14" class="text-ink-400" />
            <span x-text="previewDate"></span>
        </p>
        <p class="flex items-center gap-1.5" x-show="previewTime" x-cloak>
            <x-icon name="clock" :size="14" class="text-ink-400" />
            <span x-text="previewTime"></span>
        </p>
        <p class="flex items-center gap-1.5">
            <x-icon name="map-pin" :size="14" class="text-ink-400" />
            <span x-text="previewPlace"></span>
        </p>
    </div>

    <div class="mt-3 flex flex-wrap gap-1.5 border-t border-ink-100 pt-3">
        <span class="inline-flex items-center rounded-badge border border-ink-900 bg-surface px-2 py-0.5 text-xs font-medium text-ink-900" x-text="previewFormat"></span>
        <span
            class="inline-flex items-center rounded-badge border border-ink-900 bg-surface px-2 py-0.5 text-xs font-medium text-ink-900"
            x-show="previewAudience"
            x-cloak
            x-text="previewAudience"
        ></span>
        <span class="inline-flex items-center rounded-badge border border-ink-500 bg-surface px-2 py-0.5 text-xs font-medium text-ink-600" x-text="previewQuota"></span>
        <span
            class="inline-flex items-center rounded-badge bg-cobalt-500 px-2 py-0.5 text-xs font-medium text-white"
            x-show="previewSkp"
            x-cloak
            x-text="previewSkp"
        ></span>
        <span
            class="inline-flex items-center rounded-badge border border-mint-500 bg-surface px-2 py-0.5 text-xs font-medium text-mint-700"
            x-show="form.certificate_provided"
            x-cloak
        >{{ __('event.wizard.preview.badge_certificate') }}</span>
    </div>
</div>
