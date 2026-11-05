{{-- Panel langkah 1: poster 4:5 + tombol ganti/sesuaikan (F-11), sesuai desain. --}}
<div class="rounded-[20px] border-[1.5px] border-ink-200 bg-surface p-5">
    <div class="mb-3 flex items-center justify-between">
        <p class="text-[14px] font-semibold text-ink-900">{{ __('event.wizard.info.poster') }}</p>
        <template x-if="form.posterUrl">
            <button
                type="button"
                x-on:click="removePoster()"
                class="inline-flex items-center gap-1 text-[12px] font-semibold text-danger-600 hover:text-danger-700 transition-colors"
            >
                <x-icon name="trash-2" :size="13" />
                <span>Hapus</span>
            </button>
        </template>
    </div>

    <div class="relative aspect-[4/5] w-full overflow-hidden rounded-[14px] border-2 border-dashed border-ink-900 bg-cobalt-500" aria-hidden="true">
        {{-- Poster asli (bila sudah dipilih) --}}
        <template x-if="form.posterUrl">
            <img :src="form.posterUrl" :alt="'Poster ' + (form.title || 'acara')" class="absolute inset-0 h-full w-full object-cover">
        </template>

        {{-- Placeholder ala desain: lingkaran oranye + kotak garis putih + judul --}}
        <template x-if="!form.posterUrl">
            <div class="absolute inset-0">
                <span class="absolute -right-8 -top-8 h-32 w-32 rounded-full bg-signal-500"></span>
                <span class="absolute left-3.5 top-4 h-11 w-11 rounded-[12px] border-[3px] border-white"></span>
                <span class="absolute inset-x-3.5 bottom-4 font-display text-[22px] font-extrabold leading-none tracking-[-0.02em] text-white" x-text="previewInitials"></span>
            </div>
        </template>

        {{-- Judul selalu tampil di bawah, seperti kartu event publik --}}
        <div class="pointer-events-none absolute inset-x-3.5 bottom-3.5 flex items-end justify-between gap-3">
            <p class="font-display text-[22px] font-extrabold leading-[1.05] tracking-[-0.02em] text-white" x-text="form.title || 'Judul event'"></p>
        </div>
    </div>

    <p class="mt-2.5 text-[13px] leading-relaxed text-ink-500">
        {{ __('event.wizard.info.poster_hint') }}
    </p>

    <div class="mt-3 flex flex-col gap-2">
        <label
            for="poster-input"
            class="inline-flex h-12 cursor-pointer items-center justify-center gap-2 rounded-[12px] border-[1.5px] border-ink-900 bg-surface px-5 text-[15px] font-bold text-ink-900 transition-colors duration-150 hover:bg-ink-100"
        >
            <x-icon name="upload" :size="16" />
            <span x-text="form.posterUrl
                ? '{{ __('event.wizard.info.poster_change') }}'
                : '{{ __('event.wizard.info.poster_pick') }}'">{{ __('event.wizard.info.poster_pick') }}</span>
        </label>

        <template x-if="form.posterUrl && cropImageSrc">
            <button
                type="button"
                x-on:click="cropModalOpen = true"
                class="inline-flex h-10 items-center justify-center gap-1.5 rounded-[10px] border border-ink-300 bg-paper px-4 text-[13px] font-bold text-ink-700 transition-colors hover:border-ink-900 hover:bg-ink-100 hover:text-ink-900"
            >
                <x-icon name="crop" :size="14" />
                <span>Sesuaikan Potongan (4:5)</span>
            </button>
        </template>
    </div>

    <p x-show="!form.posterUrl" x-cloak class="mt-2 flex items-center gap-1.5 text-[12px] font-medium text-ink-500">
        <x-icon name="info" :size="12" class="text-ink-400" />
        {{ __('event.wizard.info.poster_required') }}
    </p>
</div>