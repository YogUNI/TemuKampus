<?php

namespace App\Actions\Registration;

use App\Enums\RegistrationStatus;
use App\Exceptions\RegistrationException;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Notifications\RegistrationCancelledNotification;
use App\Services\UniqueCodeGenerator;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

/**
 * Action pembatalan pendaftaran peserta (BR-12, ARCHITECTURE §7.4, F-22).
 *
 * Mengunci baris registrasi & event, memastikan syarat BR-12 terpenuhi,
 * melepaskan kode unik & kuota, mencatat riwayat transisi status,
 * serta mengirimkan notifikasi konfirmasi pembatalan.
 */
class CancelRegistration
{
    public function __construct(
        protected UniqueCodeGenerator $codes = new UniqueCodeGenerator,
    ) {}

    /**
     * Batalkan pendaftaran peserta.
     *
     * @throws RegistrationException
     */
    public function handle(
        Registration $registration,
        User $actor,
        ?string $reason = null,
        ?CarbonInterface $now = null,
    ): Registration {
        $now ??= now();

        return DB::transaction(function () use ($registration, $actor, $reason, $now): Registration {
            // 1. Kunci baris registrasi dan event (serialisasi transaksi)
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

            // 2. Guard status: hanya pending_verification, needs_revision, atau confirmed yang bisa dibatalkan (BR-12)
            if ($lockedRegistration->status === RegistrationStatus::Rejected) {
                throw RegistrationException::cannotCancelStatus();
            }

            if (! in_array($lockedRegistration->status, [
                RegistrationStatus::PendingVerification,
                RegistrationStatus::NeedsRevision,
                RegistrationStatus::Confirmed,
            ], true)) {
                throw RegistrationException::cannotCancelStatus();
            }

            // 3. Guard waktu acara: tidak bisa dibatalkan bila acara sudah dimulai (BR-12)
            if ($lockedEvent->start_at !== null && ! $lockedEvent->start_at->isAfter($now)) {
                throw RegistrationException::cannotCancelStarted();
            }

            $previousStatus = $lockedRegistration->status;
            $previousCode = $lockedRegistration->unique_code;

            // 4. Update status menjadi cancelled, simpan timestamp pembatalan, dan lepaskan unique_code di DB
            $lockedRegistration->forceFill([
                'status' => RegistrationStatus::Cancelled,
                'cancelled_at' => $now,
                'unique_code' => null,
            ]);
            $lockedRegistration->save();

            // 5. Lepaskan pemesanan kode unik pada cache (jika ada)
            if ($previousCode !== null) {
                $this->codes->release($lockedEvent, $previousCode, $lockedRegistration->user);
            }

            // 6. Catat log riwayat transisi status (registration_status_logs)
            $note = $reason ?: 'Pendaftaran dibatalkan peserta';
            if ($previousCode !== null) {
                $note .= " (Kode unik {$previousCode} dilepaskan)";
            }

            $lockedRegistration->logTransition(
                from: $previousStatus,
                to: RegistrationStatus::Cancelled,
                actor: $actor,
                note: $note
            );

            // 7. Dispatch notifikasi email konfirmasi pembatalan setelah commit
            DB::afterCommit(function () use ($lockedRegistration, $lockedEvent): void {
                $lockedRegistration->user->notify(
                    new RegistrationCancelledNotification($lockedRegistration, $lockedEvent)
                );
            });

            return $lockedRegistration;
        });
    }
}
