@props(['registration', 'href' => null])

@php
    /*
     * Tiket peserta (docs/04-DESIGN.md §4, §6.4): badan utama + sobekan kode
     * tiket, dipisah garis putus-putus, tepi bertakik (mask di .ticket-shape),
     * dan stempel status. Bayangan stiker oranye = satu-satunya sorotan.
     */
    $event = $registration->event;
    $isLink = filled($href);
@endphp

<{{ $isLink ? 'a' : 'div' }}
    @if ($isLink) href="{{ $href }}" @endif
    {{ $attributes->merge(['class' => 'ticket-shape shadow-ticket block overflow-hidden rounded-ticket border-[1.5px] border-ink-900 bg-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-cobalt-500 hover:border-ink-700 transition-[border-color,box-shadow]']) }}
>
    <div class="grid sm:grid-cols-[minmax(0,1fr)_11rem]">
        <div class="p-4 sm:p-5">
            <x-stamp :status="$registration->status" />

            <h3 class="mt-3 font-display text-lg font-semibold leading-snug text-ink-900">
                {{ $event->title }}
            </h3>

            <p class="mt-1 text-sm text-ink-600">{{ $event->organization->name }}</p>

            <div class="mt-3 flex flex-col gap-1 text-sm text-ink-600">
                <span class="flex items-center gap-1.5">
                    <x-icon name="calendar" :size="16" />
                    {{ $event->start_at?->translatedFormat('l, j M Y') }}
                </span>
                <span class="flex items-center gap-1.5">
                    <x-icon name="clock" :size="16" />
                    {{ $event->start_at?->translatedFormat('H.i') }} WIB
                </span>
                <span class="flex items-center gap-1.5">
                    <x-icon name="map-pin" :size="16" />
                    {{ $event->location_name ?: $event->format->label() }}
                </span>
            </div>
        </div>

        <div class="flex flex-col items-center justify-center gap-1 border-t-2 border-dashed border-ink-300 px-4 py-3 text-center sm:border-l-2 sm:border-t-0 sm:py-4">
            <p class="text-xs text-ink-500">Kode tiket</p>
            <p class="font-display text-lg font-bold tracking-[0.08em] tabular">{{ $registration->ticket_code }}</p>
            <p class="text-xs text-ink-500">Tunjukkan saat masuk</p>
        </div>
    </div>
</{{ $isLink ? 'a' : 'div' }}>
