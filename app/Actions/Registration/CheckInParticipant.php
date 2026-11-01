<?php

namespace App\Actions\Registration;

use App\Enums\RegistrationStatus;
use App\Exceptions\RegistrationException;
use App\Models\Registration;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Check-in kehadiran digital peserta acara oleh panitia (F-28, Step 9.8).
 *
 * Mengunci baris registrasi dalam transaksi, memastikan status confirmed,
 * mencegah dobel check-in, mencatat waktu kehadiran dan ID panitia,
 * serta mencatat log riwayat kehadiran.
 */
class CheckInParticipant
{
    /**
     * Lakukan check-in digital pada pendaftaran peserta.
     *
     * @throws RegistrationException
     */
    public function handle(
        Registration $registration,
        User $actor,
        ?CarbonInterface $now = null
    ): Registration {
        $now ??= now();

        return DB::transaction(function () use ($registration, $actor, $now): Registration {
            /** @var Registration $locked */
            $locked = Registration::query()
                ->whereKey($registration->id)
                ->lockForUpdate()
                ->with(['checkedInBy'])
                ->firstOrFail();

            if ($locked->status !== RegistrationStatus::Confirmed) {
                throw RegistrationException::notConfirmedForCheckIn();
            }

            if ($locked->checked_in_at !== null) {
                $time = $locked->checked_in_at->timezone('Asia/Jakarta')->format('H:i');
                $actorName = $locked->checkedInBy?->name;

                throw RegistrationException::alreadyCheckedIn($time, $actorName);
            }

            $locked->forceFill([
                'checked_in_at' => $now,
                'checked_in_by' => $actor->id,
            ]);
            $locked->save();

            $locked->logTransition(
                from: $locked->status,
                to: $locked->status,
                actor: $actor,
                note: 'Check-in kehadiran digital peserta.'
            );

            return $locked;
        });
    }
}

