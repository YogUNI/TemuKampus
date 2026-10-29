<nav aria-label="Navigasi panel" class="flex flex-col gap-1">
    @foreach ($items as $item)
        <a
            href="{{ $item['href'] }}"
            @if ($item['active']) aria-current="page" @endif
            class="flex min-h-11 items-center gap-3 rounded-control px-3 text-sm font-medium {{ $item['active'] ? 'bg-ink-900 text-white' : 'text-ink-700 hover:bg-ink-100' }}"
        >
            <x-icon :name="$item['icon']" :size="18" class="{{ $item['active'] ? 'text-white' : 'text-ink-500' }}" />
            <span>{{ $item['label'] }}</span>
            @if (! empty($item['badge']))
                <span class="ml-auto inline-flex items-center justify-center rounded-full bg-signal-500 px-2 py-0.5 text-xs font-bold text-ink-900">
                    {{ $item['badge'] }}
                </span>
            @endif
        </a>
    @endforeach
</nav>
