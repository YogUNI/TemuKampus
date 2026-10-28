<?php

use App\Enums\RegistrationStatus;

/**
 * Transition matrix from docs/02-ARCHITECTURE.md §6.1.
 *
 * @return array<int, array{0: RegistrationStatus, 1: RegistrationStatus, 2: bool}>
 */
function transitionMatrix(): array
{
    $allowed = [
        'pending_verification' => ['needs_revision', 'confirmed', 'rejected', 'cancelled'],
        'needs_revision' => ['pending_verification', 'rejected', 'cancelled'],
        'confirmed' => ['cancelled'],
        'cancelled' => ['pending_verification', 'confirmed'],
        'rejected' => [],
    ];

    $rows = [];

    foreach (RegistrationStatus::cases() as $from) {
        foreach (RegistrationStatus::cases() as $to) {
            $rows[] = [$from, $to, in_array($to->value, $allowed[$from->value], true)];
        }
    }

    return $rows;
}

it('counts only pending, revision and confirmed towards the quota', function (RegistrationStatus $status, bool $active) {
    expect($status->isActive())->toBe($active);
})->with([
    [RegistrationStatus::PendingVerification, true],
    [RegistrationStatus::NeedsRevision, true],
    [RegistrationStatus::Confirmed, true],
    [RegistrationStatus::Rejected, false],
    [RegistrationStatus::Cancelled, false],
]);

it('follows the documented transition matrix', function (RegistrationStatus $from, RegistrationStatus $to, bool $allowed) {
    expect($from->canTransitionTo($to))->toBe($allowed);
})->with(transitionMatrix());

it('never transitions a rejected registration anywhere', function () {
    foreach (RegistrationStatus::cases() as $to) {
        expect(RegistrationStatus::Rejected->canTransitionTo($to))->toBeFalse();
    }
});

it('never allows a status to transition to itself', function () {
    foreach (RegistrationStatus::cases() as $status) {
        expect($status->canTransitionTo($status))->toBeFalse();
    }
});

it('maps each status to its design token', function (RegistrationStatus $status, string $color) {
    expect($status->color())->toBe($color);
})->with([
    [RegistrationStatus::PendingVerification, 'amber'],
    [RegistrationStatus::NeedsRevision, 'signal'],
    [RegistrationStatus::Confirmed, 'mint'],
    [RegistrationStatus::Rejected, 'danger'],
    [RegistrationStatus::Cancelled, 'ink'],
]);
