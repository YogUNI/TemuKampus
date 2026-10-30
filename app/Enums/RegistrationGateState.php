<?php

namespace App\Enums;

/**
 * 11 state evaluasi CTA pendaftaran pada detail event (docs/01-PRD.md §7.4.1, F-17).
 * Urutan evaluasi bersifat deterministik dan dipakai ulang pada server saat pendaftaran.
 */
enum RegistrationGateState: string
{
    case EventCancelled = 'event_cancelled';
    case EventEnded = 'event_ended';
    case Guest = 'guest';
    case UnverifiedEmail = 'unverified_email';
    case IncompleteProfile = 'incomplete_profile';
    case AlreadyRegistered = 'already_registered';
    case NotEligible = 'not_eligible';
    case NotOpenYet = 'not_open_yet';
    case RegistrationClosed = 'registration_closed';
    case QuotaFull = 'quota_full';
    case Open = 'open';

    /**
     * Tentukan apakah state ini mengizinkan pengguna untuk membuka form pendaftaran.
     */
    public function canRegister(): bool
    {
        return $this === self::Open;
    }
}
