<?php

namespace App\Services;

use App\Enums\AccountType;
use App\Enums\Audience;
use App\Models\Event;
use App\Models\StudyProgram;
use App\Models\User;

class EligibilityChecker
{
    /**
     * Periksa eligibilitas pengguna terhadap suatu event (BR-04, ARCHITECTURE §7.2).
     */
    public function check(User $user, Event $event): EligibilityResult
    {
        // 1. Audience: Public -> semua pengguna yang terverifikasi berhak mendaftar
        if ($event->audience === Audience::Public) {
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

        // Eager load pivot faculties & studyPrograms jika belum ter-load
        if (! $event->relationLoaded('faculties')) {
            $event->load('faculties');
        }
        if (! $event->relationLoaded('studyPrograms')) {
            $event->load('studyPrograms');
        }

        /** @var array<int> $facultyIds */
        $facultyIds = $event->faculties->pluck('id')->all();

        /** @var array<int> $programIds */
        $programIds = $event->studyPrograms->pluck('id')->all();

        // Cari fakultas pengguna dari prodi
        $userFacultyId = $user->studyProgram?->faculty_id;
        if ($userFacultyId === null) {
            $userFacultyId = StudyProgram::query()->whereKey($user->study_program_id)->value('faculty_id');
        }

        // Kondisi (a): jika daftar fakultas ATAU daftar prodi tidak kosong:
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
        if ($event->cohort_min !== null && ($user->cohort_year === null || $user->cohort_year < $event->cohort_min)) {
            return EligibilityResult::denied("Event ini untuk angkatan {$event->cohort_min} ke atas.");
        }

        if ($event->cohort_max !== null && ($user->cohort_year === null || $user->cohort_year > $event->cohort_max)) {
            return EligibilityResult::denied("Event ini untuk angkatan {$event->cohort_max} ke bawah.");
        }

        return EligibilityResult::allowed();
    }
}
