<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Organization;
use App\Models\User;

class OrganizationPolicy
{
    /**
     * Tentukan apakah pengguna dapat melihat halaman organisasi (F-09).
     * Publik dapat melihat jika status aktif. Jika ditangguhkan (suspended),
     * hanya Superadmin atau anggota yang berwenang.
     */
    public function view(?User $user, Organization $organization): bool
    {
        if ($organization->isSuspended()) {
            return $user !== null && ($user->role === Role::Superadmin || $user->isMemberOf($organization));
        }

        return true;
    }

    /**
     * Tentukan apakah pengguna dapat memperbarui profil organisasi (F-09).
     * Hanya Owner organisasi aktif atau Superadmin.
     * Staf dilarang (403). Pengguna yang ditangguhkan dilarang.
     */
    public function update(User $user, Organization $organization): bool
    {
        if (! $user->isActive()) {
            return false;
        }

        if ($user->role === Role::Superadmin) {
            return true;
        }

        if ($organization->isSuspended()) {
            return false;
        }

        return $user->isOwnerOf($organization);
    }

    /**
     * Tentukan apakah pengguna dapat menangguhkan organisasi (docs/02-ARCHITECTURE.md §11).
     * Hanya Superadmin.
     */
    public function suspend(User $user): bool
    {
        return $user->role === Role::Superadmin && $user->isActive();
    }
}
