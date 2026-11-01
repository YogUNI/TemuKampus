@props(['event', 'featured' => false, 'registration' => null])

@php
    /*
     * Kartu event (docs/04-DESIGN.md §7, FR-CAT-004 & Arah Visual):
     * Poster 4:5, badge semantik tebal di atas, judul bold 16px, organisasi muted,
     * tanggal dan jam jelas. Seluruh kartu berbayang sticker hover 4px 4px 0 var(--ink).
     */
    $remaining = $event->quota === null ? null : max(0, $event->quota - $event->registrationsCount);
    $isFull = $remaining === 0;
    $isUrgentQuota = $remaining !== null && $remaining > 0 && ($remaining <= 15 || ($event->quota > 0 && ($remaining / $event->quota) <= 0.25));

    $now = now();
    $statusBadge = null;

    if ($event->status === \App\Enums\EventStatus::Cancelled) {
        $statusBadge = ['tone' => 'danger', 'label' => 'Dibatalkan'];
    } elseif ($event->status === \App\Enums\EventStatus::Draft) {
        $statusBadge = ['tone' => 'neutral', 'label' => 'Draf'];
    } elseif ($event->hasEnded($now)) {
        $statusBadge = ['tone' => 'neutral', 'label' => 'Selesai'];
    } elseif ($event->registrationClosesAt() !== null && $now->greaterThanOrEqualTo($event->registrationClosesAt())) {
        $statusBadge = ['tone' => 'neutral', 'label' => 'Ditutup'];
    } elseif ($event->registrationOpensAt() !== null && $now->lessThan($event->registrationOpensAt())) {
        $statusBadge = ['tone' => 'neutral', 'label' => 'Dibuka '.$event->registrationOpensAt()->translatedFormat('j M')];
    } elseif ($isFull) {
        $statusBadge = ['tone' => 'danger', 'label' => 'Penuh'];
    } elseif ($isUrgentQuota) {
        $statusBadge = ['tone' => 'signal', 'label' => 'Sisa '.$remaining];
    }

    $userRegistration = $registration ?? ($event->currentUserRegistration ?? null);

    $tones = [
        ['bg' => 'bg-cobalt-500', 'text' => 'text-white', 'mark' => 'text-white/15'],
        ['bg' => 'bg-ink-900', 'text' => 'text-white', 'mark' => 'text-white/15'],
        ['bg' => 'bg-mint-700', 'text' => 'text-white', 'mark' => 'text-white/20'],
        ['bg' => 'bg-cobalt-700', 'text' => 'text-white', 'mark' => 'text-white/15'],
    ];
    $tone = $tones[$event->id % count($tones)];

    $initials = $event->organization?->initials() ?? 'TK';
    $orgName = $event->organization?->name ?? '';

    $cardClasses = 'group flex h-full flex-col overflow-hidden rounded-[20px] border-[1.5px] border-ink-200 bg-white '
        .'transition-[transform,border-color,box-shadow] duration-200 ease-snap '
        .'hover:-translate-y-1 hover:border-ink-900 hover:shadow-[4px_4px_0_var(--color-ink-900)] '
        .'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500 '
        .($featured ? 'shadow-sticker' : '');
@endphp

<a href="{{ url('/e/'.$event->slug) }}" {{ $attributes->merge(['class' => $cardClasses]) }}>
    <div class="relative aspect-[4/5] w-full overflow-hidden {{ $tone['bg'] }} {{ $tone['text'] }}">
        @if ($event->poster_path)
            <img
                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($event->poster_path) }}"
                alt="{{ $event->posterAlt() }}"
                class="h-full w-full object-cover transition-transform duration-300 group-hover:scale-105"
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

        @if ($userRegistration)
            <span class="absolute left-3 top-3 z-10">
                <x-badge tone="mint">Terdaftar</x-badge>
            </span>
        @endif

        @if ($statusBadge)
            <span class="absolute right-3 top-3 z-10">
                <x-badge :tone="$statusBadge['tone']">{{ $statusBadge['label'] }}</x-badge>
            </span>
        @endif
    </div>

    <div class="flex flex-1 flex-col p-3.5 pb-4">
        <div class="flex flex-wrap items-center gap-1.5">
            @if ($event->is_paid)
                <x-badge tone="ink">{{ \App\Support\Rupiah::format($event->price) }}</x-badge>
            @else
                <x-badge tone="mint">Gratis</x-badge>
            @endif

            @if ($event->skp_points > 0)
                <x-badge tone="cobalt">SKP {{ $event->skp_points }}</x-badge>
            @endif

            @if ($isUrgentQuota)
                <x-badge tone="signal">Sisa {{ $remaining }}</x-badge>
            @endif

            @if ($event->audience === \App\Enums\Audience::Restricted)
                <x-badge tone="outline">Khusus</x-badge>
            @endif
        </div>

        <h3 class="mt-2.5 line-clamp-2 font-sans text-sm sm:text-[16px] font-bold leading-snug text-ink-900 transition-colors group-hover:text-cobalt-600">
            {{ $event->title }}
        </h3>

        @if ($orgName !== '')
            <p class="mt-0.5 line-clamp-1 text-xs sm:text-sm text-ink-500 font-normal">{{ $orgName }}</p>
        @endif

        <div class="mt-auto pt-2.5 text-xs sm:text-sm font-semibold text-ink-900">
            {{ $event->start_at?->translatedFormat('D, j M, H.i') }} WIB
        </div>
    </div>
</a>
