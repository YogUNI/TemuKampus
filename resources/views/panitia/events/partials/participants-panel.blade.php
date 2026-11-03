{{-- Panel kanan langkah 3: kartu event + syarat peserta yang hidup. --}}
@include('panitia.events.partials.preview')

<div class="mt-4 rounded-[18px] border-[1.5px] border-ink-200 bg-surface p-4">
    <p class="text-[13px] font-semibold text-ink-900">Syarat peserta</p>

    <dl class="mt-2.5 space-y-2 text-[13px]">
        <div class="flex items-start justify-between gap-3">
            <dt class="text-ink-500">Audiens</dt>
            <dd class="max-w-[60%] text-right font-semibold text-ink-900" x-text="form.audience === 'restricted' ? 'Terbatas' : (form.audience === 'umb_only' ? 'Mahasiswa UMB' : 'Umum')"></dd>
        </div>
        <div class="flex items-start justify-between gap-3">
            <dt class="text-ink-500">Kuota</dt>
            <dd class="font-semibold tabular text-ink-900" x-text="Number(form.quota) > 0 ? form.quota + ' peserta' : 'Tanpa batas'"></dd>
        </div>
        <div class="flex items-start justify-between gap-3">
            <dt class="text-ink-500">Poin SKP</dt>
            <dd class="font-semibold tabular text-ink-900" x-text="Number(form.skp_points) > 0 ? form.skp_points + ' SKP' : '—'"></dd>
        </div>
        <div class="flex items-start justify-between gap-3">
            <dt class="text-ink-500">Sertifikat</dt>
            <dd class="font-semibold text-ink-900" x-text="form.certificate_provided ? 'Tersedia' : 'Tidak ada'"></dd>
        </div>
    </dl>

    <p class="mt-3 rounded-[10px] bg-paper px-2.5 py-2 text-[11px] leading-relaxed text-ink-500">
        Kuota menghitung pendaftaran yang menunggu verifikasi, perlu revisi, dan terkonfirmasi.
    </p>
</div>