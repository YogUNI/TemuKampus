<?php

use App\Enums\ApplicationStatus;
use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Category;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\OrganizerApplication;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/*
|--------------------------------------------------------------------------
| Data referensi (dibaca dari CSV)
|--------------------------------------------------------------------------
*/

it('seeds reference data from the CSV files', function () {
    $this->seed();

    expect(Faculty::count())->toBe(6)
        ->and(StudyProgram::count())->toBe(17)
        ->and(Category::count())->toBe(9)
        ->and(Organization::count())->toBe(41)
        ->and(OrganizationMember::count())->toBe(0); // organisasi tanpa anggota
});

it('is idempotent when seeded twice', function () {
    $this->seed();
    $this->seed();

    expect(Faculty::count())->toBe(6)
        ->and(StudyProgram::count())->toBe(17)
        ->and(Category::count())->toBe(9)
        ->and(Organization::count())->toBe(41);
});

it('links HIMA to its study program and faculty', function () {
    $this->seed();

    $organization = Organization::query()->where('name', 'HIMA Teknik Informatika')->firstOrFail();
    $program = StudyProgram::query()->where('code', '415')->firstOrFail();

    expect($organization->type)->toBe(OrganizationType::Hima)
        ->and($organization->study_program_id)->toBe($program->id)
        ->and($program->name)->toBe('Teknik Informatika')
        ->and($program->faculty->code)->toBe('FASILKOM');
});

it('skips rows the team has not verified yet', function () {
    $this->seed();

    expect(Organization::query()->where('name', 'Korean Club')->exists())->toBeFalse()
        ->and(Organization::query()->where('name', 'Debate')->exists())->toBeFalse();
});

it('stores every organisation with a valid enum type', function () {
    $this->seed();

    $types = Organization::query()->pluck('type')->unique();

    expect($types)->not->toBeEmpty();

    foreach ($types as $type) {
        expect($type)->toBeInstanceOf(OrganizationType::class);
    }

    expect(Organization::query()->where('status', OrganizationStatus::Active->value)->count())->toBe(41);
});

it('creates the superadmin from the environment', function () {
    $this->seed();

    $superadmin = User::query()->where('role', Role::Superadmin->value)->firstOrFail();

    expect($superadmin->email)->toBe(config('temukampus.seed.superadmin_email'))
        ->and($superadmin->status)->toBe(UserStatus::Active)
        ->and($superadmin->email_verified_at)->not->toBeNull()
        ->and(Hash::check((string) config('temukampus.seed.superadmin_password'), $superadmin->password))->toBeTrue();
});

