@props(['paginator'])

@php
    /*
     * Paginasi (docs/04-DESIGN.md §7): ringkas di mobile (halaman X dari Y),
     * nomor halaman muncul mulai 640 px.
     */
    $current = $paginator->currentPage();
    $last = $paginator->lastPage();
    $window = $paginator->getUrlRange(max(1, $current - 1), min($last, $current + 1));

    $linkBase = 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-control border-[1.5px] px-3 text-sm font-medium';
    $linkIdle = 'border-ink-200 bg-surface text-ink-700 hover:border-ink-400';
    $linkDisabled = 'pointer-events-none border-ink-200 bg-paper text-ink-400';
@endphp

@if ($paginator->hasPages())
    <nav aria-label="Navigasi halaman" {{ $attributes->merge(['class' => 'flex items-center justify-between gap-3']) }}>
        <a
            href="{{ $paginator->previousPageUrl() ?? '#' }}"
            @if ($paginator->onFirstPage()) aria-disabled="true" tabindex="-1" @endif
            class="{{ $linkBase }} {{ $paginator->onFirstPage() ? $linkDisabled : $linkIdle }} gap-1.5"
            rel="prev"
        >
            <x-icon name="arrow-left" :size="16" />
            <span class="hidden sm:inline">Sebelumnya</span>
        </a>

        <p class="text-sm text-ink-600 tabular sm:hidden">
            Halaman {{ $current }} dari {{ $last }}
        </p>

        <ul class="hidden items-center gap-1 sm:flex">
            @foreach ($window as $page => $url)
                <li>
                    <a
                        href="{{ $url }}"
                        @if ($page === $current) aria-current="page" @endif
                        class="{{ $linkBase }} {{ $page === $current ? 'border-ink-900 bg-ink-900 text-white' : $linkIdle }} tabular"
                    >{{ $page }}</a>
                </li>
            @endforeach
        </ul>

        <a
            href="{{ $paginator->nextPageUrl() ?? '#' }}"
            @if (! $paginator->hasMorePages()) aria-disabled="true" tabindex="-1" @endif
            class="{{ $linkBase }} {{ $paginator->hasMorePages() ? $linkIdle : $linkDisabled }} gap-1.5"
            rel="next"
        >
            <span class="hidden sm:inline">Berikutnya</span>
            <x-icon name="chevron-down" :size="16" class="hidden sm:block -rotate-90" />
        </a>
    </nav>
@endif
