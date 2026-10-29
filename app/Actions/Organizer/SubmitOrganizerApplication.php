<?php

namespace App\Actions\Organizer;

use App\Enums\ApplicationStatus;
use App\Enums\OrganizationType;
use App\Models\Faculty;
use App\Models\OrganizerApplication;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitOrganizerApplication
{
    /**
     * Jalankan penyimpanan pengajuan penyelenggara dalam transaksi database
     * dengan pessimistic lock (lockForUpdate) pada baris pengguna (BR-17, F-07).
     *
     * @param  array<string, mixed>  $data
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function handle(User $user, array $data): OrganizerApplication
    {
        return DB::transaction(function () use ($user, $data): OrganizerApplication {
            /** @var User $lockedUser */
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            // 1. Validasi otorisasi & status pengguna
            if (! $lockedUser->isActive() || ! $lockedUser->hasVerifiedEmail()) {
                throw new AuthorizationException('Akun harus aktif dan email telah diverifikasi.');
            }

            // 2. Tegakkan aturan "satu pending per user" (FR-ORG-003, BR-17, F-07)
            $hasPending = $lockedUser->organizerApplications()
                ->where('status', ApplicationStatus::Pending)
                ->exists();

            if ($hasPending) {
                throw ValidationException::withMessages([
                    'application' => 'Kamu masih memiliki pengajuan penyelenggara yang sedang menunggu peninjauan.',
                ]);
            }

            // 3. Persiapkan data pengajuan
            $mode = (string) ($data['mode'] ?? 'existing');
            $organizationId = null;
            $proposedOrgName = null;
            $proposedOrgType = null;
            $reason = trim((string) ($data['reason'] ?? ''));

            if ($mode === 'existing') {
                $organizationId = (int) $data['organization_id'];
            } else {
                $proposedOrgName = trim((string) ($data['proposed_org_name'] ?? ''));
                $proposedOrgType = $data['proposed_org_type'] instanceof OrganizationType
                    ? $data['proposed_org_type']
                    : OrganizationType::tryFrom((string) ($data['proposed_org_type'] ?? ''));

                if (! empty($data['faculty_id'])) {
                    $faculty = Faculty::find($data['faculty_id']);
                    if ($faculty) {
                        $reason .= "\n\nNaungan: Fakultas {$faculty->name}";
                    }
                } elseif (! empty($data['study_program_id'])) {
                    $studyProgram = StudyProgram::find($data['study_program_id']);
                    if ($studyProgram) {
                        $reason .= "\n\nNaungan: Program Studi {$studyProgram->name}";
                    }
                }
            }

            /** @var OrganizerApplication $application */
            $application = new OrganizerApplication([
                'user_id' => $lockedUser->id,
                'organization_id' => $organizationId,
                'proposed_org_name' => $proposedOrgName,
                'proposed_org_type' => $proposedOrgType,
                'reason' => $reason,
            ]);

            // Status default: pending (kolom status guarded di model OrganizerApplication)
            $application->forceFill([
                'status' => ApplicationStatus::Pending,
            ])->save();

            return $application;
        });
    }
}
