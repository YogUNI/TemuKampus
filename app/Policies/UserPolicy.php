<?php

namespace App\Policies;

use App\Enums\AccountType;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;

/**
 * Kebijakan otorisasi moderasi akun pengguna (docs/02-ARCHITECTURE.md §11, F-31).
 */
class UserPolicy
{
    /**
     * Superadmin berhak melihat daftar pengguna dan detail moderasi.
     */
    public function viewAny(User $actor): bool
    {
        return $actor->isActive() && $actor->role === Role::Superadmin;
    }

    /**
     * Superadmin berhak menangguhkan akun pengguna (bukan diri sendiri dan bukan sesama superadmin).
     */
    public function suspend(User $actor, User $target): bool
    {
        return $actor->isActive()
            && $actor->role === Role::Superadmin
            && $actor->id !== $target->id
            && $target->role !== Role::Superadmin
            && $target->status !== UserStatus::Suspended;
    }

    /**
     * Superadmin berhak mengaktifkan kembali akun pengguna yang ditangguhkan.
     */
    public function unsuspend(User $actor, User $target): bool
    {
        return $actor->isActive()
            && $actor->role === Role::Superadmin
            && $target->status === UserStatus::Suspended;
    }

    /**
     * Superadmin berhak mengoreksi NIM mahasiswa UMB (BR-23, F-31).
     */
    public function correctNim(User $actor, User $target): bool
    {
        return $actor->isActive()
            && $actor->role === Role::Superadmin
            && $target->account_type === AccountType::Umb;
    }

    /**
     * Superadmin berhak merilis NIM dari akun pengguna (BR-30, F-31).
     */
    public function releaseNim(User $actor, User $target): bool
    {
        return $actor->isActive()
            && $actor->role === Role::Superadmin
            && $target->nim !== null;
    }
}
