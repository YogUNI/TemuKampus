@extends('layouts.app')

@section('title', 'Bantuan — TemuKampus')

@section('content')
    @php
        // Pertanyaan pertama dibuka secara default supaya polanya langsung terbaca.
        $firstOpen = $query === '' && $active === '';
    @endphp

    <div class="mx-auto w-full max-w-[1200px] px-4 pb-20 pt-8 sm:px-6 lg:px-8">

        {{-- Kepala halaman: satu pertanyaan besar, satu kolom cari. --}}
        <header class="text-center">
            <h1 class="font-display text-[34px] font-extrabold leading-[1.02] tracking-[-0.03em] sm:text-[52px]">
                Ada yang bisa dibantu?
            </h1>
            <p class="mx-auto mt-3 max-w-[46ch] text-[15px] leading-relaxed text-ink-500 sm:text-base">
                Cari jawaban di {{ $total }} pertanyaan, atau hubungi admin kalau belum ketemu.
            </p>
        </header>

        <form
            method="get"
            action="{{ route('pages.help') }}"
            role="search"
            class="ticket-shape mx-auto mt-6 flex h-16 w-full max-w-[560px] items-center gap-2 rounded-[20px] border-[1.5px] border-ink-900 bg-surface pl-5 pr-2 drop-shadow-[4px_4px_0_var(--color-ink-900)]"
        >
            <label for="cari-bantuan" class="sr-only">Cari bantuan</label>
            <span class="pointer-events-none text-ink-500">
                <x-icon name="search" :size="19" />
            </span>
            <input
                id="cari-bantuan"
                name="q"
                type="search"
                value="{{ $query }}"
                placeholder="Cari: NIM, bukti bayar, grup WhatsApp"
                class="h-full min-w-0 flex-1 border-0 bg-transparent text-base text-ink-900 placeholder:text-ink-500 focus:outline-none"
            >
            @if ($active !== '')
                <input type="hidden" name="kategori" value="{{ $active }}">
            @endif
            <button
                type="submit"
                class="inline-flex h-11 shrink-0 items-center justify-center rounded-[10px] bg-cobalt-500 px-4 text-[15px] font-bold text-white transition-colors duration-150 hover:bg-cobalt-600"
            >
                Cari
            </button>
        </form>

        {{-- Kategori bantuan: tautan sungguhan, jadi bisa dibagikan dan di-refresh. --}}
        <ul class="mt-8 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($categories as $category)
                @php
                    $isActive = $active === $category['slug'];
                @endphp

                <li>
                    <a
                        href="{{ route('pages.help', array_filter(['kategori' => $isActive ? null : $category['slug'], 'q' => $query !== '' ? $query : null])) }}"
                        @if ($isActive) aria-current="true" @endif
                        class="flex h-full items-start gap-3 rounded-[16px] border-[1.5px] p-4 transition-[background-color,border-color,transform] duration-150 hover:-translate-y-0.5 {{ $isActive ? 'border-ink-900 bg-cobalt-50' : 'border-ink-200 bg-surface hover:border-ink-900' }}"
                    >
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[10px] border-[1.5px] border-ink-900 bg-paper text-ink-900">
                            <x-icon :name="$category['icon']" :size="17" />
                        </span>

                        <span class="min-w-0">
                            <span class="block font-display text-[16px] font-extrabold tracking-[-0.01em] text-ink-900">
                                {{ $category['label'] }}
                            </span>
                            <span class="mt-0.5 block text-[13px] leading-snug text-ink-500">
                                {{ $category['description'] }}
                            </span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>

        <div class="mt-10 grid gap-6 lg:grid-cols-[minmax(0,1fr)_320px] lg:items-start lg:gap-8">

            {{-- Daftar pertanyaan --}}
            <div>
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="font-display text-[22px] font-extrabold tracking-[-0.02em] sm:text-[26px]">
                        @if ($query !== '')
                            Hasil untuk “{{ $query }}”
                        @elseif ($active !== '')
                            {{ collect($categories)->firstWhere('slug', $active)['label'] ?? 'Pertanyaan' }}
                        @else
                            Pertanyaan yang sering muncul
                        @endif
                    </h2>

                    <p class="text-sm text-ink-500">{{ count($items) }} jawaban</p>
                </div>

                @if ($query !== '' || $active !== '')
                    <a
                        href="{{ route('pages.help') }}"
                        class="mt-2 inline-flex min-h-9 items-center gap-1.5 text-sm font-semibold text-cobalt-600 hover:text-cobalt-700"
                    >
                        <x-icon name="rotate-ccw" :size="14" />
                        Hapus saringan
                    </a>
                @endif

                @if ($items === [])
                    <div class="mt-5 rounded-[16px] border-[1.5px] border-dashed border-ink-300 bg-surface p-8 text-center">
                        <p class="font-display text-[18px] font-extrabold text-ink-900">Belum ada yang cocok</p>
                        <p class="mt-1 text-sm leading-relaxed text-ink-500">
                            Coba kata kunci lain seperti “bukti bayar”, “NIM”, atau “batal”.
                        </p>
                        <a
                            href="{{ route('pages.help') }}"
                            class="mt-4 inline-flex h-11 items-center justify-center rounded-[10px] border-[1.5px] border-ink-900 bg-surface px-4 text-sm font-semibold text-ink-900 hover:bg-ink-100"
                        >
                            Lihat semua pertanyaan
                        </a>
                    </div>
                @else
                    <div class="mt-5 grid gap-3">
                        @foreach ($items as $item)
                            <details
                                class="group rounded-[14px] border-[1.5px] bg-surface transition-colors duration-150 {{ $firstOpen && $loop->first ? 'border-ink-900 shadow-sticker' : 'border-ink-200 hover:border-ink-400' }}"
                                @if ($firstOpen && $loop->first) open @endif
                            >
                                <summary class="flex cursor-pointer list-none items-start justify-between gap-4 px-5 py-4 text-left">
                                    <span class="min-w-0">
                                        <span class="block font-display text-[16px] font-extrabold leading-snug tracking-[-0.01em] text-ink-900">
                                            {{ $item['q'] }}
                                        </span>
                                        <span class="mt-0.5 block text-[12px] font-semibold text-ink-500">{{ $item['category'] }}</span>
                                    </span>

                                    <span class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full border-[1.5px] border-ink-900 text-ink-900">
                                        <x-icon name="plus" :size="13" class="group-open:hidden" />
                                        <x-icon name="minus" :size="13" class="hidden group-open:block" />
                                    </span>
                                </summary>

                                <p class="border-t-[1.5px] border-ink-100 px-5 py-4 text-[15px] leading-relaxed text-ink-700">
                                    {{ str_replace(':days', (string) $retentionDays, $item['a']) }}
                                </p>
                            </details>
                        @endforeach
                    </div>
                @endif
            </div>

            {{-- Kontak admin --}}
            <aside class="grid gap-4 lg:sticky lg:top-24">
                <div class="rounded-[18px] border-[1.5px] border-ink-900 bg-surface p-5 shadow-sticker">
                    <p class="font-display text-[20px] font-extrabold tracking-[-0.01em] text-ink-900">Belum ketemu?</p>
                    <p class="mt-1.5 text-sm leading-relaxed text-ink-500">
                        Tulis ke admin TemuKampus. Biasanya dibalas dalam {{ $replyDays }} hari kerja.
                    </p>

                    <a
                        href="mailto:{{ $supportEmail }}?subject=Bantuan%20TemuKampus"
                        class="mt-4 inline-flex h-12 w-full items-center justify-center gap-2 rounded-[12px] bg-cobalt-500 text-[15px] font-bold text-white transition-colors duration-150 hover:bg-cobalt-600"
                    >
                        <x-icon name="mail" :size="16" />
                        Hubungi admin
                    </a>

                    <p class="mt-2 text-center text-[13px] text-ink-500">{{ $supportEmail }}</p>
                </div>

                <div class="rounded-[16px] border-[1.5px] border-ink-200 bg-surface p-5">
                    <p class="text-[13px] font-semibold text-ink-500">Tautan berguna</p>
                    <ul class="mt-2.5 grid gap-1">
                        @foreach ([
                            ['label' => 'Kebijakan privasi', 'href' => route('pages.privacy')],
                            ['label' => 'Ketentuan layanan', 'href' => route('pages.terms')],
                            ['label' => 'Panduan penyelenggara', 'href' => route('pages.organizer-guide')],
                            ['label' => 'Tentang TemuKampus', 'href' => route('pages.about')],
                        ] as $link)
                            <li>
                                <a href="{{ $link['href'] }}" class="inline-flex min-h-9 items-center text-sm font-semibold text-cobalt-600 hover:text-cobalt-700">
                                    {{ $link['label'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </aside>
        </div>
    </div>
@endsection
