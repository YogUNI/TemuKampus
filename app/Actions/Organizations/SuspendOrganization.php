<?php

namespace App\Actions\Organizations;

use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Models\ModerationLog;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\OrganizationSuspendedNotification;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/**
 * Menangguhkan organisasi oleh Superadmin (FR-SA-005, Step 10.4).
 */
class SuspendOrganization
{
    /**
     * Tangguhkan organisasi dengan alasan wajib.
     *
     * @throws DomainException
     */
    public function handle(Organization $organization, User $actor, string $reason): Organization
    {
        return DB::transaction(function () use ($organization, $actor, $reason): Organization {
            /** @var Organization $locked */
            $locked = Organization::query()
                ->whereKey($organization->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->isSuspended()) {
                throw new DomainException('Organisasi ini sudah dalam status ditangguhkan.');
            }

            $locked->forceFill([
                'status' => OrganizationStatus::Suspended,
            ]);
            $locked->save();

            // Catat log moderasi
            ModerationLog::create([
                'actor_id' => $actor->id,
                'action' => 'organization.suspend',
                'target_type' => 'organization',
                'target_id' => $locked->id,
                'reason' => $reason,
                'meta' => [
                    'organization_name' => $locked->name,
                    'organization_type' => $locked->type->value,
                    'organization_slug' => $locked->slug,
                ],
            ]);

            // Kirim notifikasi ke pemilik (Owner) organisasi
            $owners = $locked->users()
                ->wherePivot('role', OrganizationRole::Owner->value)
                ->get();

            if ($owners->isNotEmpty()) {
                Notification::send($owners, new OrganizationSuspendedNotification($locked, $reason));
            }

            return $locked;
        });
    }
}
