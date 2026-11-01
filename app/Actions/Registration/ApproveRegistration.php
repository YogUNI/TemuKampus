<?php

namespace App\Actions\Registration;

use App\Enums\RegistrationStatus;
use App\Exceptions\RegistrationException;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Notifications\RegistrationConfirmedNotification;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Action persetujuan verifikasi pendaftaran peserta (Step 9.4, F-26, ARCH §7.5).
 *
 * Mengunci baris registrasi dan event, memastikan transisi sah dari status pending_verification,
 * memperbarui status menjadi confirmed, mencatat verified_by & verified_at,
 * mencatat log riwayat transisi status, serta mengirim notifikasi konfirmasi pendaftaran.
 */
class ApproveRegistration
{
    /**
     * Setujui verifikasi pendaftaran peserta.
     *
     * @throws RegistrationException
     */
    public function handle(
        Registration $registration,
        User $actor,
        ?CarbonInterface $now = null,
    ): Registration {
        $now ??= now();

        return DB::transaction(function () use ($registration, $actor, $now): Registration {
            // 1. Kunci baris registrasi dan event (serialisasi transaksi untuk mencegah race condition)
            /** @var Registration $lockedRegistration */
            $lockedRegistration = Registration::query()
                ->whereKey($registration->id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var Event $lockedEvent */
            $lockedEvent = Event::query()
                ->whereKey($lockedRegistration->event_id)
                ->lockForUpdate()
                ->firstOrFail();

            // 2. Guard status & transisi (ARCH §6.1)
            if ($lockedRegistration->status === RegistrationStatus::Confirmed) {
                $lockedRegistration->loadMissing('verifier');
                $verifierName = $lockedRegistration->verifier?->name;

                throw RegistrationException::alreadyProcessed($verifierName);
            }

            if ($lockedRegistration->status !== RegistrationStatus::PendingVerification) {
                throw RegistrationException::invalidTransition();
            }

            $previousStatus = $lockedRegistration->status;

            // 3. Update status menjadi confirmed, simpan data verifikator dan bersihkan catatan revisi
            $lockedRegistration->forceFill([
                'status' => RegistrationStatus::Confirmed,
                'verified_by' => $actor->id,
                'verified_at' => $now,
                'review_note' => null,
            ]);
            $lockedRegistration->save();

            // 4. Catat log riwayat transisi status (registration_status_logs)
            $lockedRegistration->logTransition(
                from: $previousStatus,
                to: RegistrationStatus::Confirmed,
                actor: $actor,
                note: 'Pendaftaran disetujui panitia'
            );

            // 5. Kirim notifikasi M4 (RegistrationConfirmedNotification) setelah commit transaksi
            $lockedRegistration->user->notify(
                (new RegistrationConfirmedNotification($lockedRegistration, $lockedEvent))->afterCommit()
            );

            return $lockedRegistration;
        });
    }
}

