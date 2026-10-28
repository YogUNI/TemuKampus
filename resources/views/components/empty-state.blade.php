@props(['title', 'body' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center gap-3 rounded-card border-[1.5px] border-dashed border-ink-200 bg-surface px-6 py-10 text-center']) }}>
    {{-- Ilustrasi geometris sederhana (motif tiket), bukan clipart (docs/04-DESIGN.md §9). --}}
    <svg
        width="88"
        height="64"
        viewBox="0 0 88 64"
        fill="none"
        class="text-ink-300"
        aria-hidden="true"
        focusable="false"
    >
        <path
            d="M6 16a6 6 0 0 0 6-6h64a6 6 0 0 0 6 6v10a6 6 0 0 0 0 12v10a6 6 0 0 0-6 6H12a6 6 0 0 0-6-6V38a6 6 0 0 0 0-12V16Z"
            stroke="currentColor"
            stroke-width="2"
            stroke-linejoin="round"
        />
        <path d="M56 10v44" stroke="currentColor" stroke-width="2" stroke-dasharray="4 5" stroke-linecap="round" />
        <circle cx="26" cy="26" r="4" stroke="currentColor" stroke-width="2" />
        <path d="M20 40h20" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
        <path d="M20 32h12" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
    </svg>

    <h2 class="font-display text-xl font-semibold text-ink-900">{{ $title }}</h2>

    @if ($body)
        <p class="max-w-prose text-sm text-ink-500">{{ $body }}</p>
    @endif

    @isset($action)
        <div class="mt-2">
            {{ $action }}
        </div>
    @endisset
</div>
