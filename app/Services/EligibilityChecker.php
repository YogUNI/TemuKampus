<?php

namespace App\Services;

use App\Enums\AccountType;
use App\Enums\Audience;
use App\Models\Event;
use App\Models\StudyProgram;
use App\Models\User;
use App\Support\EligibilitySummary;

/**
 * Service evaluasi eligibilitas peserta terhadap suatu event (BR-04, ARCHITECTURE §7.2).
 *
 * Menjadi Single Source of Truth bagi kelayakan pendaftaran di seluruh sistem:
 * - Dipakai oleh RegistrationGate (evaluasi state CTA pendaftaran detail event).
 * - Dipakai oleh RegisterToEvent (guard transaksi saat mendaftar).
 * - Logikanya selaras 100% dengan query scope Event::eligibleFor(User).
 */
class EligibilityChecker
{
    /**
     * Periksa apakah pengguna memenuhi syarat pendaftaran untuk event tertentu.
     */
    public function check(User $user, Event $event): EligibilityResult
    {
        // 1. Audience: Public -> semua pengguna yang akunnya valid berhak mendaftar
        if ($event->audience === Audience::Public) {
            // Pengguna eksternal non-UMB wajib telah memverifikasi email (F-15/F-16/Event::eligibleFor)
            if ($user->account_type !== AccountType::Umb && ! $user->hasVerifiedEmail()) {
                return EligibilityResult::denied('Verifikasi emailmu dulu untuk mendaftar.');
            }

            return EligibilityResult::allowed();
        }

        // 2. Jika bukan publik, akun harus bertipe UMB (mahasiswa Universitas Mercu Buana)
        if ($user->account_type !== AccountType::Umb) {
            return EligibilityResult::denied('Event ini khusus mahasiswa Universitas Mercu Buana.');
        }

        // 3. Audience: UmbOnly -> seluruh mahasiswa UMB berhak mendaftar
        if ($event->audience === Audience::UmbOnly) {
            return EligibilityResult::allowed();
        }

        // 4. Audience: Restricted
        // Mahasiswa UMB wajib memiliki program studi yang terdata untuk event restricted
        if ($user->study_program_id === null) {
            return EligibilityResult::denied('Data program studimu belum dikenali. Hubungi admin.');
        }

        // Target fakultas dan target prodi
        /** @var array<int, int> $facultyIds */
        $facultyIds = $event->relationLoaded('faculties')
            ? $event->faculties->pluck('id')->all()
            : $event->faculties()->pluck('faculties.id')->all();

        /** @var array<int, int> $programIds */
        $programIds = $event->relationLoaded('studyPrograms')
            ? $event->studyPrograms->pluck('id')->all()
            : $event->studyPrograms()->pluck('study_programs.id')->all();

        $userFacultyId = $user->studyProgram?->faculty_id;
        if ($userFacultyId === null) {
            $userFacultyId = StudyProgram::query()->whereKey($user->study_program_id)->value('faculty_id');
        }

        // Kondisi (a): jika daftar target fakultas ATAU prodi tidak kosong:
        // fakultas pengguna ada di daftar fakultas ATAU prodi pengguna ada di daftar prodi (OR semantics)
        $hasTargetLimits = ! empty($facultyIds) || ! empty($programIds);
        if ($hasTargetLimits) {
            $matchesFaculty = $userFacultyId !== null && in_array($userFacultyId, $facultyIds, true);
            $matchesProgram = in_array($user->study_program_id, $programIds, true);

            if (! $matchesFaculty && ! $matchesProgram) {
                return EligibilityResult::denied('Event ini tidak dibuka untuk fakultas atau program studimu.');
            }
        }

        // Kondisi (b): rentang angkatan (AND semantics)
        $cohort = $user->cohort_year;
        if ($event->cohort_min !== null && ($cohort === null || $cohort < $event->cohort_min)) {
            return EligibilityResult::denied("Event ini untuk angkatan {$event->cohort_min} ke atas.");
        }

        if ($event->cohort_max !== null && ($cohort === null || $cohort > $event->cohort_max)) {
            return EligibilityResult::denied("Event ini untuk angkatan {$event->cohort_max} ke bawah.");
        }

        return EligibilityResult::allowed();
    }

    /**
     * Helper boolean: apakah pengguna berhak mendaftar.
     */
    public function allows(User $user, Event $event): bool
    {
        return $this->check($user, $event)->ok;
    }

    /**
     * Helper boolean: apakah pengguna ditolak/tidak berhak mendaftar.
     */
    public function denies(User $user, Event $event): bool
    {
        return ! $this->check($user, $event)->ok;
    }

    /**
     * Mengembalikan pesan alasan ineligibilitas dengan format kalimat ramah
     * dari EligibilitySummary (misal: "Event ini khusus Teknik Informatika, angkatan 2023–2024.").
     * Mengembalikan null jika pengguna memenuhi syarat.
     */
    public function summaryReason(User $user, Event $event): ?string
    {
        $result = $this->check($user, $event);
        if ($result->ok) {
            return null;
        }

        // Untuk event restricted yang gagal karena prodi/fakultas atau angkatan,
        // berikan kalimat ringkasan target peserta yang ramah
        if ($event->audience === Audience::Restricted && $user->study_program_id !== null) {
            $summary = EligibilitySummary::for($event);

            if (str_starts_with($summary, 'Khusus: ')) {
                return 'Event ini khusus '.substr($summary, 8);
            }

            return 'Event ini '.lcfirst($summary);
        }

        return $result->reason;
    }
}
