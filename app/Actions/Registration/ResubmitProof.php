<?php

namespace App\Actions\Registration;

use App\Enums\RegistrationStatus;
use App\Exceptions\RegistrationException;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Services\ProofStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Action pengunggahan ulang bukti pembayaran (F-23, ARCHITECTURE §7.4 & §12).
 *
 * Mengizinkan peserta mengirimkan berkas bukti transfer baru saat pendaftarannya
 * berstatus `needs_revision`. File lama dihapus setelah transaksi sukses (commit),
 * status dikembalikan ke `pending_verification`, `verified_*` dikosongkan,
 * dan dibatasi maksimal 5 kali pengiriman ulang (E-38).
 */
class ResubmitProof
{
    /**
     * Batas maksimal pengunggahan ulang bukti bayar per pendaftaran (F-23, E-38).
     */
    public const MAX_RESUBMISSIONS = 5;

    public function __construct(
        protected ProofStorage $proofs = new ProofStorage,
    ) {}

    /**
     * Unggah ulang bukti pembayaran tiket peserta.
     *
     * @throws RegistrationException
     * @throws ValidationException
     * @throws Throwable
     */
    public function handle(
        Registration $registration,
        User $actor,
        UploadedFile $proof,
    ): Registration {
        // 1. Guard awal status: hanya needs_revision yang boleh mengirim bukti baru (F-23)
        if ($registration->status !== RegistrationStatus::NeedsRevision) {
            throw RegistrationException::resubmitNotAllowed();
        }

        // 2. Guard batas pengiriman ulang (maksimal 5 kali)
        if ($registration->resubmitCount() >= self::MAX_RESUBMISSIONS) {
            throw RegistrationException::resubmitLimit();
        }

        // 3. Simpan berkas baru ke disk privat di luar transaksi database (I/O lambat)
        $stored = $this->proofs->store($proof, $registration->event_id);

        try {
            return DB::transaction(function () use ($registration, $actor, $stored): Registration {
                // 4. Kunci baris registrasi dan event (serialisasi transaksi)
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

                // Re-guard di dalam transaksi untuk konsistensi data
                if ($lockedRegistration->status !== RegistrationStatus::NeedsRevision) {
                    throw RegistrationException::resubmitNotAllowed();
                }

                $resubmitCount = $lockedRegistration->resubmitCount();
                if ($resubmitCount >= self::MAX_RESUBMISSIONS) {
                    throw RegistrationException::resubmitLimit();
                }

                $oldPath = $lockedRegistration->payment_proof_path;
                $oldReviewNote = $lockedRegistration->review_note;

                // 5. Kembalikan status ke pending_verification, perbarui berkas & hash, kosongkan verified_*
                $lockedRegistration->forceFill([
                    'status' => RegistrationStatus::PendingVerification,
                    'payment_proof_path' => $stored['path'],
                    'payment_proof_hash' => $stored['hash'],
                    'proof_uploaded_at' => now(),
                    'verified_at' => null,
                    'verified_by' => null,
                    'review_note' => null,
                ]);
                $lockedRegistration->save();

                // 6. Catat log transisi status dengan mempertahankan catatan revisi lama
                $note = 'Bukti bayar baru diunggah peserta (Unggah ulang ke-'.($resubmitCount + 1).')';
                if ($oldReviewNote) {
                    $note .= '. Catatan revisi sebelumnya: "'.$oldReviewNote.'"';
                }

                $lockedRegistration->logTransition(
                    from: RegistrationStatus::NeedsRevision,
                    to: RegistrationStatus::PendingVerification,
                    actor: $actor,
                    note: $note
                );

                // 7. Hapus berkas lama dari disk privat SETELAH transaksi berhasil commit (F-23)
                DB::afterCommit(function () use ($oldPath): void {
                    if ($oldPath) {
                        $this->proofs->delete($oldPath);
                    }
                });

                return $lockedRegistration;
            });
        } catch (Throwable $e) {
            // Bersihkan berkas baru jika transaksi database gagal
            $this->proofs->delete($stored['path']);
            throw $e;
        }
    }
}
