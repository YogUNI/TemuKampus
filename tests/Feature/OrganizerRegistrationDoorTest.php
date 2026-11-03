<?php

use App\Enums\AccountType;
use App\Enums\ApplicationStatus;
use App\Enums\OrganizationType;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\OrganizerApplication;
use App\Models\StudyProgram;
use App\Models\User;
use App\Support\EmailVerificationCodes;

/*
||--------------------------------------------------------------------------
|| V2.6 — Pintu masuk penyelenggara (register) & landing sesuai peran
||--------------------------------------------------------------------------
*/

describe('V2.6 organizer registration door', function () {
    beforeEach(function () {
        StudyProgram::factory()->create(['code' => '415', 'name' => 'Teknik Informatika']);
    });

    it('shows the role picker and both doors on the register page', function () {
        $this->withoutVite();

        $response = $this->get('/register');

        $response->assertOk()
            ->assertSee('name="peran"', false)
            ->assertSee('value="peserta"', false)
            ->assertSee('value="penyelenggara"', false)
            ->assertSee('Perwakilan ormawa')
            ->assertSee('name="organization_name"', false)
            ->assertSee('name="organization_type"', false)
            ->assertSee('Daftarkan organisasi');
    });

    it('preselects the organizer door from the query string', function () {
        $this->withoutVite();

        $this->get('/register?peran=penyelenggara')
            ->assertOk()
            ->assertSee("peran: 'penyelenggara'", false);
    });

    it('creates an organizer account and a pending application in one submit', function () {
        $this->withoutVite();

        $faculty = Faculty::factory()->create(['name' => 'Fakultas Ilmu Komputer']);

        $response = $this->post('/register', [
            'peran' => 'penyelenggara',
            'name' => 'Raka Pengurus',
            'email' => 'raka.hima@mercubuana.ac.id',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'organization_name' => 'HIMA Teknik Informatika',
            'organization_type' => OrganizationType::Hima->value,
            'faculty_id' => $faculty->id,
            'terms' => '1',
        ]);

        $response->assertSessionHasNoErrors();

        $user = User::query()->where('email', 'raka.hima@mercubuana.ac.id')->firstOrFail();

        expect($user->role->value)->toBe('user')
            ->and($user->account_type)->toBe(AccountType::Organisasi)
            ->and($user->nim)->toBeNull()
            ->and($user->institution_name)->toBe('HIMA Teknik Informatika')
            ->and($user->phone)->toBeNull()
            ->and($user->hasVerifiedEmail())->toBeFalse();

        $application = OrganizerApplication::query()->where('user_id', $user->id)->firstOrFail();

        expect($application->status)->toBe(ApplicationStatus::Pending)
            ->and($application->organization_id)->toBeNull()
            ->and($application->proposed_org_name)->toBe('HIMA Teknik Informatika')
            ->and($application->proposed_org_type)->toBe(OrganizationType::Hima)
            ->and($application->reason)->toContain('Pendaftaran organisasi baru')
            ->and($application->reason)->toContain('Naungan: Fakultas Ilmu Komputer');
    });

    it('links the account to a study programme when the optional NIM is given', function () {
        $this->post('/register', [
            'peran' => 'penyelenggara',
            'name' => 'Raka Pengurus',
            'email' => 'raka.ukm@mercubuana.ac.id',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'organization_name' => 'UKM Teater',
            'organization_type' => OrganizationType::Ukm->value,
            'nim' => '41524010001',
            'terms' => '1',
        ])->assertSessionHasNoErrors();

        $user = User::query()->where('email', 'raka.ukm@mercubuana.ac.id')->firstOrFail();

        expect($user->account_type)->toBe(AccountType::Umb)
            ->and($user->nim)->toBe('41524010001')
            ->and($user->cohort_year)->toBe(2024)
            ->and($user->study_program_id)->not->toBeNull();
    });

    it('rejects an organization name that already exists', function () {
        Organization::factory()->create(['name' => 'UKM Futsal']);

        $this->from('/register?peran=penyelenggara')
            ->post('/register', [
                'peran' => 'penyelenggara',
                'name' => 'Raka Pengurus',
                'email' => 'raka.dup@mercubuana.ac.id',
                'password' => 'Rahasia123',
                'password_confirmation' => 'Rahasia123',
                'organization_name' => 'ukm futsal',
                'organization_type' => OrganizationType::Ukm->value,
                'terms' => '1',
            ])
            ->assertSessionHasErrors('organization_name');

        expect(User::query()->where('email', 'raka.dup@mercubuana.ac.id')->exists())->toBeFalse();
    });

    it('rejects an organization name that is already waiting for review', function () {
        $pendingUser = User::factory()->umb()->create();

        OrganizerApplication::factory()->create([
            'user_id' => $pendingUser->id,
            'proposed_org_name' => 'Komunitas Baru',
            'proposed_org_type' => OrganizationType::Lainnya,
            'status' => ApplicationStatus::Pending,
        ]);

        $this->from('/register?peran=penyelenggara')
            ->post('/register', [
                'peran' => 'penyelenggara',
                'name' => 'Raka Pengurus',
                'email' => 'raka.pending@mercubuana.ac.id',
                'password' => 'Rahasia123',
                'password_confirmation' => 'Rahasia123',
                'organization_name' => 'Komunitas Baru',
                'organization_type' => OrganizationType::Lainnya->value,
                'terms' => '1',
            ])
            ->assertSessionHasErrors('organization_name');
    });

    it('refuses the campus organization type and requires a faculty for himpunan', function () {
        $this->from('/register?peran=penyelenggara')
            ->post('/register', [
                'peran' => 'penyelenggara',
                'name' => 'Raka Pengurus',
                'email' => 'raka.kampus@mercubuana.ac.id',
                'password' => 'Rahasia123',
                'password_confirmation' => 'Rahasia123',
                'organization_name' => 'BEM Universitas',
                'organization_type' => OrganizationType::Kampus->value,
                'terms' => '1',
            ])
            ->assertSessionHasErrors('organization_type');

        $this->from('/register?peran=penyelenggara')
            ->post('/register', [
                'peran' => 'penyelenggara',
                'name' => 'Raka Pengurus',
                'email' => 'raka.hima2@mercubuana.ac.id',
                'password' => 'Rahasia123',
                'password_confirmation' => 'Rahasia123',
                'organization_name' => 'HIMA Sistem Informasi',
                'organization_type' => OrganizationType::Hima->value,
                'terms' => '1',
            ])
            ->assertSessionHasErrors('faculty_id');
    });

    it('keeps the participant door unchanged', function () {
        $this->post('/register', [
            'peran' => 'peserta',
            'account_type' => 'umb',
            'name' => 'Peserta Biasa',
            'email' => 'peserta.biasa@mercubuana.ac.id',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'nim' => '41524010002',
            'terms' => '1',
        ])->assertSessionHasNoErrors();

        $user = User::query()->where('email', 'peserta.biasa@mercubuana.ac.id')->firstOrFail();

        expect($user->account_type)->toBe(AccountType::Umb)
            ->and(OrganizerApplication::query()->where('user_id', $user->id)->exists())->toBeFalse();
    });
});

