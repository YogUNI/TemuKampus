<?php

namespace App\Policies;

use App\Enums\OrganizationStatus;
use App\Enums\Role;
use App\Models\Organization;
use App\Models\User;

class OrganizationPolicy
{
    /**
     * Tentukan apakah pengguna dapat melihat daftar organisasi di panel Superadmin.
     */
    public function viewAny(User $user): bool
    {
        return $user->role === Role::Superadmin && $user->isActive();
    }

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
     * Hanya Superadmin aktif, dan organisasi belum dalam status suspended.
     */
    public function suspend(User $user, ?Organization $organization = null): bool
    {
        if ($user->role !== Role::Superadmin || ! $user->isActive()) {
            return false;
        }

        if ($organization !== null) {
            return $organization->status !== OrganizationStatus::Suspended;
        }

        return true;
    }

    /**
     * Tentukan apakah pengguna dapat mengaktifkan kembali organisasi yang ditangguhkan.
     * Hanya Superadmin aktif, dan organisasi berstatus suspended.
     */
    public function unsuspend(User $user, Organization $organization): bool
    {
        return $user->role === Role::Superadmin
            && $user->isActive()
            && $organization->status === OrganizationStatus::Suspended;
    }
}
