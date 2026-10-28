@props(['status'])

@php
    /*
     * Stempel status tiket (docs/04-DESIGN.md §4): teks display 700, border 2px,
     * miring -3°, warna dari enum. Bukan hiasan — ini status sebenarnya.
     */
    $status = $status instanceof \App\Enums\RegistrationStatus
        ? $status
        : \App\Enums\RegistrationStatus::from($status);

    $tones = [
        'amber' => 'border-amber-700 bg-amber-100 text-amber-700',
        'signal' => 'border-signal-600 bg-signal-100 text-ink-900',
        'mint' => 'border-mint-700 bg-mint-100 text-mint-700',
        'danger' => 'border-danger-700 bg-danger-100 text-danger-700',
        'ink' => 'border-ink-400 bg-ink-100 text-ink-600',
    ];

    $icons = [
        'pending_verification' => 'clock',
        'needs_revision' => 'triangle-alert',
        'confirmed' => 'check',
        'rejected' => 'x',
        'cancelled' => 'x',
    ];

    $classes = 'inline-flex -rotate-3 items-center gap-1.5 rounded-badge border-2 px-2.5 py-1 '
        .'font-display text-sm font-bold '
        .($tones[$status->color()] ?? $tones['ink']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }} data-status="{{ $status->value }}">
    <x-icon :name="$icons[$status->value] ?? 'info'" :size="14" />
    {{ $status->label() }}
</span>
