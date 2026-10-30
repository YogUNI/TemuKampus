<?php

use App\Enums\Audience;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\EligibilityChecker;

/*
|--------------------------------------------------------------------------
| Sub-step 8.1a: Data-Driven Eligibility Tests (BR-04, ARCHITECTURE §7.2)
|--------------------------------------------------------------------------
|
| Memastikan keselarasan 100% antara:
| 1. Evaluasi PHP di EligibilityChecker::check(User, Event)
| 2. Evaluasi SQL di Query Scope Event::eligibleFor(User)
|
| Keduanya diuji bersamaan menggunakan dataset kombinasi audience, prodi,
| fakultas, dan rentang angkatan (data-driven test).
|
*/

beforeEach(function () {
    $this->checker = app(EligibilityChecker::class);
});

describe('Step 8.1a: Data-Driven Eligibility Parity (Service vs SQL Scope)', function () {

    it('verifies public event eligibility parity across verified UMB and verified external users', function () {
        $event = Event::factory()->published()->create([
            'audience' => Audience::Public,
        ]);

        $umbVerified = User::factory()->umb()->create(['email_verified_at' => now()]);
        $extVerified = User::factory()->external()->create(['email_verified_at' => now()]);

        // 1. Service check
        expect($this->checker->check($umbVerified, $event)->ok)->toBeTrue()
            ->and($this->checker->allows($umbVerified, $event))->toBeTrue()
            ->and($this->checker->summaryReason($umbVerified, $event))->toBeNull()
            ->and($this->checker->check($extVerified, $event)->ok)->toBeTrue()
            ->and($this->checker->allows($extVerified, $event))->toBeTrue();

        // 2. SQL Scope check
        expect(Event::query()->whereKey($event->id)->eligibleFor($umbVerified)->exists())->toBeTrue()
            ->and(Event::query()->whereKey($event->id)->eligibleFor($extVerified)->exists())->toBeTrue();
    });

    it('verifies unverified external user is excluded from public event in both service and scope', function () {
        $event = Event::factory()->published()->create([
            'audience' => Audience::Public,
        ]);

        $extUnverified = User::factory()->external()->unverified()->create();

        expect($this->checker->check($extUnverified, $event)->ok)->toBeFalse()
            ->and($this->checker->denies($extUnverified, $event))->toBeTrue()
            ->and($this->checker->check($extUnverified, $event)->reason)->toBe('Verifikasi emailmu dulu untuk mendaftar.')
            ->and(Event::query()->whereKey($event->id)->eligibleFor($extUnverified)->exists())->toBeFalse();
    });

    it('verifies umb_only audience allows any UMB student and excludes external students', function () {
        $event = Event::factory()->published()->create([
            'audience' => Audience::UmbOnly,
        ]);

        $umbStudent = User::factory()->umb()->create();
        $extStudent = User::factory()->external()->create();

        // UMB Student
        expect($this->checker->check($umbStudent, $event)->ok)->toBeTrue()
            ->and($this->checker->allows($umbStudent, $event))->toBeTrue()
            ->and(Event::query()->whereKey($event->id)->eligibleFor($umbStudent)->exists())->toBeTrue();

        // External Student
        $extResult = $this->checker->check($extStudent, $event);
        expect($extResult->ok)->toBeFalse()
            ->and($extResult->reason)->toBe('Event ini khusus mahasiswa Universitas Mercu Buana.')
            ->and($this->checker->summaryReason($extStudent, $event))->toBe('Event ini khusus mahasiswa Universitas Mercu Buana.')
            ->and(Event::query()->whereKey($event->id)->eligibleFor($extStudent)->exists())->toBeFalse();
    });

    it('verifies restricted audience rejects UMB user with unrecognized study program', function () {
        $event = Event::factory()->published()->create([
            'audience' => Audience::Restricted,
        ]);

        $userUnknownNim = User::factory()->umb()->withUnknownNim()->create();

        $result = $this->checker->check($userUnknownNim, $event);
        expect($result->ok)->toBeFalse()
            ->and($result->reason)->toBe('Data program studimu belum dikenali. Hubungi admin.')
            ->and($this->checker->summaryReason($userUnknownNim, $event))->toBe('Data program studimu belum dikenali. Hubungi admin.')
            ->and(Event::query()->whereKey($event->id)->eligibleFor($userUnknownNim)->exists())->toBeFalse();
    });

    it('evaluates comprehensive dataset matrix of targets and cohorts with exact service-scope parity', function (
        string $description,
        array $eventTargets, // ['faculties' => [...], 'programs' => [...], 'cohort_min' => ?, 'cohort_max' => ?]
        array $userAttributes, // ['faculty' => ?, 'program' => ?, 'cohort' => ?]
        bool $expectedEligible
    ) {
        // 1. Setup Fakuktas & Prodi
        $facultyFasilkom = Faculty::factory()->create(['name' => 'FASILKOM']);
        $facultyTeknik = Faculty::factory()->create(['name' => 'Teknik']);
        $facultyEkonomi = Faculty::factory()->create(['name' => 'FEB']);

        $prodiTI = StudyProgram::factory()->create(['name' => 'Teknik Informatika', 'faculty_id' => $facultyFasilkom->id]);
        $prodiSI = StudyProgram::factory()->create(['name' => 'Sistem Informasi', 'faculty_id' => $facultyFasilkom->id]);
        $prodiSipil = StudyProgram::factory()->create(['name' => 'Teknik Sipil', 'faculty_id' => $facultyTeknik->id]);
        $prodiMesin = StudyProgram::factory()->create(['name' => 'Teknik Mesin', 'faculty_id' => $facultyTeknik->id]);
        $prodiAkun = StudyProgram::factory()->create(['name' => 'Akuntansi', 'faculty_id' => $facultyEkonomi->id]);

        $prodiMap = [
            'TI' => $prodiTI,
            'SI' => $prodiSI,
            'Sipil' => $prodiSipil,
            'Mesin' => $prodiMesin,
            'Akun' => $prodiAkun,
        ];

        $facultyMap = [
            'FASILKOM' => $facultyFasilkom,
            'Teknik' => $facultyTeknik,
            'FEB' => $facultyEkonomi,
        ];

        // 2. Buat Event Restricted
        $event = Event::factory()->published()->create([
            'audience' => Audience::Restricted,
            'cohort_min' => $eventTargets['cohort_min'] ?? null,
            'cohort_max' => $eventTargets['cohort_max'] ?? null,
        ]);

        if (! empty($eventTargets['faculties'])) {
            foreach ($eventTargets['faculties'] as $facKey) {
                $event->faculties()->attach($facultyMap[$facKey]->id);
            }
        }

        if (! empty($eventTargets['programs'])) {
            foreach ($eventTargets['programs'] as $progKey) {
                $event->studyPrograms()->attach($prodiMap[$progKey]->id);
            }
        }

        // 3. Buat User Mahasiswa UMB
        $targetProdi = $prodiMap[$userAttributes['program']];
        $user = User::factory()->umb()->create([
            'study_program_id' => $targetProdi->id,
            'cohort_year' => $userAttributes['cohort'],
        ]);

        // 4. Uji Service & Scope
        $checkerResult = $this->checker->check($user, $event);
        $scopeMatch = Event::query()->whereKey($event->id)->eligibleFor($user)->exists();

        expect($checkerResult->ok)->toBe($expectedEligible, "EligibilityChecker failure for: {$description}")
            ->and($scopeMatch)->toBe($expectedEligible, "Event::eligibleFor scope failure for: {$description}");

        if (! $expectedEligible) {
            expect($checkerResult->reason)->not->toBeNull()
                ->and($this->checker->summaryReason($user, $event))->not->toBeNull();
        }
    })->with([
        // Kasus 1: Target Tunggal Fakultas (Mahasiswa di prodi dalam fakultas tersebut)
        [
            'description' => 'Target fakultas FASILKOM, mahasiswa Prodi TI lolos',
            'eventTargets' => ['faculties' => ['FASILKOM']],
            'userAttributes' => ['program' => 'TI', 'cohort' => 2024],
            'expectedEligible' => true,
        ],
        [
            'description' => 'Target fakultas FASILKOM, mahasiswa Prodi SI lolos',
            'eventTargets' => ['faculties' => ['FASILKOM']],
            'userAttributes' => ['program' => 'SI', 'cohort' => 2024],
            'expectedEligible' => true,
        ],
        [
            'description' => 'Target fakultas FASILKOM, mahasiswa Prodi Sipil gagal',
            'eventTargets' => ['faculties' => ['FASILKOM']],
            'userAttributes' => ['program' => 'Sipil', 'cohort' => 2024],
            'expectedEligible' => false,
        ],

        // Kasus 2: Target Spesifik Program Studi
        [
            'description' => 'Target Prodi TI saja, mahasiswa TI lolos',
            'eventTargets' => ['programs' => ['TI']],
            'userAttributes' => ['program' => 'TI', 'cohort' => 2024],
            'expectedEligible' => true,
        ],
        [
            'description' => 'Target Prodi TI saja, mahasiswa SI (satu fakultas) gagal',
            'eventTargets' => ['programs' => ['TI']],
            'userAttributes' => ['program' => 'SI', 'cohort' => 2024],
            'expectedEligible' => false,
        ],

        // Kasus 3: Semantik OR (Target Fakultas FASILKOM ATAU Prodi Teknik Sipil)
        [
            'description' => 'Target FASILKOM ATAU Sipil: Mahasiswa SI lolos via Fakultas',
            'eventTargets' => ['faculties' => ['FASILKOM'], 'programs' => ['Sipil']],
            'userAttributes' => ['program' => 'SI', 'cohort' => 2024],
            'expectedEligible' => true,
        ],
        [
            'description' => 'Target FASILKOM ATAU Sipil: Mahasiswa Sipil lolos via Prodi',
            'eventTargets' => ['faculties' => ['FASILKOM'], 'programs' => ['Sipil']],
            'userAttributes' => ['program' => 'Sipil', 'cohort' => 2024],
            'expectedEligible' => true,
        ],
        [
            'description' => 'Target FASILKOM ATAU Sipil: Mahasiswa Mesin gagal (Fakultas Teknik bukan target)',
            'eventTargets' => ['faculties' => ['FASILKOM'], 'programs' => ['Sipil']],
            'userAttributes' => ['program' => 'Mesin', 'cohort' => 2024],
            'expectedEligible' => false,
        ],
        [
            'description' => 'Target FASILKOM ATAU Sipil: Mahasiswa Akuntansi FEB gagal',
            'eventTargets' => ['faculties' => ['FASILKOM'], 'programs' => ['Sipil']],
            'userAttributes' => ['program' => 'Akun', 'cohort' => 2024],
            'expectedEligible' => false,
        ],

        // Kasus 4: Rentang Angkatan Semantik AND (Min 2022, Max 2024)
        [
            'description' => 'Rentang 2022-2024: Angkatan 2021 gagal (terlalu tua)',
            'eventTargets' => ['programs' => ['TI'], 'cohort_min' => 2022, 'cohort_max' => 2024],
            'userAttributes' => ['program' => 'TI', 'cohort' => 2021],
            'expectedEligible' => false,
        ],
        [
            'description' => 'Rentang 2022-2024: Angkatan 2022 lolos (batas bawah)',
            'eventTargets' => ['programs' => ['TI'], 'cohort_min' => 2022, 'cohort_max' => 2024],
            'userAttributes' => ['program' => 'TI', 'cohort' => 2022],
            'expectedEligible' => true,
        ],
        [
            'description' => 'Rentang 2022-2024: Angkatan 2023 lolos (tengah)',
            'eventTargets' => ['programs' => ['TI'], 'cohort_min' => 2022, 'cohort_max' => 2024],
            'userAttributes' => ['program' => 'TI', 'cohort' => 2023],
            'expectedEligible' => true,
        ],
        [
            'description' => 'Rentang 2022-2024: Angkatan 2024 lolos (batas atas)',
            'eventTargets' => ['programs' => ['TI'], 'cohort_min' => 2022, 'cohort_max' => 2024],
            'userAttributes' => ['program' => 'TI', 'cohort' => 2024],
            'expectedEligible' => true,
        ],
        [
            'description' => 'Rentang 2022-2024: Angkatan 2025 gagal (terlalu muda)',
            'eventTargets' => ['programs' => ['TI'], 'cohort_min' => 2022, 'cohort_max' => 2024],
            'userAttributes' => ['program' => 'TI', 'cohort' => 2025],
            'expectedEligible' => false,
        ],

        // Kasus 5: Batas Min Saja (Min 2023)
        [
            'description' => 'Hanya Min 2023: Angkatan 2022 gagal',
            'eventTargets' => ['programs' => ['TI'], 'cohort_min' => 2023],
            'userAttributes' => ['program' => 'TI', 'cohort' => 2022],
            'expectedEligible' => false,
        ],
        [
            'description' => 'Hanya Min 2023: Angkatan 2024 lolos',
            'eventTargets' => ['programs' => ['TI'], 'cohort_min' => 2023],
            'userAttributes' => ['program' => 'TI', 'cohort' => 2024],
            'expectedEligible' => true,
        ],

        // Kasus 6: Batas Max Saja (Max 2023)
        [
            'description' => 'Hanya Max 2023: Angkatan 2020 lolos',
            'eventTargets' => ['programs' => ['TI'], 'cohort_max' => 2023],
            'userAttributes' => ['program' => 'TI', 'cohort' => 2020],
            'expectedEligible' => true,
        ],
        [
            'description' => 'Hanya Max 2023: Angkatan 2024 gagal',
            'eventTargets' => ['programs' => ['TI'], 'cohort_max' => 2023],
            'userAttributes' => ['program' => 'TI', 'cohort' => 2024],
            'expectedEligible' => false,
        ],

        // Kasus 7: Restricted Terbuka (Tanpa target fakultas, prodi, maupun angkatan)
        [
            'description' => 'Restricted tanpa batasan fakultas/prodi/angkatan: Semua mahasiswa UMB lolos',
            'eventTargets' => [],
            'userAttributes' => ['program' => 'Akun', 'cohort' => 2024],
            'expectedEligible' => true,
        ],
    ]);
});
