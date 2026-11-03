{{-- Panel kanan langkah 2: ringkasan jadwal yang ikut berubah saat diisi. --}}
<div class="rounded-[18px] border-[1.5px] border-ink-200 bg-surface p-4">
    <div class="flex items-center justify-between gap-2">
        <p class="text-[13px] font-semibold text-ink-900">Ringkasan jadwal</p>
        <span class="flex h-7 w-7 items-center justify-center rounded-[8px] bg-cobalt-50 text-cobalt-600" aria-hidden="true">
            <x-icon name="calendar" :size="14" />
        </span>
    </div>

    <dl class="mt-3 space-y-3 text-[13px]">
        <div>
            <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-400">Mulai</dt>
            <dd class="mt-0.5 font-semibold text-ink-900" x-text="form.start_at
                ? new Date(form.start_at).toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }) + ' pukul ' + new Date(form.start_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB'
                : 'Belum diatur'"></dd>
        </div>

        <div>
            <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-400">Selesai</dt>
            <dd class="mt-0.5 font-semibold text-ink-900" x-text="form.end_at
                ? new Date(form.end_at).toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }) + ' pukul ' + new Date(form.end_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB'
                : 'Belum diatur'"></dd>
        </div>

        <div class="border-t border-ink-100 pt-2.5">
            <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-400">Pendaftaran ditutup</dt>
            <dd class="mt-0.5 font-semibold text-ink-900" x-text="form.registration_close_at
                ? new Date(form.registration_close_at).toLocaleDateString('id-ID', { weekday: 'short', day: 'numeric', month: 'short', year: 'numeric' }) + ' pukul ' + new Date(form.registration_close_at).toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit' }) + ' WIB'
                : 'Tanpa batas waktu'"></dd>
        </div>

        <div class="border-t border-ink-100 pt-2.5">
            <dt class="text-[11px] font-semibold uppercase tracking-wide text-ink-400">Format</dt>
            <dd class="mt-0.5 font-semibold text-ink-900" x-text="form.format === 'online' ? 'Daring' : (form.format === 'hybrid' ? 'Hibrida' : 'Tatap muka')"></dd>
        </div>
    </dl>

    <p class="mt-3 flex items-start gap-1.5 rounded-[10px] bg-paper px-2.5 py-2 text-[11px] leading-relaxed text-ink-500">
        <x-icon name="info" :size="12" class="mt-0.5 shrink-0" />
        Event harus berjadwal di masa depan dan punya poster sebelum bisa diterbitkan.
    </p>
</div>