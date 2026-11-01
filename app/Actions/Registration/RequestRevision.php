<?php

namespace App\Actions\Registration;

use App\Enums\RegistrationStatus;
use App\Exceptions\RegistrationException;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Notifications\RegistrationRevisionRequestedNotification;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Action permintaan revisi bukti transfer pendaftaran peserta (Step 9.4, F-26, ARCH §7.5).
 *
 * Mengunci baris registrasi dan event, memastikan transisi sah dari pending_verification,
 * memperbarui status menjadi needs_revision beserta catatan alasan verifikator,
 * mencatat log riwayat transisi status, serta mengirim notifikasi email M5 ke peserta.
 */
class RequestRevision
{
    /**
     * Minta revisi bukti transfer peserta.
     *
     * @throws RegistrationException|InvalidArgumentException
     */
    public function handle(
        Registration $registration,
        User $actor,
        string $reviewNote,
        ?CarbonInterface $now = null,
    ): Registration {
        $now ??= now();
        $trimmedNote = trim($reviewNote);

        if (mb_strlen($trimmedNote) < 10 || mb_strlen($trimmedNote) > 500) {
            throw new InvalidArgumentException('Catatan revisi wajib diisi antara 10 sampai 500 karakter.');
        }

        return DB::transaction(function () use ($registration, $actor, $trimmedNote, $now): Registration {
            // 1. Kunci baris registrasi dan event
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
            if ($lockedRegistration->status === RegistrationStatus::NeedsRevision) {
                $lockedRegistration->loadMissing('verifier');
                $verifierName = $lockedRegistration->verifier?->name;

                throw RegistrationException::alreadyProcessed($verifierName);
            }

            if ($lockedRegistration->status !== RegistrationStatus::PendingVerification) {
                throw RegistrationException::invalidTransition();
            }

            $previousStatus = $lockedRegistration->status;

            // 3. Update status menjadi needs_revision dan simpan catatan
            $lockedRegistration->forceFill([
                'status' => RegistrationStatus::NeedsRevision,
                'verified_by' => $actor->id,
                'verified_at' => $now,
                'review_note' => $trimmedNote,
            ]);
            $lockedRegistration->save();

            // 4. Catat log riwayat transisi status (registration_status_logs)
            $lockedRegistration->logTransition(
                from: $previousStatus,
                to: RegistrationStatus::NeedsRevision,
                actor: $actor,
                note: $trimmedNote
            );

            // 5. Kirim notifikasi M5 (RegistrationRevisionRequestedNotification)
            $lockedRegistration->user->notify(
                (new RegistrationRevisionRequestedNotification($lockedRegistration, $lockedEvent, $trimmedNote))->afterCommit()
            );

            return $lockedRegistration;
        });
    }
}

