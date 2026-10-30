@php
    /** @var \Illuminate\Pagination\LengthAwarePaginator $paginator */
    $current = $paginator->currentPage();
    $last = $paginator->lastPage();
    $window = $paginator->getUrlRange(max(1, $current - 1), min($last, $current + 1));

    $linkBase = 'inline-flex min-h-11 min-w-11 items-center justify-center rounded-control border-[1.5px] px-3 text-sm font-medium transition-colors';
    $linkIdle = 'border-ink-200 bg-surface text-ink-700 hover:border-ink-400';
    $linkDisabled = 'pointer-events-none border-ink-200 bg-paper text-ink-400';
@endphp

@if ($paginator->hasPages())
    <nav aria-label="Navigasi halaman" class="flex items-center justify-between gap-3">
        {{-- Tombol Sebelumnya --}}
        @if ($paginator->onFirstPage())
            <span class="{{ $linkBase }} {{ $linkDisabled }} gap-1.5" aria-disabled="true">
                <x-icon name="arrow-left" :size="16" />
                <span class="hidden sm:inline">Sebelumnya</span>
            </span>
        @else
            <button
                type="button"
                wire:click="previousPage('page')"
                wire:loading.attr="disabled"
                class="{{ $linkBase }} {{ $linkIdle }} gap-1.5"
                rel="prev"
            >
                <x-icon name="arrow-left" :size="16" />
                <span class="hidden sm:inline">Sebelumnya</span>
            </button>
        @endif

        {{-- Indikator Mobile --}}
        <p class="text-sm text-ink-600 tabular sm:hidden">
            Halaman {{ $current }} dari {{ $last }}
        </p>

        {{-- Nomor Halaman Desktop --}}
        <ul class="hidden items-center gap-1 sm:flex">
            @foreach ($window as $page => $url)
                <li>
                    @if ($page === $current)
                        <span
                            aria-current="page"
                            class="{{ $linkBase }} border-ink-900 bg-ink-900 text-white tabular"
                        >
                            {{ $page }}
                        </span>
                    @else
                        <button
                            type="button"
                            wire:click="gotoPage({{ $page }}, 'page')"
                            wire:loading.attr="disabled"
                            class="{{ $linkBase }} {{ $linkIdle }} tabular"
                        >
                            {{ $page }}
                        </button>
                    @endif
                </li>
            @endforeach
        </ul>

        {{-- Tombol Berikutnya --}}
        @if ($paginator->hasMorePages())
            <button
                type="button"
                wire:click="nextPage('page')"
                wire:loading.attr="disabled"
                class="{{ $linkBase }} {{ $linkIdle }} gap-1.5"
                rel="next"
            >
                <span class="hidden sm:inline">Berikutnya</span>
                <x-icon name="chevron-down" :size="16" class="hidden sm:block -rotate-90" />
            </button>
        @else
            <span class="{{ $linkBase }} {{ $linkDisabled }} gap-1.5" aria-disabled="true">
                <span class="hidden sm:inline">Berikutnya</span>
                <x-icon name="chevron-down" :size="16" class="hidden sm:block -rotate-90" />
            </span>
        @endif
    </nav>
@endif

