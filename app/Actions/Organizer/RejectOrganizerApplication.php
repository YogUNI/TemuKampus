<?php

namespace App\Actions\Organizer;

use App\Enums\ApplicationStatus;
use App\Models\ModerationLog;
use App\Models\OrganizerApplication;
use App\Models\User;
use App\Notifications\OrganizerApplicationRejectedNotification;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RejectOrganizerApplication
{
    /**
     * Tolak pengajuan penyelenggara dengan catatan review wajib (F-08, BR-17).
     *
     * @throws DomainException
     * @throws ValidationException
     */
    public function handle(
        OrganizerApplication $application,
        User $superadmin,
        string $reviewNote
    ): OrganizerApplication {
        $cleanNote = trim($reviewNote);

        if (mb_strlen($cleanNote) < 10 || mb_strlen($cleanNote) > 500) {
            throw ValidationException::withMessages([
                'review_note' => 'Catatan penolakan wajib diisi antara 10 hingga 500 karakter.',
            ]);
        }

        return DB::transaction(function () use ($application, $superadmin, $cleanNote): OrganizerApplication {
            /** @var OrganizerApplication $lockedApp */
            $lockedApp = OrganizerApplication::query()
                ->whereKey($application->id)
                ->lockForUpdate()
                ->firstOrFail();

            // 1. Cek idempotensi: pengajuan harus berstatus pending
            if ($lockedApp->status !== ApplicationStatus::Pending) {
                $reviewerName = $lockedApp->reviewer instanceof User ? $lockedApp->reviewer->name : 'Admin';
                throw new DomainException("Pengajuan ini sudah ditinjau oleh {$reviewerName}.");
            }

            // 2. Perbarui status pengajuan menjadi rejected
            $lockedApp->forceFill([
                'status' => ApplicationStatus::Rejected,
                'reviewed_by' => $superadmin->id,
                'reviewed_at' => now(),
                'review_note' => $cleanNote,
            ])->save();

            // 3. Catat ke log moderasi
            ModerationLog::create([
                'actor_id' => $superadmin->id,
                'action' => 'application.reject',
                'target_type' => 'organizer_application',
                'target_id' => $lockedApp->id,
                'reason' => $cleanNote,
                'meta' => null,
            ]);

            // 4. Kirim notifikasi email M11 ke pemohon
            /** @var User $applicant */
            $applicant = $lockedApp->user;
            $applicant->notify(new OrganizerApplicationRejectedNotification($lockedApp));

            // 5. Hapus cache dashboard superadmin
            Cache::forget('admin.dashboard.v1');

            return $lockedApp;
        });
    }
}
