<?php

namespace App\Actions\Organizations;

use App\Enums\OrganizationStatus;
use App\Models\ModerationLog;
use App\Models\Organization;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Mengaktifkan kembali organisasi yang ditangguhkan oleh Superadmin (FR-SA-005, Step 10.4).
 */
class UnsuspendOrganization
{
    /**
     * Aktifkan kembali organisasi.
     *
     * @throws DomainException
     */
    public function handle(Organization $organization, User $actor): Organization
    {
        return DB::transaction(function () use ($organization, $actor): Organization {
            /** @var Organization $locked */
            $locked = Organization::query()
                ->whereKey($organization->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $locked->isSuspended()) {
                throw new DomainException('Organisasi ini tidak dalam status ditangguhkan.');
            }

            $locked->forceFill([
                'status' => OrganizationStatus::Active,
            ]);
            $locked->save();

            // Catat log moderasi
            ModerationLog::create([
                'actor_id' => $actor->id,
                'action' => 'organization.unsuspend',
                'target_type' => 'organization',
                'target_id' => $locked->id,
                'reason' => 'Diaktifkan kembali oleh Superadmin',
                'meta' => [
                    'organization_name' => $locked->name,
                    'organization_type' => $locked->type->value,
                    'organization_slug' => $locked->slug,
                ],
            ]);

            return $locked;
        });
    }
}
