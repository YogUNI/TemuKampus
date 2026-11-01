<?php

namespace App\Actions\Users;

use App\Models\ModerationLog;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Merilis NIM dari akun pengguna oleh Superadmin (BR-30, F-31).
 * Digunakan jika NIM diklaim tidak sah atau perlu dibebaskan untuk pemilik sah.
 */
class ReleaseNim
{
    /**
     * Rilis NIM dari akun pengguna.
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

            if ($locked->nim === null) {
                throw new DomainException('Akun ini tidak memiliki NIM yang terdaftar.');
            }

            $releasedNim = $locked->nim;

            $locked->forceFill([
                'nim' => null,
                'study_program_id' => null,
                'cohort_year' => null,
            ]);
            $locked->save();

            // Catat log moderasi
            ModerationLog::create([
                'actor_id' => $actor->id,
                'action' => 'user.release_nim',
                'target_type' => 'user',
                'target_id' => $locked->id,
                'reason' => $reason,
                'meta' => [
                    'released_nim' => $releasedNim,
                    'user_name' => $locked->name,
                    'user_email' => $locked->email,
                ],
            ]);

            return $locked;
        });
    }
}
