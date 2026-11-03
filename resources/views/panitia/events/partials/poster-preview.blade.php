{{-- Panel kanan langkah 1: pratinjau poster 4:5 + tombol ganti (F-11). --}}
<div class="rounded-[18px] border-[1.5px] border-ink-200 bg-surface p-4">
    <div class="flex items-center justify-between gap-2">
        <p class="text-[13px] font-semibold text-ink-900">Pratinjau poster</p>
        <span class="text-[11px] font-medium text-ink-500">4:5</span>
    </div>

    <div class="mt-3 overflow-hidden rounded-[14px] border-[1.5px] border-ink-900 bg-ink-100">
        <div class="relative aspect-[4/5] w-full">
            <template x-if="form.posterUrl">
                <img :src="form.posterUrl" :alt="'Poster ' + (form.title || 'acara')" class="absolute inset-0 h-full w-full object-cover">
            </template>

            <template x-if="!form.posterUrl">
                <div class="absolute inset-0 flex flex-col justify-between bg-cobalt-500 p-4">
                    <span class="inline-flex w-fit items-center gap-1 rounded-full bg-white/15 px-2 py-0.5 text-[10px] font-bold uppercase tracking-wide text-white">
                        Poster
                    </span>
                    <div>
                        <p class="font-display text-[19px] font-extrabold leading-tight tracking-[-0.02em] text-white" x-text="form.title || 'Judul event kamu'"></p>
                        <p class="mt-1 text-[11px] text-white/70">Belum ada poster diunggah</p>
                    </div>
                </div>
            </template>

            {{-- Judul selalu terbaca di bawah poster, seperti kartu event publik --}}
            <div class="pointer-events-none absolute inset-x-0 bottom-0 bg-gradient-to-t from-ink-900/85 via-ink-900/40 to-transparent px-3 pb-3 pt-8">
                <p class="font-display text-[13px] font-extrabold leading-tight text-white" x-text="form.title || 'Judul event'"></p>
            </div>
        </div>
    </div>

    <p class="mt-2.5 text-[11px] leading-relaxed text-ink-500">
        {{ __('event.wizard.info.poster_hint') }}
    </p>

    <div class="mt-3 flex flex-wrap items-center gap-2">
        <label
            for="poster-input"
            class="inline-flex h-10 cursor-pointer items-center gap-1.5 rounded-[10px] border-[1.5px] border-ink-900 bg-surface px-3 text-[13px] font-bold text-ink-900 transition-colors duration-150 hover:bg-ink-100"
        >
            <x-icon name="upload" :size="14" />
            <span x-text="form.posterUrl ? '{{ __('event.wizard.info.poster_change') }}' : '{{ __('event.wizard.info.poster_pick') }}'">{{ __('event.wizard.info.poster_pick') }}</span>
        </label>

        <button
            type="button"
            x-show="form.posterUrl"
            x-cloak
            x-on:click="removePoster()"
            class="inline-flex h-10 items-center rounded-[10px] px-2.5 text-[13px] font-semibold text-danger-600 hover:bg-danger-100"
        >
            Hapus
        </button>
    </div>

    <p x-show="!form.posterUrl" x-cloak class="mt-2 flex items-center gap-1.5 text-[11px] font-medium text-signal-700">
        <x-icon name="info" :size="12" />
        {{ __('event.wizard.info.poster_required') }}
    </p>
</div>