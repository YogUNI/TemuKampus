{{-- Strip kategori: jalan pintas ke katalog yang sudah tersaring (F-15). --}}
@php
    // Ikon per kategori; slug yang tidak dikenal memakai ikon tiket.
    $categoryIcons = [
        'seminar' => 'presentation',
        'workshop' => 'layers',
        'lomba' => 'trophy',
        'rekrutmen-kepanitiaan' => 'users',
        'pelatihan' => 'graduation-cap',
        'olahraga' => 'activity',
        'seni-budaya' => 'palette',
        'sosial' => 'share-2',
    ];
@endphp

@if ($categories->isNotEmpty())
    <section class="mx-auto w-full max-w-[1200px] px-4 pb-4 pt-6 sm:px-6 lg:px-8" aria-labelledby="judul-kategori">
        <div class="flex items-end justify-between gap-4" data-reveal="0">
            <div>
                <h2 id="judul-kategori" class="font-display text-2xl font-extrabold tracking-[-0.02em] sm:text-[30px]">
                    Telusuri per kategori
                </h2>
                <p class="mt-1 text-sm text-ink-500 sm:text-[15px]">Mulai dari jenis acara yang paling sering kamu cari.</p>
            </div>

            <a
                href="{{ url('/acara') }}"
                class="inline-flex min-h-11 shrink-0 items-center text-[15px] font-semibold text-cobalt-600 underline decoration-cobalt-500/40 underline-offset-4 hover:text-cobalt-700"
            >
                Semua acara
            </a>
        </div>

        <ul class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            @foreach ($categories as $category)
                <li data-reveal="{{ 40 + $loop->index * 50 }}">
                    <a
                        href="{{ url('/acara?kategori='.$category->slug) }}"
                        class="group flex h-full flex-col justify-between gap-6 rounded-[16px] border-[1.5px] border-ink-900 bg-surface p-4 transition-[transform,background-color,filter] duration-150 hover:-translate-y-0.5 hover:bg-cobalt-50 hover:drop-shadow-[4px_4px_0_var(--color-ink-900)] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500"
                    >
                        <span class="flex h-10 w-10 items-center justify-center rounded-[11px] border-[1.5px] border-ink-900 bg-paper text-ink-900 transition-colors duration-150 group-hover:bg-cobalt-500 group-hover:text-white">
                            <x-icon :name="$categoryIcons[$category->slug] ?? 'ticket'" :size="18" />
                        </span>

                        <span class="block">
                            <span class="line-clamp-2 block font-display text-[15px] font-extrabold leading-snug tracking-[-0.01em] text-ink-900">
                                {{ $category->name }}
                            </span>
                            <span class="mt-0.5 block text-[13px] text-ink-500">
                                {{ $category->events_count }} acara
                            </span>
                        </span>
                    </a>
                </li>
            @endforeach
        </ul>
    </section>
@endif
