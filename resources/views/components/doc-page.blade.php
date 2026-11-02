@props([
    'title',
    'intro' => null,
    'badge' => null,
    'updated' => null,
    'toc' => [],
])

{{--
    Kerangka halaman dokumen (privasi, ketentuan, panduan): daftar isi di kiri
    yang menempel saat digulir, artikel selebar ±720 px supaya nyaman dibaca.
    Daftar isi tetap tampil di mobile sebagai kotak biasa di atas artikel.
--}}
<div class="mx-auto w-full max-w-[1200px] px-4 pb-20 pt-8 sm:px-6 lg:px-8">
    <div class="grid gap-8 lg:grid-cols-[216px_minmax(0,1fr)] lg:items-start lg:gap-14">

        @if ($toc !== [])
            <nav
                class="rounded-[16px] border-[1.5px] border-ink-200 bg-surface p-4 lg:sticky lg:top-24 lg:rounded-none lg:border-0 lg:bg-transparent lg:p-0"
                aria-label="Di halaman ini"
                x-data="docToc(@js(array_column($toc, 'id')))"
            >
                <p class="text-[13px] font-semibold text-ink-500">Di halaman ini</p>

                <ul class="mt-2 grid gap-0.5 lg:mt-3">
                    @foreach ($toc as $item)
                        <li>
                            <a
                                href="#{{ $item['id'] }}"
                                x-bind:aria-current="active === '{{ $item['id'] }}' ? 'true' : null"
                                x-bind:class="active === '{{ $item['id'] }}'
                                    ? 'bg-cobalt-50 text-ink-900 shadow-[inset_3px_0_0_var(--color-cobalt-500)]'
                                    : 'text-ink-500 hover:text-ink-900'"
                                class="block rounded-r-[6px] px-3 py-1.5 text-sm font-semibold transition-colors duration-150"
                            >
                                {{ $item['label'] }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif

        <article class="max-w-[720px]">
            @if ($badge)
                <p class="mb-3 inline-flex items-center gap-1.5 rounded-[8px] border-[1.5px] border-amber-700 bg-amber-100 px-2.5 py-1 text-[13px] font-bold text-amber-700">
                    <x-icon name="info" :size="14" />
                    {{ $badge }}
                </p>
            @endif

            <h1 class="font-display text-[30px] font-extrabold leading-[1.05] tracking-[-0.03em] sm:text-[42px]">
                {{ $title }}
            </h1>

            @if ($intro)
                <p class="mt-3 text-[17px] leading-relaxed text-ink-500">{{ $intro }}</p>
            @endif

            @if ($updated)
                <p class="mt-2 text-[13px] text-ink-400">Diperbarui {{ $updated }}</p>
            @endif

            <div class="doc-prose mt-8">
                {{ $slot }}
            </div>
        </article>
    </div>
</div>
