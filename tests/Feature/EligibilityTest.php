<?php

use App\Enums\Audience;
use App\Enums\OrganizationRole;
use App\Enums\OrganizationStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\User;
use App\Services\EligibilityChecker;
use App\Support\EligibilitySummary;

describe('Sub-step 6.5: Eligibility Builder, EligibilityChecker, and EligibilitySummary (F-12, BR-04, ARCHITECTURE §7.2 & §14)', function () {

    it('allows any verified user for public event (BR-04)', function () {
        $checker = app(EligibilityChecker::class);
        $event = Event::factory()->published()->create([
            'audience' => Audience::Public,
        ]);

        $umbUser = User::factory()->umb()->create();
        $externalUser = User::factory()->external()->create();

        $umbResult = $checker->check($umbUser, $event);
        $extResult = $checker->check($externalUser, $event);

        expect($umbResult->ok)->toBeTrue()
            ->and($umbResult->reason)->toBeNull()
            ->and($extResult->ok)->toBeTrue()
            ->and($extResult->reason)->toBeNull();

        // Cek keselarasan dengan scope eligibleFor
        expect(Event::query()->whereKey($event->id)->eligibleFor($umbUser)->exists())->toBeTrue()
            ->and(Event::query()->whereKey($event->id)->eligibleFor($externalUser)->exists())->toBeTrue();
    });

    it('allows only UMB students for umb_only event (BR-04)', function () {
        $checker = app(EligibilityChecker::class);
        $event = Event::factory()->published()->create([
            'audience' => Audience::UmbOnly,
        ]);

        $umbUser = User::factory()->umb()->create();
        $externalUser = User::factory()->external()->create();

        $umbResult = $checker->check($umbUser, $event);
        $extResult = $checker->check($externalUser, $event);

        expect($umbResult->ok)->toBeTrue()
            ->and($extResult->ok)->toBeFalse()
            ->and($extResult->reason)->toBe('Event ini khusus mahasiswa Universitas Mercu Buana.');

        // Scope eligibleFor
        expect(Event::query()->whereKey($event->id)->eligibleFor($umbUser)->exists())->toBeTrue()
            ->and(Event::query()->whereKey($event->id)->eligibleFor($externalUser)->exists())->toBeFalse();
    });

    it('rejects UMB student without recognized study program for restricted event (BR-04)', function () {
        $checker = app(EligibilityChecker::class);
        $event = Event::factory()->published()->create([
            'audience' => Audience::Restricted,
        ]);

        $userWithoutProgram = User::factory()->umb()->create([
            'study_program_id' => null,
        ]);

        $result = $checker->check($userWithoutProgram, $event);

        expect($result->ok)->toBeFalse()
            ->and($result->reason)->toBe('Data program studimu belum dikenali. Hubungi admin.');

        expect(Event::query()->whereKey($event->id)->eligibleFor($userWithoutProgram)->exists())->toBeFalse();
    });

    it('evaluates OR semantics between faculties and study programs for restricted event (BR-04)', function () {
        $checker = app(EligibilityChecker::class);

        $facultyFasilkom = Faculty::factory()->create(['name' => 'Fakultas Ilmu Komputer']);
        $facultyTeknik = Faculty::factory()->create(['name' => 'Fakultas Teknik']);

        $prodiInformatika = StudyProgram::factory()->create(['name' => 'Teknik Informatika', 'faculty_id' => $facultyFasilkom->id]);
        $prodiSistemInformasi = StudyProgram::factory()->create(['name' => 'Sistem Informasi', 'faculty_id' => $facultyFasilkom->id]);
        $prodiTeknikSipil = StudyProgram::factory()->create(['name' => 'Teknik Sipil', 'faculty_id' => $facultyTeknik->id]);
        $prodiTeknikMesin = StudyProgram::factory()->create(['name' => 'Teknik Mesin', 'faculty_id' => $facultyTeknik->id]);

        // Event membuka Fakultas Ilmu Komputer ATAU Prodi Teknik Sipil
        $event = Event::factory()->published()->create([
            'audience' => Audience::Restricted,
        ]);
        $event->faculties()->attach($facultyFasilkom->id);
        $event->studyPrograms()->attach($prodiTeknikSipil->id);

        $userInformatika = User::factory()->umb()->create(['study_program_id' => $prodiInformatika->id]);
        $userSistemInformasi = User::factory()->umb()->create(['study_program_id' => $prodiSistemInformasi->id]);
        $userTeknikSipil = User::factory()->umb()->create(['study_program_id' => $prodiTeknikSipil->id]);
        $userTeknikMesin = User::factory()->umb()->create(['study_program_id' => $prodiTeknikMesin->id]);

        // Informatika & SI lolos lewat kecocokan Fakultas Fasilkom
        expect($checker->check($userInformatika, $event)->ok)->toBeTrue()
            ->and($checker->check($userSistemInformasi, $event)->ok)->toBeTrue();

        // Teknik Sipil lolos lewat kecocokan Prodi
        expect($checker->check($userTeknikSipil, $event)->ok)->toBeTrue();

        // Teknik Mesin ditolak karena bukan Fasilkom dan bukan Teknik Sipil
        $mesinResult = $checker->check($userTeknikMesin, $event);
        expect($mesinResult->ok)->toBeFalse()
            ->and($mesinResult->reason)->toBe('Event ini tidak dibuka untuk fakultas atau program studimu.');

        // Verifikasi keselarasan dengan Eloquent scope eligibleFor
        expect(Event::query()->whereKey($event->id)->eligibleFor($userInformatika)->exists())->toBeTrue()
            ->and(Event::query()->whereKey($event->id)->eligibleFor($userSistemInformasi)->exists())->toBeTrue()
            ->and(Event::query()->whereKey($event->id)->eligibleFor($userTeknikSipil)->exists())->toBeTrue()
            ->and(Event::query()->whereKey($event->id)->eligibleFor($userTeknikMesin)->exists())->toBeFalse();
    });

    it('evaluates AND semantics for cohort range on restricted event (BR-04)', function () {
        $checker = app(EligibilityChecker::class);

        $faculty = Faculty::factory()->create();
        $prodi = StudyProgram::factory()->create(['faculty_id' => $faculty->id]);

        $event = Event::factory()->published()->create([
            'audience' => Audience::Restricted,
            'cohort_min' => 2022,
            'cohort_max' => 2024,
        ]);
        $event->studyPrograms()->attach($prodi->id);

        $user2021 = User::factory()->umb()->create(['study_program_id' => $prodi->id, 'cohort_year' => 2021]);
        $user2022 = User::factory()->umb()->create(['study_program_id' => $prodi->id, 'cohort_year' => 2022]);
        $user2023 = User::factory()->umb()->create(['study_program_id' => $prodi->id, 'cohort_year' => 2023]);
        $user2024 = User::factory()->umb()->create(['study_program_id' => $prodi->id, 'cohort_year' => 2024]);
        $user2025 = User::factory()->umb()->create(['study_program_id' => $prodi->id, 'cohort_year' => 2025]);

        expect($checker->check($user2021, $event)->ok)->toBeFalse()
            ->and($checker->check($user2021, $event)->reason)->toBe('Event ini untuk angkatan 2022 ke atas.')
            ->and($checker->check($user2022, $event)->ok)->toBeTrue()
            ->and($checker->check($user2023, $event)->ok)->toBeTrue()
            ->and($checker->check($user2024, $event)->ok)->toBeTrue()
            ->and($checker->check($user2025, $event)->ok)->toBeFalse()
            ->and($checker->check($user2025, $event)->reason)->toBe('Event ini untuk angkatan 2024 ke bawah.');

        // Scope eligibleFor
        expect(Event::query()->whereKey($event->id)->eligibleFor($user2021)->exists())->toBeFalse()
            ->and(Event::query()->whereKey($event->id)->eligibleFor($user2023)->exists())->toBeTrue()
            ->and(Event::query()->whereKey($event->id)->eligibleFor($user2025)->exists())->toBeFalse();
    });

    it('generates consistent eligibility summary sentence across model and helper (F-12)', function () {
        $faculty = Faculty::factory()->create(['name' => 'Fakultas Desain']);
        $prodi = StudyProgram::factory()->create(['name' => 'Desain Komunikasi Visual', 'faculty_id' => $faculty->id]);

        $event = Event::factory()->published()->create([
            'title' => 'Pameran Karya Seni',
            'audience' => Audience::Restricted,
            'cohort_min' => 2023,
            'cohort_max' => 2024,
        ]);
        $event->studyPrograms()->attach($prodi->id);
        $event->faculties()->attach($faculty->id);

        $summary = $event->eligibilitySummary();

        expect($summary)->toBe(EligibilitySummary::for($event))
            ->and($summary)->toStartWith('Khusus: ')
            ->and($summary)->toContain('Desain Komunikasi Visual')
            ->and($summary)->toContain('Fakultas Desain')
            ->and($summary)->toContain('angkatan 2023–2024');
    });

    it('renders search filter and warning on wizard edit view when active registrations exist (F-12)', function () {
        $org = Organization::factory()->create(['status' => OrganizationStatus::Active]);
        $admin = User::factory()->umb()->admin()->create();
        $org->members()->create(['user_id' => $admin->id, 'role' => OrganizationRole::Owner]);

        $event = Event::factory()->for($org)->draft()->create([
            'audience' => Audience::UmbOnly,
        ]);

        // Simulasikan ada 1 pendaftaran aktif
        Registration::factory()->for($event)->create([
            'status' => RegistrationStatus::Confirmed,
        ]);

        $response = $this->actingAs($admin)
            ->withSession(['active_organization_id' => $org->id])
            ->get(route('organizer.events.edit', $event));

        $response->assertOk()
            ->assertSee('Cari program studi...')
            ->assertSee('Pendaftar yang sudah masuk tidak ikut terpengaruh.');
    });
});
