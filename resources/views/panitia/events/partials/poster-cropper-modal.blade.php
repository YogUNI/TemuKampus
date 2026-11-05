{{--
    Modal Pemotongan Poster Interaktif (Solusi 1):
    Memungkinkan panitia mengunggah foto apa saja (landscape, square, resolusi bebas)
    dan menyesuaikan komposisi ke rasio standar 4:5 secara visual sebelum disimpan.
--}}
<div
    x-show="cropModalOpen"
    x-cloak
    x-transition:enter="transition ease-out duration-200"
    x-transition:enter-start="opacity-0"
    x-transition:enter-end="opacity-100"
    x-transition:leave="transition ease-in duration-150"
    x-transition:leave-start="opacity-100"
    x-transition:leave-end="opacity-0"
    x-on:keydown.escape.window="if (cropModalOpen) cancelCrop()"
    class="fixed inset-0 z-50 flex items-center justify-center bg-ink-950/70 p-3 sm:p-5 backdrop-blur-xs"
    role="dialog"
    aria-modal="true"
    aria-labelledby="crop-modal-title"
>
    <div
        x-show="cropModalOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0 scale-95 translate-y-3"
        x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0"
        x-transition:leave-end="opacity-0 scale-95 translate-y-3"
        x-on:click.outside="cancelCrop()"
        class="w-full max-w-[460px] max-h-[92vh] overflow-y-auto rounded-[20px] border-[1.5px] border-ink-900 bg-surface p-5 shadow-[6px_6px_0_0_var(--color-ink-900)]"
    >
        {{-- Header Modal --}}
        <div class="flex items-center justify-between gap-3 border-b border-ink-100 pb-3.5">
            <div class="flex items-center gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-[10px] border-[1.5px] border-cobalt-600 bg-cobalt-50 text-cobalt-600">
                    <x-icon name="crop" :size="20" />
                </div>
                <div>
                    <h3 id="crop-modal-title" class="font-display text-[17px] font-extrabold leading-tight text-ink-900">
                        Sesuaikan Ukuran Poster
                    </h3>
                    <p class="text-[12px] font-medium text-ink-500">
                        Geser & atur zoom agar pas di rasio 4:5
                    </p>
                </div>
            </div>

            <button
                type="button"
                x-on:click="cancelCrop()"
                class="inline-flex h-8 w-8 items-center justify-center rounded-[8px] text-ink-400 hover:bg-ink-100 hover:text-ink-900 transition-colors"
                aria-label="Tutup"
            >
                <x-icon name="x" :size="18" />
            </button>
        </div>

        {{-- Area Viewport Crop (Aspek Rasio 4:5) --}}
        <div class="mt-4 flex flex-col items-center">
            <div
                x-ref="cropViewport"
                x-on:mousedown="startCropDrag($event)"
                x-on:touchstart="startCropDrag($event)"
                x-on:wheel.prevent="onCropWheel($event)"
                class="relative aspect-[4/5] w-full max-w-[280px] sm:max-w-[300px] overflow-hidden rounded-[14px] border-2 border-ink-900 bg-ink-950 shadow-inner select-none cursor-grab active:cursor-grabbing touch-none"
                title="Klik dan seret untuk memindahkan gambar, atau gunakan scroll mouse untuk memperbesar/memperkecil"
            >
                {{-- Gambar yang digeser & diperbesar --}}
                <template x-if="cropImageSrc">
                    <img
                        :src="cropImageSrc"
                        :style="cropTransformStyle"
                        alt="Crop preview"
                        class="pointer-events-none select-none"
                        draggable="false"
                    >
                </template>

                {{-- Garis Panduan Grid Komposisi (Rule of Thirds) --}}
                <div class="pointer-events-none absolute inset-0 grid grid-cols-3 grid-rows-3 border border-white/20">
                    <div class="border-r border-b border-white/20"></div>
                    <div class="border-r border-b border-white/20"></div>
                    <div class="border-b border-white/20"></div>
                    <div class="border-r border-b border-white/20"></div>
                    <div class="border-r border-b border-white/20"></div>
                    <div class="border-b border-white/20"></div>
                    <div class="border-r border-b border-white/20"></div>
                    <div class="border-r border-b border-white/20"></div>
                    <div></div>
                </div>

                {{-- Indikator Rasio & Dimensi Standar --}}
                <div class="pointer-events-none absolute bottom-2 right-2 rounded-full bg-ink-900/80 px-2.5 py-0.5 text-[10.5px] font-bold text-white shadow-2xs backdrop-blur-xs">
                    4:5 (1080×1350)
                </div>

                {{-- Petunjuk Geser / Drag --}}
                <div class="pointer-events-none absolute left-2 top-2 rounded-full bg-ink-900/60 px-2 py-0.5 text-[10px] font-medium text-white/90 backdrop-blur-xs">
                    Tarik untuk menggeser
                </div>
            </div>
        </div>

        {{-- Kontrol Zoom & Penyesuaian --}}
        <div class="mt-4 rounded-[12px] border-[1.5px] border-ink-200 bg-paper p-3">
            <div class="flex items-center justify-between text-[12px] font-bold text-ink-700">
                <span class="flex items-center gap-1.5">
                    <x-icon name="zoom-in" :size="14" class="text-ink-500" />
                    Tingkat Zoom
                </span>
                <span class="tabular font-extrabold text-cobalt-600" x-text="Math.round(cropZoom * 100) + '%'">100%</span>
            </div>

            <div class="mt-2 flex items-center gap-2">
                <button
                    type="button"
                    x-on:click="zoomOut()"
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] border border-ink-300 bg-surface text-ink-700 hover:border-ink-900 hover:bg-ink-100 transition-colors"
                    title="Perkecil"
                >
                    <x-icon name="minus" :size="14" />
                </button>

                <input
                    type="range"
                    min="1"
                    max="3"
                    step="0.01"
                    x-model.number="cropZoom"
                    x-on:input="onZoomSliderInput()"
                    class="h-2 w-full accent-cobalt-600 cursor-pointer"
                    aria-label="Atur zoom poster"
                >

                <button
                    type="button"
                    x-on:click="zoomIn()"
                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-[8px] border border-ink-300 bg-surface text-ink-700 hover:border-ink-900 hover:bg-ink-100 transition-colors"
                    title="Perbesar"
                >
                    <x-icon name="plus" :size="14" />
                </button>
            </div>
        </div>

        {{-- Tombol Tindakan Bawah --}}
        <div class="mt-4 flex items-center justify-between gap-2 border-t border-ink-100 pt-3.5">
            <button
                type="button"
                x-on:click="resetCropPosition()"
                class="inline-flex items-center gap-1.5 rounded-[10px] border border-ink-300 bg-surface px-3 py-2 text-[12.5px] font-bold text-ink-700 hover:bg-ink-100 hover:border-ink-900 transition-colors"
                title="Pusatkan kembali gambar"
            >
                <x-icon name="rotate-ccw" :size="13" />
                Pusatkan
            </button>

            <div class="flex items-center gap-2">
                <button
                    type="button"
                    x-on:click="cancelCrop()"
                    class="rounded-[10px] border-[1.5px] border-ink-300 px-3.5 py-2 text-[13px] font-bold text-ink-700 hover:bg-ink-100 transition-colors"
                >
                    Batal
                </button>

                <button
                    type="button"
                    x-on:click="applyCrop()"
                    :disabled="cropProcessing"
                    class="inline-flex items-center gap-1.5 rounded-[10px] border-[1.5px] border-ink-900 bg-cobalt-600 px-4 py-2 text-[13px] font-bold text-white shadow-xs hover:bg-cobalt-700 disabled:opacity-50 transition-colors"
                >
                    <template x-if="!cropProcessing">
                        <span class="flex items-center gap-1.5">
                            <x-icon name="check" :size="15" />
                            Gunakan Poster
                        </span>
                    </template>
                    <template x-if="cropProcessing">
                        <span class="flex items-center gap-1.5">
                            <x-icon name="loader" :size="15" class="animate-spin" />
                            Memproses...
                        </span>
                    </template>
                </button>
            </div>
        </div>
    </div>
</div>

