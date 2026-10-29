<?php

namespace App\Actions\Organizer;

use App\Enums\ApplicationStatus;
use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Enums\Role;
use App\Models\ModerationLog;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\OrganizerApplication;
use App\Models\StudyProgram;
use App\Models\User;
use App\Notifications\OrganizerApplicationApprovedNotification;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ApproveOrganizerApplication
{
    /**
     * Setujui pengajuan penyelenggara dalam satu transaksi atomik (BR-17, F-08, Arch §7.6).
     *
     * @param  array<string, mixed>  $options
     *
     * @throws DomainException
     * @throws ValidationException
     */
    public function handle(
        OrganizerApplication $application,
        User $superadmin,
        array $options = []
    ): OrganizerApplication {
        return DB::transaction(function () use ($application, $superadmin, $options): OrganizerApplication {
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

            /** @var User $applicant */
            $applicant = User::query()
                ->whereKey($lockedApp->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $isNewOrg = $lockedApp->organization_id === null;
            $organization = null;
            $memberRole = OrganizationRole::Staff;

            if ($isNewOrg) {
                // Organisasi baru yang diusulkan oleh pemohon
                $orgName = trim((string) ($options['name'] ?? $lockedApp->proposed_org_name ?? 'Organisasi Baru'));
                $orgType = isset($options['type'])
                    ? ($options['type'] instanceof OrganizationType ? $options['type'] : OrganizationType::from((string) $options['type']))
                    : ($lockedApp->proposed_org_type ?? OrganizationType::Lainnya);

                // Cek apakah organisasi dengan nama yang sama sudah dibuat sementara waktu
                $existingCollision = Organization::query()
                    ->whereRaw('LOWER(name) = ?', [mb_strtolower($orgName)])
                    ->first();

                if ($existingCollision) {
                    throw ValidationException::withMessages([
                        'name' => "Organisasi dengan nama '{$orgName}' sudah terdaftar. Kamu dapat menyetujui pengajuan ini dan menggabungkannya ke organisasi yang ada.",
                    ]);
                }

                $slug = Organization::generateUniqueSlug($orgName);

                $facultyId = $options['faculty_id'] ?? null;
                $studyProgramId = $options['study_program_id'] ?? null;

                if (! empty($studyProgramId) && empty($facultyId)) {
                    $studyProgram = StudyProgram::find($studyProgramId);
                    $facultyId = $studyProgram?->faculty_id;
                }

                $organization = new Organization([
                    'name' => $orgName,
                    'slug' => $slug,
                    'type' => $orgType,
                    'faculty_id' => $facultyId,
                    'study_program_id' => $studyProgramId,
                    'description' => "Organisasi {$orgName} di TemuKampus.",
                ]);

                $organization->forceFill([
                    'status' => OrganizationStatus::Active,
                ])->save();

                // Pembuat organisasi baru otomatis menjadi owner
                $memberRole = OrganizationRole::Owner;
            } else {
                // Bergabung ke organisasi yang sudah ada
                /** @var Organization $organization */
                $organization = Organization::query()
                    ->whereKey($lockedApp->organization_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                // Anggota yang bergabung ke organisasi terdaftar menjadi staff
                $memberRole = OrganizationRole::Staff;
            }

            // 2. Tambahkan pemohon ke dalam organisasi_members (jika belum ada)
            OrganizationMember::query()->firstOrCreate(
                [
                    'organization_id' => $organization->id,
                    'user_id' => $applicant->id,
                ],
                [
                    'role' => $memberRole,
                ]
            );

            // 3. Ubah role pemohon menjadi admin (panitia), kecuali jika pemohon sudah superadmin
            if ($applicant->role !== Role::Superadmin) {
                $applicant->forceFill([
                    'role' => Role::Admin,
                ])->save();
            }

            // 4. Perbarui status pengajuan menjadi approved
            $lockedApp->forceFill([
                'organization_id' => $organization->id,
                'status' => ApplicationStatus::Approved,
                'reviewed_by' => $superadmin->id,
                'reviewed_at' => now(),
            ])->save();

            // 5. Catat log audit moderasi
            ModerationLog::create([
                'actor_id' => $superadmin->id,
                'action' => 'application.approve',
                'target_type' => 'organizer_application',
                'target_id' => $lockedApp->id,
                'reason' => null,
                'meta' => [
                    'organization_id' => $organization->id,
                    'organization_name' => $organization->name,
                    'is_new_org' => $isNewOrg,
                    'assigned_role' => $memberRole->value,
                ],
            ]);

            // 6. Kirim notifikasi email M10 ke pemohon
            $applicant->notify(new OrganizerApplicationApprovedNotification($lockedApp, $organization));

            // 7. Hapus cache dashboard superadmin
            Cache::forget('admin.dashboard.v1');

            return $lockedApp;
        });
    }
}
