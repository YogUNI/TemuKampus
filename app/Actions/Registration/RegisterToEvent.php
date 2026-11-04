<?php

namespace App\Actions\Registration;

use App\Enums\Audience;
use App\Enums\RegistrationStatus;
use App\Exceptions\RegistrationException;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Notifications\RegistrationConfirmedNotification;
use App\Notifications\RegistrationSubmittedNotification;
use App\Services\EligibilityChecker;
use App\Services\ProofStorage;
use App\Services\UniqueCodeGenerator;
use App\Support\TicketCode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Action inti pendaftaran peserta ke event (BR-04 s.d. BR-11, ARCHITECTURE §7.4, F-19).
 *
 * Menjalankan validasi guard, serialisasi transaksi DB dengan `lockForUpdate`,
 * eligibilitas, kuota, pencocokan kode unik berbayar, hingga pencatatan log transisi.
 */
class RegisterToEvent
{
    public function __construct(
        protected ProofStorage $proofs = new ProofStorage,
        protected EligibilityChecker $eligibility = new EligibilityChecker,
        protected UniqueCodeGenerator $codes = new UniqueCodeGenerator,
    ) {}

    /**
     * Daftarkan pengguna ke event.
     *
     * @param  array<string, mixed>  $answers  Jawaban kuesioner tambahan (v1.5)
     *
     * @throws RegistrationException
     * @throws Throwable
     */
    public function handle(
        User $user,
        Event $event,
        ?UploadedFile $proof = null,
        array $answers = [],
        bool $consent = true,
        ?int $preferredCode = null,
    ): Registration {
        // 0. Guard persetujuan awal (F-19)
        throw_unless($consent, RegistrationException::consentRequired());

        // 1. Simpan berkas DI LUAR transaksi DB (I/O lambat), hapus bila transaksi gagal (ARCH §7.4 #0).
        $stored = $proof ? $this->proofs->store($proof, $event) : null;

        try {
            return DB::transaction(function () use ($user, $event, $stored, $answers, $preferredCode): Registration {
                // 2. Kunci baris event: serialisasi pendaftar paralel untuk event ini (ARCH §7.4 #1).
                /** @var Event $lockedEvent */
                $lockedEvent = Event::query()
                    ->whereKey($event->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // 3. Aturan status pengguna & kelengkapan profil (BR-02, BR-05, ARCH §7.4 #2)
                throw_if($user->isSuspended(), RegistrationException::accountSuspended());
                throw_unless($user->isActive(), RegistrationException::accountSuspended());
                throw_unless($user->hasVerifiedEmail(), RegistrationException::emailUnverified());
                throw_unless($user->hasCompleteProfile(), RegistrationException::profileIncomplete());

                // 4. Aturan jendela waktu & status event (BR-05, ARCH §7.4 #2)
                throw_unless($lockedEvent->isRegistrable(now()), RegistrationException::closed($lockedEvent));

                // 5. Kelayakan peserta / Eligibility (BR-04, ARCH §7.4 #3)
                $eligibilityResult = $this->eligibility->check($user, $lockedEvent);
                if ($eligibilityResult->isDenied()) {
                    if ($lockedEvent->audience === Audience::Restricted && $user->study_program_id === null) {
                        throw RegistrationException::notEligibleUnknownProgram();
                    }

                    $reason = $this->eligibility->summaryReason($user, $lockedEvent) ?? $eligibilityResult->reason() ?? 'kriteria tertentu';
                    throw RegistrationException::notEligible($reason);
                }

                // 6. Duplikat / daftar ulang (BR-07, BR-11, ARCH §7.4 #4)
                /** @var Registration|null $registration */
                $registration = Registration::query()
                    ->where('event_id', $lockedEvent->id)
                    ->where('user_id', $user->id)
                    ->lockForUpdate()
                    ->first();

                $previousStatus = null;

                if ($registration !== null) {
                    throw_if(
                        $registration->status === RegistrationStatus::Rejected,
                        RegistrationException::rejectedFinal($lockedEvent->organization?->name)
                    );

                    throw_if(
                        $registration->status->isActive(),
                        RegistrationException::alreadyRegistered()
                    );

                    // Status Cancelled: diizinkan daftar ulang menggunakan baris registrasi yang sama (BR-11)
                    $previousStatus = $registration->status;
                }

                // 7. Kuota (BR-06, ARCH §7.4 #5) — hitung setelah kunci baris event diakuisisi
                $activeCount = $lockedEvent->registrations()->active()->count();
                throw_if($lockedEvent->quota !== null && $activeCount >= $lockedEvent->quota, RegistrationException::full());

                // 8. Pembayaran & Kode Unik (BR-08, BR-09, ARCH §7.4 #6, D-04)
                if ($lockedEvent->is_paid) {
                    throw_unless($stored !== null, RegistrationException::proofRequired());

                    $claimedCode = $lockedEvent->use_unique_code ? $this->codes->claim($lockedEvent, $user, $preferredCode) : 0;
                    $uniqueCode = $claimedCode > 0 ? $claimedCode : null;
                    $amountDue = $this->codes->calculateAmountDue($lockedEvent, $claimedCode);
                    $status = RegistrationStatus::PendingVerification;
                } else {
                    // Bersihkan berkas jika peserta mengunggah bukti pada event gratis
                    if ($stored !== null) {
                        $this->proofs->delete($stored['path']);
                        $stored = null;
                    }

                    $uniqueCode = null;
                    $amountDue = 0;
                    $status = RegistrationStatus::Confirmed;
                }

                // 9. Simpan registrasi baru atau perbarui baris yang pernah dibatalkan (ARCH §7.4 #7)
                $isNew = $registration === null;
                if ($isNew) {
                    $registration = new Registration([
                        'event_id' => $lockedEvent->id,
                        'user_id' => $user->id,
                        'ticket_code' => TicketCode::generate(),
                    ]);
                }

                $registration->fill([
                    'amount_due' => $amountDue,
                    'unique_code' => $uniqueCode,
                    'payment_proof_path' => $stored['path'] ?? null,
                    'payment_proof_hash' => $stored['hash'] ?? null,
                    'proof_uploaded_at' => $stored !== null ? now() : null,
                    'answers' => ! empty($answers) ? $answers : null,
                    'consent_at' => now(),
                ]);

                // Update status dan reset cancelled_at jika daftar ulang
                $registration->forceFill([
                    'status' => $status,
                    'cancelled_at' => null,
                ]);

                $registration->save();

                // 10. Catat riwayat log transisi (ARCH §7.4 #7)
                $registration->logTransition(
                    from: $previousStatus,
                    to: $status,
                    actor: $user,
                    note: $isNew ? 'Pendaftaran baru' : 'Pendaftaran ulang setelah dibatalkan'
                );

                // 11. Setelah commit: dispatch notifikasi via DB::afterCommit (ARCH §7.4 #8, Step 8.2e & 8.8)
                DB::afterCommit(function () use ($user, $lockedEvent, $registration, $status): void {
                    if ($status === RegistrationStatus::PendingVerification) {
                        $user->notify(new RegistrationSubmittedNotification($registration, $lockedEvent));
                    } elseif ($status === RegistrationStatus::Confirmed) {
                        $user->notify(new RegistrationConfirmedNotification($registration, $lockedEvent));
                    }
                });

                return $registration;
            });
        } catch (Throwable $e) {
            // Bersihkan berkas bukti bayar bila transaksi DB gagal (ARCH §7.4 #0)
            if ($stored !== null) {
                $this->proofs->delete($stored['path']);
            }

            throw $e;
        }

        // 11. Setelah commit: notifikasi akan di-dispatch (ARCH §7.4 #8 / Step 8.8)
    }
}
