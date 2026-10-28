<?php

namespace App\Enums;

enum RegistrationStatus: string
{
    case PendingVerification = 'pending_verification';
    case NeedsRevision = 'needs_revision';
    case Confirmed = 'confirmed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PendingVerification => 'Menunggu verifikasi',
            self::NeedsRevision => 'Perlu revisi',
            self::Confirmed => 'Terkonfirmasi',
            self::Rejected => 'Ditolak',
            self::Cancelled => 'Dibatalkan',
        };
    }

    /**
     * Design token used by the status pill / stamp (docs/04-DESIGN.md §2).
     */
    public function color(): string
    {
        return match ($this) {
            self::PendingVerification => 'amber',
            self::NeedsRevision => 'signal',
            self::Confirmed => 'mint',
            self::Rejected => 'danger',
            self::Cancelled => 'ink',
        };
    }

    /**
     * Statuses that count towards the event quota (docs/02-ARCHITECTURE.md §6.1).
     */
    public function isActive(): bool
    {
        return in_array($this, [
            self::PendingVerification,
            self::NeedsRevision,
            self::Confirmed,
        ], true);
    }

    /**
     * Allowed transitions from this status (docs/02-ARCHITECTURE.md §6.1).
     */
    public function canTransitionTo(self $target): bool
    {
        $allowed = match ($this) {
            self::PendingVerification => [
                self::NeedsRevision,
                self::Confirmed,
                self::Rejected,
                self::Cancelled,
            ],
            self::NeedsRevision => [
                self::PendingVerification,
                self::Rejected,
                self::Cancelled,
            ],
            self::Confirmed => [
                self::Cancelled,
            ],
            self::Cancelled => [
                self::PendingVerification,
                self::Confirmed,
            ],
            self::Rejected => [],
        };

        return in_array($target, $allowed, true);
    }
}
