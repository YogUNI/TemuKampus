@props(['event', 'featured' => false])

@php
    /*
     * Kartu event (docs/04-DESIGN.md §7): poster 4:5, badge di baris atas,
     * judul maksimal 2 baris, organisasi, tanggal. Seluruh kartu adalah tautan.
     * Tanpa poster (data awal) dipakai komposisi geometris bertakik tiket —
     * bukan kotak abu placeholder.
     *
     * Kuota: kirim event dengan `withCount(['registrations as registrations_count'
     * => fn ($q) => $q->active()])` agar tidak N+1.
     */
    $remaining = $event->quota === null ? null : max(0, $event->quota - $event->registrationsCount);
    $isFull = $remaining === 0;

    $tones = [
        ['bg' => 'bg-cobalt-500', 'text' => 'text-white', 'mark' => 'text-white/15'],
        ['bg' => 'bg-ink-900', 'text' => 'text-white', 'mark' => 'text-white/15'],
        ['bg' => 'bg-mint-100', 'text' => 'text-mint-700', 'mark' => 'text-mint-500/30'],
        ['bg' => 'bg-signal-100', 'text' => 'text-ink-900', 'mark' => 'text-signal-500/40'],
    ];
    $tone = $tones[$event->id % count($tones)];

    $initials = collect(explode(' ', $event->organization->name))
        ->reject(fn (string $word): bool => in_array(mb_strtolower($word), ['dan', 'of'], true))
        ->take(2)
        ->map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)))
        ->implode('');

    $cardClasses = 'group flex h-full flex-col overflow-hidden rounded-card border-[1.5px] border-ink-200 bg-surface '
        .'transition-[transform,border-color,box-shadow] duration-200 ease-snap '
        .'hover:-translate-y-0.5 hover:border-cobalt-500 focus-visible:border-cobalt-500 '
        .($featured ? 'shadow-sticker' : '');
@endphp

<a href="{{ url('/e/'.$event->slug) }}" {{ $attributes->merge(['class' => $cardClasses]) }}>
    <div class="relative aspect-[4/5] w-full overflow-hidden {{ $tone['bg'] }}">
        @if ($event->poster_path)
            <img
                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($event->poster_path) }}"
                alt="Poster {{ $event->title }}"
                class="h-full w-full object-cover"
                loading="lazy"
            >
        @else
            <span class="pointer-events-none absolute -right-8 -top-8 block {{ $tone['mark'] }}" aria-hidden="true">
                <x-icon name="ticket" stroke="1" :size="132" class="rotate-12" />
            </span>
            <span class="pointer-events-none absolute -bottom-10 -left-6 block {{ $tone['mark'] }}" aria-hidden="true">
                <x-icon name="ticket" stroke="1" :size="96" class="-rotate-12" />
            </span>
            <span class="absolute inset-0 flex items-center justify-center font-display text-5xl font-bold tracking-tight {{ $tone['text'] }}">
                {{ $initials }}
            </span>
        @endif

        @if ($isFull)
            <span class="absolute right-3 top-3">
                <x-badge tone="danger">Penuh</x-badge>
            </span>
        @elseif ($remaining !== null && $remaining <= 10)
            <span class="absolute right-3 top-3">
                <x-badge tone="signal">Sisa {{ $remaining }}</x-badge>
            </span>
        @endif
    </div>

    <div class="flex flex-1 flex-col gap-2 p-4">
        <div class="flex flex-wrap items-center gap-1.5">
            @if ($event->is_paid)
                <x-badge tone="ink">{{ \App\Support\Rupiah::format($event->price) }}</x-badge>
            @else
                <x-badge tone="mint">Gratis</x-badge>
            @endif

            @if ($event->skp_points > 0)
                <x-badge tone="cobalt">SKP {{ $event->skp_points }}</x-badge>
            @endif

            @if ($event->audience === \App\Enums\Audience::Restricted)
                <x-badge tone="outline">Khusus</x-badge>
            @endif
        </div>

        <h3 class="line-clamp-2 font-display text-base font-semibold leading-snug text-ink-900">
            {{ $event->title }}
        </h3>

        <p class="line-clamp-1 text-sm text-ink-600">{{ $event->organization->name }}</p>

        <div class="mt-auto flex flex-col gap-1 pt-2 text-sm text-ink-500">
            <span class="flex items-center gap-1.5">
                <x-icon name="calendar" :size="16" />
                {{ $event->start_at?->translatedFormat('D, j M Y') }}
            </span>
            <span class="flex items-center gap-1.5">
                <x-icon name="{{ $event->format === \App\Enums\EventFormat::Offline ? 'map-pin' : 'users' }}" :size="16" />
                {{ $event->format === \App\Enums\EventFormat::Offline ? $event->location_name : $event->format->label() }}
            </span>
        </div>
    </div>
</a>
