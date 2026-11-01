<?php

namespace App\Actions\Users;

use App\Enums\AccountType;
use App\Models\ModerationLog;
use App\Models\User;
use App\Support\Nim;
use DomainException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Mengoreksi NIM mahasiswa oleh Superadmin (BR-01..03, BR-23, F-31).
 */
class CorrectNim
{
    /**
     * Koreksi NIM pengguna mahasiswa UMB.
     *
     * @throws DomainException
     */
    public function handle(User $target, User $actor, string $newNim, string $reason): User
    {
        return DB::transaction(function () use ($target, $actor, $newNim, $reason): User {
            /** @var User $locked */
            $locked = User::query()
                ->whereKey($target->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->account_type !== AccountType::Umb) {
                throw new DomainException('Koreksi NIM hanya berlaku untuk akun mahasiswa UMB.');
            }

            try {
                $parsed = Nim::parse($newNim);
            } catch (InvalidArgumentException $e) {
                throw new DomainException($e->getMessage());
            }

            // Periksa keunikan NIM
            $exists = User::query()
                ->where('nim', $parsed->value)
                ->where('id', '!=', $locked->id)
                ->exists();

            if ($exists) {
                throw new DomainException('NIM '.$parsed->value.' sudah terdaftar pada akun lain.');
            }

            $oldNim = $locked->nim;
            $studyProgram = $parsed->studyProgram();

            $locked->forceFill([
                'nim' => $parsed->value,
                'cohort_year' => $parsed->cohortYear,
                'study_program_id' => $studyProgram?->id,
            ]);
            $locked->save();

            // Catat log moderasi
            ModerationLog::create([
                'actor_id' => $actor->id,
                'action' => 'user.correct_nim',
                'target_type' => 'user',
                'target_id' => $locked->id,
                'reason' => $reason,
                'meta' => [
                    'old_nim' => $oldNim,
                    'new_nim' => $parsed->value,
                    'cohort_year' => $parsed->cohortYear,
                    'study_program_id' => $studyProgram?->id,
                    'study_program_code' => $parsed->programCode,
                    'user_name' => $locked->name,
                ],
            ]);

            return $locked;
        });
    }
}
