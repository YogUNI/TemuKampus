<?php

namespace App\Policies;

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\OrganizerApplication;
use App\Models\User;

class OrganizerApplicationPolicy
{
    /**
     * Tentukan apakah pengguna dapat melihat halaman atau formulir pengajuan penyelenggara (F-07).
     * Terbuka untuk role user atau admin dengan email terverifikasi dan akun aktif.
     */
    public function viewAny(User $user): bool
    {
        return in_array($user->role, [Role::User, Role::Admin], true)
            && $user->hasVerifiedEmail()
            && $user->isActive();
    }

    /**
     * Tentukan apakah pengguna dapat membuat/mengirimkan pengajuan penyelenggara (F-07, BR-17).
     * Wajib: role user atau admin, email terverifikasi, akun aktif, dan tidak memiliki pengajuan pending.
     */
    public function create(User $user): bool
    {
        if (! in_array($user->role, [Role::User, Role::Admin], true)) {
            return false;
        }

        if (! $user->hasVerifiedEmail() || ! $user->isActive()) {
            return false;
        }

        // Aturan: Satu pengajuan pending per user (FR-ORG-003, F-07)
        return ! $user->organizerApplications()
            ->where('status', ApplicationStatus::Pending)
            ->exists();
    }

    /**
     * Tentukan apakah pengguna dapat meninjau/menyetujui/menolak pengajuan (F-08).
     * Hanya Superadmin.
     */
    public function review(User $user, ?OrganizerApplication $application = null): bool
    {
        return $user->role === Role::Superadmin && $user->isActive();
    }
}
