<?php

namespace App\Actions\Users;

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\ModerationLog;
use App\Models\User;
use App\Notifications\UserSuspendedNotification;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Menangguhkan akun pengguna oleh Superadmin (BR-16, F-31).
 */
class SuspendUser
{
    /**
     * Tangguhkan akun pengguna dengan alasan wajib.
     *
     * @throws DomainException
     */
    public function handle(User $target, User $actor, string $reason): User
    {
        return DB::transaction(function () use ($target, $actor, $reason): User {
            /** @var User $locked */
            $locked = User::query()
                ->whereKey($target->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->id === $actor->id) {
                throw new DomainException('Anda tidak dapat menangguhkan akun Anda sendiri.');
            }

            if ($locked->role === Role::Superadmin) {
                throw new DomainException('Akun Superadmin tidak dapat ditangguhkan.');
            }

            if ($locked->status === UserStatus::Suspended) {
                throw new DomainException('Akun ini sudah dalam status ditangguhkan.');
            }

            $locked->forceFill([
                'status' => UserStatus::Suspended,
                'suspended_at' => now(),
                'suspended_reason' => $reason,
            ]);
            $locked->save();

            // Catat log moderasi
            ModerationLog::create([
                'actor_id' => $actor->id,
                'action' => 'user.suspend',
                'target_type' => 'user',
                'target_id' => $locked->id,
                'reason' => $reason,
                'meta' => [
                    'user_name' => $locked->name,
                    'user_email' => $locked->email,
                    'user_nim' => $locked->nim,
                ],
            ]);

            // Kirim notifikasi M13
            $locked->notify(new UserSuspendedNotification($reason));

            return $locked;
        });
    }
}