describe('V2.6 role-aware landing after login', function () {
    it('sends admins to the organizer panel and superadmins to the admin dashboard', function () {
        $admin = User::factory()->admin()->create(['password' => bcrypt('password')]);
        $superadmin = User::factory()->superadmin()->create(['password' => bcrypt('password')]);

        $this->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect('/panitia');

        $this->post('/logout');

        $this->post('/login', ['email' => $superadmin->email, 'password' => 'password'])
            ->assertRedirect('/admin');
    });

    it('sends participants home and pending applicants to the application status page', function () {
        $participant = User::factory()->umb()->create(['password' => bcrypt('password')]);

        $this->post('/login', ['email' => $participant->email, 'password' => 'password'])
            ->assertRedirect('/');

        $this->post('/logout');

        $applicant = User::factory()->umb()->create(['password' => bcrypt('password')]);

        OrganizerApplication::factory()->create([
            'user_id' => $applicant->id,
            'proposed_org_name' => 'UKM Baru',
            'proposed_org_type' => OrganizationType::Ukm,
            'status' => ApplicationStatus::Pending,
        ]);

        $this->post('/login', ['email' => $applicant->email, 'password' => 'password'])
            ->assertRedirect('/ajukan-penyelenggara');
    });

    it('honours the intended url over the role dashboard', function () {
        $admin = User::factory()->admin()->create(['password' => bcrypt('password')]);

        $this->withSession(['url.intended' => url('/tiket')])
            ->post('/login', ['email' => $admin->email, 'password' => 'password'])
            ->assertRedirect(url('/tiket'));
    });
});

describe('V2.6 post-verification routing for applicants', function () {
    it('redirects to the application status page after the code is verified', function () {
        $user = User::factory()->umb()->unverified()->create();

        OrganizerApplication::factory()->create([
            'user_id' => $user->id,
            'proposed_org_name' => 'UKM Verifikasi',
            'proposed_org_type' => OrganizationType::Ukm,
            'status' => ApplicationStatus::Pending,
        ]);

        $code = app(EmailVerificationCodes::class)->issue($user);

        $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.code.verify'), ['code' => $code])
            ->assertRedirect('/ajukan-penyelenggara');

        expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    });
});
