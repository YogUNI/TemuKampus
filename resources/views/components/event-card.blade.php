@props(['event', 'featured' => false, 'registration' => null])

@php
    /*
     * Kartu event (docs/04-DESIGN.md §7, FR-CAT-004): poster 4:5, badge di baris atas,
     * judul maksimal 2 baris, organisasi, tanggal, format/lokasi. Seluruh kartu adalah tautan.
     * Tanpa poster (data awal) dipakai komposisi geometris bertakik tiket —
     * bukan kotak abu placeholder.
     *
     * Kuota & pendaftaran: hitung sisa kuota dari `registrations_count` (withCount
     * registrasi aktif) dan status jendela pendaftaran (Dibuka / Ditutup / Selesai / Penuh / Sisa).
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

    $formatIcon = match ($event->format) {
        \App\Enums\EventFormat::Offline => 'map-pin',
        \App\Enums\EventFormat::Online => 'globe',
        \App\Enums\EventFormat::Hybrid => 'users',
    };

    $locationLabel = match ($event->format) {
        \App\Enums\EventFormat::Offline => $event->location_name ?: 'Kampus Meruya',
        \App\Enums\EventFormat::Online => 'Online (Daring)',
        \App\Enums\EventFormat::Hybrid => $event->location_name ? $event->location_name.' (Hybrid)' : 'Hybrid',
    };

    $tones = [
        ['bg' => 'bg-cobalt-500', 'text' => 'text-white', 'mark' => 'text-white/15'],
        ['bg' => 'bg-ink-900', 'text' => 'text-white', 'mark' => 'text-white/15'],
        ['bg' => 'bg-mint-100', 'text' => 'text-mint-700', 'mark' => 'text-mint-500/30'],
        ['bg' => 'bg-signal-100', 'text' => 'text-ink-900', 'mark' => 'text-signal-500/40'],
    ];
    $tone = $tones[$event->id % count($tones)];

    $initials = $event->organization?->initials() ?? 'TK';
    $orgName = $event->organization?->name ?? '';

    $cardClasses = 'group flex h-full flex-col overflow-hidden rounded-card border-[1.5px] border-ink-200 bg-surface '
        .'transition-[transform,border-color,box-shadow] duration-200 ease-snap '
        .'hover:-translate-y-0.5 hover:border-cobalt-500 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500 focus-visible:ring-offset-2 focus-visible:border-cobalt-500 '
        .($featured ? 'shadow-sticker' : '');
@endphp

<a href="{{ url('/e/'.$event->slug) }}" {{ $attributes->merge(['class' => $cardClasses]) }}>
    <div class="relative aspect-[4/5] w-full overflow-hidden {{ $tone['bg'] }}">
        @if ($event->poster_path)
            <img
                src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($event->poster_path) }}"
                alt="{{ $event->posterAlt() }}"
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

        @if ($orgName !== '')
            <p class="line-clamp-1 text-sm text-ink-600">{{ $orgName }}</p>
        @endif

        <div class="mt-auto flex flex-col gap-1 pt-2 text-sm text-ink-500">
            <span class="flex items-center gap-1.5">
                <x-icon name="calendar" :size="16" />
                {{ $event->start_at?->translatedFormat('D, j M Y') }}
            </span>
            <span class="flex items-center gap-1.5">
                <x-icon :name="$formatIcon" :size="16" />
                {{ $locationLabel }}
            </span>
        </div>
    </div>
</a>
