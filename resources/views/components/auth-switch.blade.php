@props(['active'])

@php
    /*
     * Sakelar Masuk / Daftar (F-01, F-02). Dua tautan sungguhan, bukan tab palsu:
     * tiap halaman tetap punya URL sendiri sehingga bisa dibagikan dan di-refresh.
     */
    $items = [
        'login' => ['label' => __('auth.switch.login'), 'url' => url('/login')],
        'register' => ['label' => __('auth.switch.register'), 'url' => url('/register')],
    ];
@endphp

<nav aria-label="{{ __('auth.switch.label') }}" class="flex gap-1 rounded-control border-[1.5px] border-ink-200 bg-paper p-1">
    @foreach ($items as $key => $item)
        <a
            href="{{ $item['url'] }}"
            @if ($key === $active) aria-current="page" @endif
            class="flex min-h-11 flex-1 items-center justify-center rounded-[10px] px-4 text-sm font-medium transition-colors duration-150 {{ $key === $active ? 'bg-ink-900 text-white shadow-sticker' : 'text-ink-600 hover:bg-surface hover:text-ink-900' }}"
        >
            {{ $item['label'] }}
        </a>
    @endforeach
</nav>
