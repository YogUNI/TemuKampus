<?php

namespace App\Actions\Registration;

use App\Enums\RegistrationStatus;
use App\Exceptions\RegistrationException;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Notifications\RegistrationRejectedNotification;
use App\Services\UniqueCodeGenerator;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Action penolakan pendaftaran peserta (Step 9.4, F-26, BR-11, ARCH §7.5).
 *
 * Mengunci baris registrasi dan event, memastikan transisi sah dari pending_verification
 * atau needs_revision, memperbarui status menjadi rejected (bersifat final),
 * melepaskan kode unik di database dan cache, mencatat log riwayat transisi status,
 * serta mengirim notifikasi penolakan M6 ke peserta.
 */
class RejectRegistration
{
    public function __construct(
        protected UniqueCodeGenerator $codes = new UniqueCodeGenerator,
    ) {}

    /**
     * Tolak pendaftaran peserta.
     *
     * @throws RegistrationException|InvalidArgumentException
     */
    public function handle(
        Registration $registration,
        User $actor,
        string $reason,
        ?CarbonInterface $now = null,
    ): Registration {
        $now ??= now();
        $trimmedReason = trim($reason);

        if (mb_strlen($trimmedReason) < 10 || mb_strlen($trimmedReason) > 500) {
            throw new InvalidArgumentException('Alasan penolakan wajib diisi antara 10 sampai 500 karakter.');
        }

        return DB::transaction(function () use ($registration, $actor, $trimmedReason, $now): Registration {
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

            // 2. Guard status & transisi (ARCH §6.1, BR-11)
            if ($lockedRegistration->status === RegistrationStatus::Rejected) {
                $lockedRegistration->loadMissing('verifier');
                $verifierName = $lockedRegistration->verifier?->name;

                throw RegistrationException::alreadyProcessed($verifierName);
            }

            if (! in_array($lockedRegistration->status, [
                RegistrationStatus::PendingVerification,
                RegistrationStatus::NeedsRevision,
            ], true)) {
                throw RegistrationException::invalidTransition();
            }

            $previousStatus = $lockedRegistration->status;
            $previousCode = $lockedRegistration->unique_code;

            // 3. Update status menjadi rejected dan lepaskan kode unik dari database
            $lockedRegistration->forceFill([
                'status' => RegistrationStatus::Rejected,
                'verified_by' => $actor->id,
                'verified_at' => $now,
                'review_note' => $trimmedReason,
                'unique_code' => null,
            ]);
            $lockedRegistration->save();

            // 4. Lepaskan pemesanan kode unik pada cache (jika ada)
            if ($previousCode !== null) {
                $this->codes->release($lockedEvent, $previousCode, $lockedRegistration->user);
            }

            // 5. Catat log riwayat transisi status (registration_status_logs)
            $note = "Pendaftaran ditolak panitia: {$trimmedReason}";
            if ($previousCode !== null) {
                $note .= " (Kode unik {$previousCode} dilepaskan)";
            }

            $lockedRegistration->logTransition(
                from: $previousStatus,
                to: RegistrationStatus::Rejected,
                actor: $actor,
                note: $note
            );

            // 6. Kirim notifikasi M6 (RegistrationRejectedNotification)
            $lockedRegistration->user->notify(
                (new RegistrationRejectedNotification($lockedRegistration, $lockedEvent, $trimmedReason))->afterCommit()
            );

            return $lockedRegistration;
        });
    }
}

