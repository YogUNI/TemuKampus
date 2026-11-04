<?php

namespace App\Policies;

use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\Registration;
use App\Models\User;

/**
 * Policy otorisasi pendaftaran event (docs/02-ARCHITECTURE.md §11, F-20, F-22, F-23).
 */
class RegistrationPolicy
{
    /**
     * Pemilik registrasi dapat melihat tiket (F-20).
     */
    public function view(User $user, Registration $registration): bool
    {
        return $registration->user_id === $user->id;
    }

    /**
     * Peserta dapat membatalkan pendaftaran sebelum acara dimulai (BR-12, F-22).
     */
    public function cancel(User $user, Registration $registration): bool
    {
        if ($registration->user_id !== $user->id) {
            return false;
        }

        return $registration->canBeCancelled();
    }

    /**
     * Peserta dapat mengirim ulang bukti bila status needs_revision (F-23).
     */
    public function resubmit(User $user, Registration $registration): bool
    {
        return $registration->user_id === $user->id
            && $registration->status === RegistrationStatus::NeedsRevision;
    }

    /**
     * Pemilik, panitia organisasi acara, atau superadmin dapat melihat bukti bayar (F-19, F-25).
     */
    public function viewProof(User $user, Registration $registration): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($registration->user_id === $user->id) {
            return true;
        }

        if ($user->role === Role::Superadmin) {
            return true;
        }

        // Organisasi ditangguhkan: verifikasi & check-in dimatikan (FR-SA-005)
        if ($registration->event->organization->isSuspended()) {
            return false;
        }

        return $user->organizations()
            ->where('organizations.id', $registration->event->organization_id)
            ->exists();
    }

    /**
     * Panitia organisasi acara atau superadmin dapat memverifikasi pendaftaran (F-26, Step 9.4, ARCH §11).
     */
    public function verify(User $user, Registration $registration): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($user->role === Role::Superadmin) {
            return true;
        }

        if (! in_array($user->role, [Role::Admin, Role::Superadmin], true)) {
            return false;
        }

        // Organisasi ditangguhkan: verifikasi & check-in dimatikan (FR-SA-005)
        if ($registration->event->organization->isSuspended()) {
            return false;
        }

        return $user->organizations()
            ->where('organizations.id', $registration->event->organization_id)
            ->exists();
    }

    /**
     * Panitia organisasi acara atau superadmin dapat melakukan check-in peserta (F-28, Step 9.8, ARCH §11).
     */
    public function checkin(User $user, Registration $registration): bool
    {
        return $this->verify($user, $registration);
    }
}
