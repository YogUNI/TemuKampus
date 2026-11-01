<?php

namespace App\Actions\Users;

use App\Enums\UserStatus;
use App\Models\ModerationLog;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Mengaktifkan kembali akun pengguna yang ditangguhkan oleh Superadmin (F-31).
 */
class UnsuspendUser
{
    /**
     * Aktifkan kembali akun pengguna.
     *
     * @throws DomainException
     */
    public function handle(User $target, User $actor): User
    {
        return DB::transaction(function () use ($target, $actor): User {
            /** @var User $locked */
            $locked = User::query()
                ->whereKey($target->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== UserStatus::Suspended) {
                throw new DomainException('Akun ini tidak dalam status ditangguhkan.');
            }

            $locked->forceFill([
                'status' => UserStatus::Active,
                'suspended_at' => null,
                'suspended_reason' => null,
            ]);
            $locked->save();

            // Catat log moderasi
            ModerationLog::create([
                'actor_id' => $actor->id,
                'action' => 'user.unsuspend',
                'target_type' => 'user',
                'target_id' => $locked->id,
                'reason' => 'Diaktifkan kembali oleh Superadmin',
                'meta' => [
                    'user_name' => $locked->name,
                    'user_email' => $locked->email,
                    'user_nim' => $locked->nim,
                ],
            ]);

            return $locked;
        });
    }
}
