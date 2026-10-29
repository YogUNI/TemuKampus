<?php

use App\Actions\Fortify\CreateNewUser;
use App\Enums\AccountType;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\Faculty;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/*
|--------------------------------------------------------------------------
| Sub-step 4.3b — CreateNewUser Action Test
| Acuan: F-01, FR-AUTH-001/002, BR-01..03
|--------------------------------------------------------------------------
*/

describe('Sub-step 4.3b CreateNewUser action', function () {
    it('creates a new UMB user with resolved study program and cohort year', function () {
        $faculty = Faculty::factory()->create();
        $program = StudyProgram::factory()->create([
            'faculty_id' => $faculty->id,
            'code' => '415',
            'name' => 'Teknik Informatika',
        ]);

        $action = new CreateNewUser;

        $user = $action->create([
            'account_type' => 'umb',
            'name' => 'Budi Pratama',
            'email' => 'BUDI.PRATAMA@MercuBuana.ac.id ',
            'nim' => ' 41524 010001 ',
            'phone' => '081234567890',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'terms' => '1',
            // Field terlarang/spoofed yang harus diabaikan
            'role' => 'superadmin',
            'status' => 'suspended',
        ]);

        expect($user)->toBeInstanceOf(User::class)
            ->and($user->name)->toBe('Budi Pratama')
            ->and($user->email)->toBe('budi.pratama@mercubuana.ac.id')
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
            ->and(Hash::check('Rahasia123', $user->password))->toBeTrue();
    });

    it('creates an external user with institution name and without NIM (FR-AUTH-001)', function () {
        $action = new CreateNewUser;

        $user = $action->create([
            'account_type' => 'external',
            'name' => 'Siti Rahmawati',
            'email' => 'siti.rahmawati@gmail.com',
            'institution_name' => 'Universitas Indonesia',
            'phone' => '+62 813-9876-5432',
            'password' => 'SandiKuat99',
            'password_confirmation' => 'SandiKuat99',
            'terms' => 'on',
        ]);

        expect($user)->toBeInstanceOf(User::class)
            ->and($user->name)->toBe('Siti Rahmawati')
            ->and($user->email)->toBe('siti.rahmawati@gmail.com')
            ->and($user->account_type)->toBe(AccountType::External)
            ->and($user->institution_name)->toBe('Universitas Indonesia')
            ->and($user->nim)->toBeNull()
            ->and($user->study_program_id)->toBeNull()
            ->and($user->cohort_year)->toBeNull()
            ->and($user->phone)->toBe('+6281398765432')
            ->and($user->role)->toBe(Role::User)
            ->and($user->status)->toBe(UserStatus::Active);
    });

    it('creates UMB user with null study_program_id when prefix is unknown (E-01)', function () {
        $action = new CreateNewUser;

        $user = $action->create([
            'account_type' => 'umb',
            'name' => 'Mahasiswa Prodi Baru',
            'email' => 'prodi.baru@mercubuana.ac.id',
            'nim' => '99924010001',
            'password' => 'Aman12345',
            'password_confirmation' => 'Aman12345',
            'terms' => '1',
        ]);

        expect($user->nim)->toBe('99924010001')
            ->and($user->cohort_year)->toBe(2024)
            ->and($user->study_program_id)->toBeNull();
    });

    it('validates conditional rules based on account_type', function () {
        $action = new CreateNewUser;

        // UMB tanpa NIM harus gagal
        expect(fn () => $action->create([
            'account_type' => 'umb',
            'name' => 'Tanpa NIM',
            'email' => 'tanpa.nim@mercubuana.ac.id',
            'password' => 'KuatBanget1',
            'password_confirmation' => 'KuatBanget1',
            'terms' => '1',
        ]))->toThrow(ValidationException::class);

        // External tanpa institution_name harus gagal
        expect(fn () => $action->create([
            'account_type' => 'external',
            'name' => 'Tanpa Institusi',
            'email' => 'tanpa.institusi@gmail.com',
            'password' => 'KuatBanget1',
            'password_confirmation' => 'KuatBanget1',
            'terms' => '1',
        ]))->toThrow(ValidationException::class);
    });

    it('rejects password that equals email address', function () {
        $action = new CreateNewUser;

        expect(fn () => $action->create([
            'account_type' => 'external',
            'name' => 'Password Sama Email',
            'email' => 'user123@gmail.com',
            'institution_name' => 'Komunitas TI',
            'password' => 'user123@gmail.com',
            'password_confirmation' => 'user123@gmail.com',
            'terms' => '1',
        ]))->toThrow(ValidationException::class);
    });

    it('rejects duplicate NIM for UMB accounts', function () {
        $existing = User::factory()->umb()->create();

        $action = new CreateNewUser;

        expect(fn () => $action->create([
            'account_type' => 'umb',
            'name' => 'Pencatut NIM',
            'email' => 'pencatut@mercubuana.ac.id',
            'nim' => $existing->nim,
            'password' => 'KuatBagus123',
            'password_confirmation' => 'KuatBagus123',
            'terms' => '1',
        ]))->toThrow(ValidationException::class);
    });
});
