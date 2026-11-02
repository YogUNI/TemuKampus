@props([
    'code',
    'title',
    'message',
    'badge' => null,
    'primaryLabel' => 'Ke beranda',
    'primaryHref' => '/',
    'secondaryLabel' => null,
    'secondaryHref' => null,
])

{{--
    Halaman galat berdiri sendiri (docs/12 V6.3).

    Sengaja tidak memakai layouts.app: saat server error, layout itu memanggil
    auth(), Livewire, dan splash — semuanya berpotensi gagal lagi dan membuat
    halaman galat ikut rusak. Dokumen HTML-nya ditulis utuh di sini supaya
    halaman ini tetap tampil walau bagian lain aplikasi sedang bermasalah.
--}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>{{ $code }} — {{ $title }} — TemuKampus</title>
    <meta name="theme-color" content="{{ config('temukampus.brand_color') }}">
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-dvh flex-col bg-paper font-sans text-ink-900 antialiased">

    <header class="mx-auto flex w-full max-w-[1200px] items-center justify-between gap-4 px-4 py-5 sm:px-6 lg:px-8">
        <a href="{{ url('/') }}" class="flex items-center gap-2" aria-label="TemuKampus — ke beranda">
            <x-brand-mark :size="30" class="brand-mark" />
            <span class="font-display text-lg font-extrabold tracking-[-0.03em]">
                Temu<span class="font-medium">Kampus</span>
            </span>
        </a>

        <a
            href="{{ url('/bantuan') }}"
            class="inline-flex min-h-11 items-center text-sm font-semibold text-cobalt-600 hover:text-cobalt-700"
        >
            Bantuan
        </a>
    </header>

    <main class="mx-auto flex w-full max-w-[1200px] flex-1 flex-col items-center justify-center px-4 pb-14 pt-2 text-center sm:px-6 lg:px-8">

        {{-- Tiket sobek: kode galat dicetak besar, dengan cap miring di kanan. --}}
        <div
            class="ticket-shape shadow-ticket relative w-full max-w-[520px] -rotate-3 rounded-[24px] border-[1.5px] border-ink-900 bg-surface px-8 py-9 text-left"
            style="--notch-y: 50%"
        >
            <p class="text-sm text-ink-500">Kode galat</p>
            <p class="font-display text-[72px] font-extrabold leading-none tracking-[-0.04em] tabular text-ink-900 sm:text-[96px]">
                {{ $code }}
            </p>

            @if ($badge)
                <span class="absolute right-6 top-1/2 hidden -translate-y-1/2 rotate-[4deg] rounded-[12px] border-2 border-dashed border-ink-300 px-3.5 py-2.5 text-sm font-bold text-ink-500 sm:block">
                    {{ $badge }}
                </span>
            @endif
        </div>

        @if ($badge)
            <p class="mt-5 inline-flex rotate-[-1deg] rounded-[10px] border-2 border-dashed border-ink-300 px-3 py-1.5 text-[13px] font-bold text-ink-500 sm:hidden">
                {{ $badge }}
            </p>
        @endif

        <h1 class="mt-10 font-display text-[30px] font-extrabold leading-[1.05] tracking-[-0.03em] sm:mt-12 sm:text-[40px]">
            {{ $title }}
        </h1>

        <p class="mt-2.5 max-w-[460px] text-base leading-relaxed text-ink-500 sm:text-[18px]">
            {{ $message }}
        </p>

        <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
            <x-button :href="$primaryHref" weight="bold" class="h-12 rounded-[12px] px-6 text-[15px]">
                {{ $primaryLabel }}
            </x-button>

            @if ($secondaryLabel && $secondaryHref)
                <x-button :href="$secondaryHref" variant="secondary" weight="bold" class="h-12 rounded-[12px] px-6 text-[15px]">
                    {{ $secondaryLabel }}
                </x-button>
            @endif
        </div>

        <nav class="mt-10 flex flex-wrap items-center justify-center gap-x-6 gap-y-1" aria-label="Tautan bantuan">
            @foreach ([
                ['label' => 'Jelajahi acara', 'href' => url('/acara')],
                ['label' => 'Tiket saya', 'href' => url('/tiket')],
                ['label' => 'Pusat bantuan', 'href' => url('/bantuan')],
            ] as $link)
                <a href="{{ $link['href'] }}" class="inline-flex min-h-9 items-center text-sm font-semibold text-cobalt-600 hover:text-cobalt-700">
                    {{ $link['label'] }}
                </a>
            @endforeach
        </nav>
    </main>

    <footer class="border-t-[1.5px] border-ink-200 py-4">
        <p class="mx-auto w-full max-w-[1200px] px-4 text-xs text-ink-500 sm:px-6 lg:px-8">
            &copy; {{ date('Y') }} TemuKampus — Proyek Pemrograman Web Enterprise, Universitas Mercu Buana
        </p>
    </footer>
</body>
</html>
