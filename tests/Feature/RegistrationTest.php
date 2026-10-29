<?php

use App\Actions\Fortify\CreateNewUser;
use App\Enums\AccountType;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/*
|--------------------------------------------------------------------------
| Sub-step 4.3d — Test Registrasi Lengkap + Kasus Tepi E-01..E-06
| Acuan: docs/05-FEATURE-SPECS-A.md §F-01, docs/06-DB-RULES-AND-EDGE-CASES.md §E
|--------------------------------------------------------------------------
*/

describe('Sub-step 4.3d Full registration flow and edge cases', function () {
    it('registers a UMB student, resolves program and cohort, logs in, and redirects to email verify (FR-AUTH-001/002)', function () {
        Event::fake([Registered::class]);

        $faculty = Faculty::factory()->create();
        $program = StudyProgram::factory()->create([
            'faculty_id' => $faculty->id,
            'code' => '415',
            'name' => 'Teknik Informatika',
        ]);

        $response = $this->post('/register', [
            'account_type' => 'umb',
            'name' => 'Aditya Pratama',
            'email' => 'aditya.pratama@mercubuana.ac.id',
            'nim' => '41524010001',
            'phone' => '081234567890',
            'password' => 'SandiKuat2026',
            'password_confirmation' => 'SandiKuat2026',
            'terms' => '1',
            // Payload jahat yang harus diabaikan
            'role' => 'superadmin',
            'status' => 'suspended',
        ]);

        $response->assertRedirect('/email/verify');
        $this->assertAuthenticated();

        Event::assertDispatched(Registered::class);

        $user = User::query()->where('email', 'aditya.pratama@mercubuana.ac.id')->first();
        expect($user)->not->toBeNull()
            ->and($user->name)->toBe('Aditya Pratama')
            ->and($user->account_type)->toBe(AccountType::Umb)
            ->and($user->role)->toBe(Role::User)
            ->and($user->status)->toBe(UserStatus::Active)
            ->and($user->nim)->toBe('41524010001')
            ->and($user->cohort_year)->toBe(2024)
            ->and($user->study_program_id)->toBe($program->id)
            ->and($user->phone)->toBe('+6281234567890')
            ->and($user->institution_name)->toBeNull()
            ->and($user->terms_accepted_at)->not->toBeNull()
            ->and($user->email_verified_at)->toBeNull()
            ->and(Hash::check('SandiKuat2026', $user->password))->toBeTrue();
    });

    it('registers an external user with institution name and without NIM', function () {
        $response = $this->post('/register', [
            'account_type' => 'external',
            'name' => 'Dewi Lestari',
            'email' => 'dewi.lestari@gmail.com',
            'institution_name' => 'Politeknik Negeri Jakarta',
            'phone' => '+62 856-7890-1234',
            'password' => 'AmanLestari1',
            'password_confirmation' => 'AmanLestari1',
            'terms' => '1',
        ]);

        $response->assertRedirect('/email/verify');
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'dewi.lestari@gmail.com')->first();
        expect($user)->not->toBeNull()
            ->and($user->account_type)->toBe(AccountType::External)
            ->and($user->institution_name)->toBe('Politeknik Negeri Jakarta')
            ->and($user->nim)->toBeNull()
            ->and($user->cohort_year)->toBeNull()
            ->and($user->study_program_id)->toBeNull()
            ->and($user->phone)->toBe('+6285678901234');
    });

    it('handles unknown study program prefixes with null study_program_id (E-01)', function () {
        // Kode 999 tidak terdaftar di study_programs
        $response = $this->post('/register', [
            'account_type' => 'umb',
            'name' => 'Mahasiswa Baru',
            'email' => 'mhs.baru@mercubuana.ac.id',
            'nim' => '99924010001',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'terms' => '1',
        ]);

        $response->assertRedirect('/email/verify');

        $user = User::query()->where('email', 'mhs.baru@mercubuana.ac.id')->first();
        expect($user)->not->toBeNull()
            ->and($user->nim)->toBe('99924010001')
            ->and($user->cohort_year)->toBe(2024)
            ->and($user->study_program_id)->toBeNull();
    });

    it('cleans spaces and hyphens from NIM before storing (E-02)', function () {
        $response = $this->post('/register', [
            'account_type' => 'umb',
            'name' => 'Budi Santoso',
            'email' => 'budi.santoso@mercubuana.ac.id',
            'nim' => ' 415-24 010002 ',
            'password' => 'KuatBagus12',
            'password_confirmation' => 'KuatBagus12',
            'terms' => '1',
        ]);

        $response->assertRedirect('/email/verify');

        $user = User::query()->where('email', 'budi.santoso@mercubuana.ac.id')->first();
        expect($user?->nim)->toBe('41524010002');
    });

    it('rejects NIMs with future cohort years (E-03, BR-03)', function () {
        $response = $this->from('/register')->post('/register', [
            'account_type' => 'umb',
            'name' => 'Mahasiswa Masa Depan',
            'email' => 'future@mercubuana.ac.id',
            'nim' => '41599010001',
            'password' => 'MasaDepan123',
            'password_confirmation' => 'MasaDepan123',
            'terms' => '1',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('nim');
        expect(User::query()->where('email', 'future@mercubuana.ac.id')->exists())->toBeFalse();
    });

    it('detects duplicate email regardless of capitalization (E-04)', function () {
        User::factory()->create([
            'email' => 'terdaftar@mercubuana.ac.id',
        ]);

        $response = $this->from('/register')->post('/register', [
            'account_type' => 'umb',
            'name' => 'Nama Lain',
            'email' => 'TERDAFTAR@MERCUBUANA.AC.ID',
            'nim' => '41524010003',
            'password' => 'RahasiaKu1',
            'password_confirmation' => 'RahasiaKu1',
            'terms' => '1',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['email' => 'Email sudah terdaftar. Masuk atau atur ulang password.']);
    });

    it('rejects duplicate NIM with friendly neutral message (E-05, BR-30)', function () {
        $existing = User::factory()->umb()->create();

        $response = $this->from('/register')->post('/register', [
            'account_type' => 'umb',
            'name' => 'Pendaftar Kedua',
            'email' => 'kedua@mercubuana.ac.id',
            'nim' => $existing->nim,
            'password' => 'RahasiaKu1',
            'password_confirmation' => 'RahasiaKu1',
            'terms' => '1',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors([
            'nim' => 'NIM ini sudah dipakai akun lain. Bukan kamu yang mendaftar? Hubungi admin lewat halaman Bantuan.',
        ]);
    });

    it('handles race-condition unique collision gracefully without 500 error (E-06)', function () {
        $action = new CreateNewUser;

        // Buat user pertama
        $action->create([
            'account_type' => 'umb',
            'name' => 'User Pertama',
            'email' => 'race@mercubuana.ac.id',
            'nim' => '41524010010',
            'password' => 'KuatSekali1',
            'password_confirmation' => 'KuatSekali1',
            'terms' => '1',
        ]);

        // Coba buat user kedua dengan NIM sama langsung via create
        expect(fn () => $action->create([
            'account_type' => 'umb',
            'name' => 'User Kedua Tab Lain',
            'email' => 'tab2@mercubuana.ac.id',
            'nim' => '41524010010',
            'password' => 'KuatSekali1',
            'password_confirmation' => 'KuatSekali1',
            'terms' => '1',
        ]))->toThrow(ValidationException::class);
    });

    it('rejects password matching the user email address (F-01)', function () {
        $response = $this->from('/register')->post('/register', [
            'account_type' => 'external',
            'name' => 'User Tes',
            'email' => 'testpassword@gmail.com',
            'institution_name' => 'Komunitas Web',
            'password' => 'testpassword@gmail.com',
            'password_confirmation' => 'testpassword@gmail.com',
            'terms' => '1',
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors('password');
    });

    it('requires terms and conditions acceptance checkbox', function () {
        $response = $this->from('/register')->post('/register', [
            'account_type' => 'external',
            'name' => 'Tanpa Terms',
            'email' => 'tanpa.terms@gmail.com',
            'institution_name' => 'Komunitas Web',
            'password' => 'AmanSekali1',
            'password_confirmation' => 'AmanSekali1',
            // terms tidak dicentang
        ]);

        $response->assertRedirect('/register');
        $response->assertSessionHasErrors(['terms' => 'Setujui syarat dan kebijakan privasi untuk lanjut.']);
    });

    it('redirects to intended URL after successful registration if intended URL was set (FR-AUTH-009)', function () {
        $this->withSession(['url.intended' => 'http://temukampus.test/acara']);

        $response = $this->post('/register', [
            'account_type' => 'external',
            'name' => 'User Intended',
            'email' => 'intended@gmail.com',
            'institution_name' => 'Institusi Luar',
            'password' => 'KuatAman123',
            'password_confirmation' => 'KuatAman123',
            'terms' => '1',
        ]);

        $response->assertRedirect('http://temukampus.test/acara');
    });
});