it('does not run the demo seeder outside local and staging', function () {
    $this->seed();

    expect(User::query()->where('role', Role::Admin->value)->count())->toBe(0)
        ->and(Event::count())->toBe(0)
        ->and(Registration::count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Data demo
|--------------------------------------------------------------------------
*/

it('seeds the demo dataset with every UI state', function () {
    Storage::fake('proofs');
    app()['env'] = 'local';

    $this->seed(DemoSeeder::class);

    // organisasi
    expect(Organization::count())->toBe(8)
        ->and(Organization::query()->where('status', OrganizationStatus::Suspended->value)->count())->toBe(1)
        ->and(Organization::query()->where('name', 'UKM Debat')->firstOrFail()->status)
        ->toBe(OrganizationStatus::Suspended);

    // panitia & peserta
    expect(User::query()->where('role', Role::Admin->value)->count())->toBe(8)
        ->and(OrganizationMember::count())->toBe(9)
        ->and(User::query()->where('role', Role::User->value)->count())->toBe(86)
        ->and(User::query()->where('email_verified_at', null)->count())->toBe(5)
        ->and(User::query()->where('status', UserStatus::Suspended->value)->count())->toBe(2);

    // NIM
    $withNim = User::query()->whereNotNull('nim')->get();
    expect($withNim->count())->toBeGreaterThanOrEqual(70);

    foreach ($withNim as $user) {
        expect($user->nim)->toMatch('/^\d{11}$/');
    }

    $unknownPrograms = User::query()
        ->where(function ($query) {
            foreach (['999', '888', '777'] as $code) {
                $query->orWhere('nim', 'like', $code.'%');
            }
        })
        ->count();

    expect($unknownPrograms)->toBe(3);

    // event
    expect(Event::count())->toBe(18)
        ->and(Event::query()->where('status', EventStatus::Draft->value)->count())->toBe(1)
        ->and(Event::query()->where('status', EventStatus::Cancelled->value)->count())->toBe(1)
        ->and(Event::query()->whereNotNull('hidden_at')->count())->toBe(1)
        ->and(Event::query()->where('format', EventFormat::Online->value)->count())->toBe(1)
        ->and(Event::query()->where('format', EventFormat::Hybrid->value)->count())->toBe(2)
        ->and(Event::query()->whereNull('quota')->count())->toBe(1)
        ->and(Event::query()->where('audience', 'restricted')->count())->toBe(1)
        ->and(Event::query()->whereNotNull('registration_open_at')->where('registration_open_at', '>', now())->count())->toBe(1)
        ->and(Event::query()->whereNotNull('registration_close_at')->where('registration_close_at', '<', now())->count())->toBe(1);

    // event penuh
    $full = Event::query()->where('slug', 'hima-ti-coding-bootcamp')->firstOrFail();
    expect($full->registrationsCount)->toBe($full->quota);

    // event restricted
    $restricted = Event::query()->where('slug', 'seminar-karier-fasilkom')->firstOrFail();
    expect($restricted->faculties)->toHaveCount(1)
        ->and($restricted->studyPrograms)->toHaveCount(2)
        ->and($restricted->cohort_min)->toBe(2022)
        ->and($restricted->cohort_max)->toBe(2025);

    // pendaftaran
    expect(Registration::count())->toBe(300);

    foreach (RegistrationStatus::cases() as $status) {
        expect(Registration::query()->where('status', $status->value)->count())->toBeGreaterThan(0);
    }

    expect(Registration::query()->whereNotNull('checked_in_at')->count())->toBeGreaterThan(0)
        ->and(Registration::query()->whereNotNull('payment_proof_path')->count())->toBeGreaterThan(0);

    // beberapa pendaftaran memakai bukti yang sama (deteksi duplikat)
    $duplicates = Registration::query()
        ->selectRaw('payment_proof_hash, COUNT(*) as total')
        ->whereNotNull('payment_proof_hash')
        ->groupBy('payment_proof_hash')
        ->havingRaw('COUNT(*) > 1')
        ->get();

    expect($duplicates)->not->toBeEmpty();

    // pengajuan penyelenggara
    expect(OrganizerApplication::count())->toBe(6)
        ->and(OrganizerApplication::query()->where('status', ApplicationStatus::Pending->value)->count())->toBe(3)
        ->and(OrganizerApplication::query()->where('status', ApplicationStatus::Approved->value)->count())->toBe(2)
        ->and(OrganizerApplication::query()->where('status', ApplicationStatus::Rejected->value)->count())->toBe(1);
});

it('stores demo payment proofs on the private disk', function () {
    Storage::fake('proofs');
    app()['env'] = 'local';

    $this->seed(DemoSeeder::class);

    $paths = Registration::query()->whereNotNull('payment_proof_path')->pluck('payment_proof_path');

    expect($paths)->not->toBeEmpty();

    foreach ($paths->take(10) as $path) {
        expect(Storage::disk('proofs')->exists($path))->toBeTrue();
    }

    // tidak ada berkas yang bocor ke disk publik
    expect(Storage::disk('public')->allFiles('proofs'))->toBe([]);
});

it('does not duplicate demo rows when seeded twice', function () {
    Storage::fake('proofs');
    app()['env'] = 'local';

    $this->seed(DemoSeeder::class);
    $this->seed(DemoSeeder::class);

    expect(Organization::count())->toBe(8)
        ->and(Event::count())->toBe(18)
        ->and(Registration::count())->toBe(300)
        ->and(OrganizerApplication::count())->toBe(6);
});
