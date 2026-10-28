@props(['status'])

@php
    /*
     * Colour + label come from the enum so a status can never be shown with two
     * different looks (docs/04-DESIGN.md §2, §7). Status is never colour-only:
     * each tone ships an icon.
     */
    $status = $status instanceof \App\Enums\RegistrationStatus
        ? $status
        : \App\Enums\RegistrationStatus::from($status);

    $tones = [
        'amber' => 'bg-amber-100 text-amber-700',
        'signal' => 'bg-signal-100 text-ink-900',
        'mint' => 'bg-mint-100 text-mint-700',
        'danger' => 'bg-danger-100 text-danger-700',
        'ink' => 'bg-ink-100 text-ink-500',
    ];

    $icons = [
        'pending_verification' => 'clock',
        'needs_revision' => 'triangle-alert',
        'confirmed' => 'check',
        'rejected' => 'x',
        'cancelled' => 'x',
    ];

    $classes = 'inline-flex items-center gap-1.5 rounded-chip px-2.5 py-1 text-sm font-medium '
        .($tones[$status->color()] ?? $tones['ink']);
@endphp

<span {{ $attributes->merge(['class' => $classes]) }} data-status="{{ $status->value }}">
    <x-icon :name="$icons[$status->value] ?? 'info'" :size="14" />
    {{ $status->label() }}
</span>
