{{-- Panel kanan langkah 4: pratinjau nominal transfer yang dilihat peserta. --}}
<div class="rounded-[18px] border-[1.5px] border-ink-200 bg-surface p-4">
    <div class="flex items-center justify-between gap-2">
        <p class="text-[13px] font-semibold text-ink-900">Yang dilihat peserta</p>
        <span class="flex h-7 w-7 items-center justify-center rounded-[8px] bg-cobalt-50 text-cobalt-600" aria-hidden="true">
            <x-icon name="wallet" :size="14" />
        </span>
    </div>

    <div x-show="!form.is_paid" class="mt-3 rounded-[12px] border-[1.5px] border-mint-500 bg-mint-50 p-3.5">
        <p class="text-[12px] font-semibold text-mint-700">Event gratis</p>
        <p class="mt-1 text-[13px] leading-relaxed text-ink-700">
            Peserta tidak perlu mengunggah bukti bayar — pendaftaran langsung masuk antrean verifikasi panitia.
        </p>
    </div>

    <div x-show="form.is_paid" x-cloak>
        <div class="mt-3 rounded-[12px] border-[1.5px] border-ink-900 bg-paper p-3.5">
            <p class="text-[11px] font-semibold uppercase tracking-wide text-ink-500">Transfer tepat sebesar</p>
            <p class="mt-1 font-display text-[26px] font-extrabold leading-none tracking-[-0.02em] tabular text-ink-900" x-text="paymentPreviewText"></p>
            <p class="mt-1.5 text-[11px] leading-relaxed text-ink-500">
                Harga <span class="font-semibold text-ink-900" x-text="previewPrice"></span>
                <span x-show="form.use_unique_code">+ kode unik 137</span>
            </p>
        </div>

        <dl class="mt-3 space-y-2 text-[12.5px]">
            <div class="flex items-start justify-between gap-3">
                <dt class="text-ink-500">Bank</dt>
                <dd class="max-w-[60%] text-right font-semibold text-ink-900" x-text="form.payment_bank_name || 'Belum diisi'"></dd>
            </div>
            <div class="flex items-start justify-between gap-3">
                <dt class="text-ink-500">Nomor rekening</dt>
                <dd class="font-semibold tabular text-ink-900" x-text="form.payment_account_number || 'Belum diisi'"></dd>
            </div>
            <div class="flex items-start justify-between gap-3">
                <dt class="text-ink-500">Atas nama</dt>
                <dd class="max-w-[60%] text-right font-semibold text-ink-900" x-text="form.payment_account_name || 'Belum diisi'"></dd>
            </div>
        </dl>

        <button
            type="button"
            x-show="paymentPreviewTotal > 0"
            x-on:click="copyPaymentPreview()"
            class="mt-3 inline-flex h-9 w-full items-center justify-center gap-1.5 rounded-[9px] border-[1.5px] border-ink-200 text-[12px] font-semibold text-ink-800 transition-colors duration-150 hover:border-ink-900 hover:bg-ink-100"
        >
            <x-icon name="copy" :size="13" />
            <span x-text="form.copiedPaymentPreview ? 'Tersalin' : 'Salin nominal'"></span>
        </button>
    </div>

    <p class="mt-3 flex items-start gap-1.5 rounded-[10px] bg-paper px-2.5 py-2 text-[11px] leading-relaxed text-ink-500">
        <x-icon name="lock" :size="12" class="mt-0.5 shrink-0" />
        Harga dan status berbayar terkunci setelah ada pendaftar pertama.
    </p>
</div>