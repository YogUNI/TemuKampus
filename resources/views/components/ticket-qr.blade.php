{{--
    Kartu QR tiket. Latar putih + quiet zone wajib: kamera ponsel gagal
    membaca QR yang menempel langsung ke warna latar.
--}}
<div {{ $attributes->merge(['class' => 'inline-flex flex-col items-center gap-2 rounded-[14px] border-[1.5px] border-ink-200 bg-surface p-3']) }}>
    <div class="[&>svg]:block [&>svg]:h-auto [&>svg]:w-full" style="width: {{ $size }}px; max-width: 100%;">
        {!! $svg !!}
    </div>
</div>
