<?php

namespace App\Actions\Registration;

use App\Exceptions\RegistrationException;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Pembatalan check-in kehadiran peserta acara oleh panitia (F-28, Step 9.8).
 *
 * Mengunci baris registrasi, memastikan peserta sudah pernah check-in,
 * mereset checked_in_at dan checked_in_by, serta mencatat log pembatalan.
 */
class CancelCheckIn
{
    /**
     * Batalkan check-in kehadiran peserta.
     *
     * @throws RegistrationException
     */
    public function handle(Registration $registration, User $actor): Registration
    {
        return DB::transaction(function () use ($registration, $actor): Registration {
            /** @var Registration $locked */
            $locked = Registration::query()
                ->whereKey($registration->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->checked_in_at === null) {
                throw RegistrationException::notCheckedIn();
            }

            $locked->forceFill([
                'checked_in_at' => null,
                'checked_in_by' => null,
            ]);
            $locked->save();

            $locked->logTransition(
                from: $locked->status,
                to: $locked->status,
                actor: $actor,
                note: 'Pembatalan check-in kehadiran peserta.'
            );

            return $locked;
        });
    }
}

