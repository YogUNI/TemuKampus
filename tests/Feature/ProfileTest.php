<?php

use App\Enums\Role;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/*
|--------------------------------------------------------------------------
| Sub-step 4.6 — Halaman profil & kelengkapan profil (F-05, FR-AUTH-006, FR-AUTH-008)
|--------------------------------------------------------------------------
*/

describe('Sub-step 4.6 Profile management and profile completeness', function () {
    it('redirects guests attempting to access profile to login', function () {
        $this->get('/profil')
            ->assertRedirect('/login');
    });

    it('renders profile page with user information and profile completion checklist', function () {
        $this->withoutVite();

        $user = User::factory()->umb()->create([
            'name' => 'Aditya Pratama',
            'phone' => '+6281234567890',
        ]);

        $response = $this->actingAs($user)->get('/profil');

        $response->assertOk()
            ->assertSee('Profil akun')
            ->assertSee('Aditya Pratama')
            ->assertSee($user->email)
            ->assertSee($user->nim)
            ->assertSee('Kelengkapan profil')
            ->assertSee('Profil lengkap')
            ->assertSee('Simpan profil')
            ->assertSee('Ganti password');

        expect($response->getContent())->not->toContain('·');
    });

    it('shows complete profile status when all required fields are filled', function () {
        $this->withoutVite();

        $user = User::factory()->umb()->create([
            'phone' => '+6281234567890',
        ]);

        expect($user->isProfileComplete())->toBeTrue();

        $this->actingAs($user)
            ->get('/profil')
            ->assertOk()
            ->assertSee('Profil lengkap');
    });

    it('shows incomplete profile status when phone is missing', function () {
        $this->withoutVite();

        $user = User::factory()->umb()->create([
            'phone' => null,
        ]);

        expect($user->isProfileComplete())->toBeFalse();

        $this->actingAs($user)
            ->get('/profil')
            ->assertOk()
            ->assertSee('Belum lengkap')
            ->assertSee('Isi nomor WhatsApp');
    });

    it('shows unverified email item in checklist for unverified user with verification link', function () {
        $this->withoutVite();

        $user = User::factory()->umb()->unverified()->create([
            'phone' => '+6281234567890',
        ]);

        expect($user->isProfileComplete())->toBeFalse();

        $this->actingAs($user)
            ->get('/profil')
            ->assertOk()
            ->assertSee('Belum lengkap')
            ->assertSee('Verifikasi email')
            ->assertSee(route('verification.notice'));
    });

    it('updates profile name and phone number with E.164 normalization', function () {
        $user = User::factory()->umb()->create([
            'name' => 'Nama Lama',
            'phone' => null,
        ]);

        $response = $this->actingAs($user)->put('/profil', [
            'name' => 'Nama Baru Yang Valid',
            'phone' => '081298765432',
        ]);

        $response->assertRedirect('/profil');
        $response->assertSessionHas('status', 'Profil disimpan.');

        $fresh = $user->fresh();
        expect($fresh->name)->toBe('Nama Baru Yang Valid');
        expect($fresh->phone)->toBe('+6281298765432');
    });

    it('allows updating institution name for external user', function () {
        $user = User::factory()->external()->create([
            'name' => 'Peserta Eksternal',
            'institution_name' => 'Universitas Indonesia',
        ]);

        $response = $this->actingAs($user)->put('/profil', [
            'name' => 'Peserta Eksternal Baru',
            'phone' => '085711223344',
            'institution_name' => 'Institut Teknologi Bandung',
        ]);

        $response->assertRedirect('/profil');
        $response->assertSessionHas('status', 'Profil disimpan.');

        $fresh = $user->fresh();
        expect($fresh->name)->toBe('Peserta Eksternal Baru');
        expect($fresh->phone)->toBe('+6285711223344');
        expect($fresh->institution_name)->toBe('Institut Teknologi Bandung');
    });

    it('validates name length and allowed characters', function () {
        $user = User::factory()->umb()->create();

        // 1. Nama terlalu pendek (< 2)
        $this->actingAs($user)->from('/profil')->put('/profil', [
            'name' => 'A',
        ])->assertSessionHasErrors('name');

        // 2. Nama memuat karakter tidak diizinkan
        $this->actingAs($user)->from('/profil')->put('/profil', [
            'name' => 'Hacker<script>alert(1)</script>',
        ])->assertSessionHasErrors('name');
    });

    it('validates phone number format', function () {
        $user = User::factory()->umb()->create();

        $this->actingAs($user)->from('/profil')->put('/profil', [
            'name' => 'Valid Name',
            'phone' => 'bukan-nomor-telepon',
        ])->assertSessionHasErrors('phone');
    });

    it('silently ignores attempt to manipulate read-only fields', function () {
        $originalEmail = 'original.student@mercubuana.ac.id';
        $originalNim = '41524010001';

        $user = User::factory()->umb()->create([
            'email' => $originalEmail,
            'role' => Role::User->value,
            'status' => UserStatus::Active->value,
        ]);

        $user->forceFill(['nim' => $originalNim])->save();

        $this->actingAs($user)->put('/profil', [
            'name' => 'Nama Yang Diedit',
            'email' => 'hacked@mercubuana.ac.id',
            'nim' => '99999999999',
            'role' => Role::Superadmin->value,
            'status' => UserStatus::Suspended->value,
            'cohort_year' => 2010,
        ])->assertRedirect('/profil');

        $fresh = $user->fresh();
        expect($fresh->name)->toBe('Nama Yang Diedit');
        expect($fresh->email)->toBe($originalEmail);
        expect($fresh->nim)->toBe($originalNim);
        expect($fresh->role)->toBe(Role::User);
        expect($fresh->status)->toBe(UserStatus::Active);
    });

    it('successfully updates password with valid current and new password', function () {
        $user = User::factory()->umb()->create([
            'password' => Hash::make('OldSecret123'),
        ]);

        $response = $this->actingAs($user)->put('/profil/password', [
            'current_password' => 'OldSecret123',
            'password' => 'NewSecret456',
            'password_confirmation' => 'NewSecret456',
        ]);

        $response->assertRedirect('/profil');
        $response->assertSessionHas('status', 'Password diganti.');

        expect(Hash::check('NewSecret456', $user->fresh()->password))->toBeTrue();
    });

    it('rejects password update when current password is wrong', function () {
        $user = User::factory()->umb()->create([
            'password' => Hash::make('OldSecret123'),
        ]);

        $response = $this->actingAs($user)->from('/profil')->put('/profil/password', [
            'current_password' => 'SalahPassword',
            'password' => 'NewSecret456',
            'password_confirmation' => 'NewSecret456',
        ]);

        $response->assertRedirect('/profil');
        $response->assertSessionHasErrors('current_password');

        expect(Hash::check('OldSecret123', $user->fresh()->password))->toBeTrue();
    });

    it('rejects password update when new password is the same as current password', function () {
        $user = User::factory()->umb()->create([
            'password' => Hash::make('SameSecret123'),
        ]);

        $response = $this->actingAs($user)->from('/profil')->put('/profil/password', [
            'current_password' => 'SameSecret123',
            'password' => 'SameSecret123',
            'password_confirmation' => 'SameSecret123',
        ]);

        $response->assertRedirect('/profil');
        $response->assertSessionHasErrors('password');
    });

    it('rejects password update when new password is the same as email', function () {
        $user = User::factory()->umb()->create([
            'email' => 'my.email123@mercubuana.ac.id',
            'password' => Hash::make('CurrentSecret123'),
        ]);

        $response = $this->actingAs($user)->from('/profil')->put('/profil/password', [
            'current_password' => 'CurrentSecret123',
            'password' => 'my.email123@mercubuana.ac.id',
            'password_confirmation' => 'my.email123@mercubuana.ac.id',
        ]);

        $response->assertRedirect('/profil');
        $response->assertSessionHasErrors('password');
    });

    it('rejects password update when confirmation does not match or password is weak', function () {
        $user = User::factory()->umb()->create([
            'password' => Hash::make('CurrentSecret123'),
        ]);

        // 1. Konfirmasi beda
        $this->actingAs($user)->from('/profil')->put('/profil/password', [
            'current_password' => 'CurrentSecret123',
            'password' => 'NewSecret456',
            'password_confirmation' => 'DifferentSecret789',
        ])->assertSessionHasErrors('password');

        // 2. Terlalu pendek (< 8)
        $this->actingAs($user)->from('/profil')->put('/profil/password', [
            'current_password' => 'CurrentSecret123',
            'password' => 'Abc1',
            'password_confirmation' => 'Abc1',
        ])->assertSessionHasErrors('password');

        // 3. Hanya angka tanpa huruf
        $this->actingAs($user)->from('/profil')->put('/profil/password', [
            'current_password' => 'CurrentSecret123',
            'password' => '1234567890',
            'password_confirmation' => '1234567890',
        ])->assertSessionHasErrors('password');
    });

    it('verifies helper method isProfileComplete on User model for both UMB and external accounts', function () {
        // 1. UMB Lengkap: nama, email terverifikasi, phone, nim
        $umbComplete = User::factory()->umb()->create([
            'name' => 'Mahasiswa UMB',
            'phone' => '+6281234567890',
        ]);
        expect($umbComplete->isProfileComplete())->toBeTrue();

        // 2. UMB Tanpa Phone
        $umbNoPhone = User::factory()->umb()->create(['phone' => null]);
        expect($umbNoPhone->isProfileComplete())->toBeFalse();

        // 3. UMB Unverified
        $umbUnverified = User::factory()->umb()->unverified()->create(['phone' => '+6281234567890']);
        expect($umbUnverified->isProfileComplete())->toBeFalse();

        // 4. Eksternal Lengkap: nama, email terverifikasi, phone, institution_name
        $extComplete = User::factory()->external()->create([
            'name' => 'Peserta Luar',
            'phone' => '+6281234567890',
            'institution_name' => 'Universitas Indonesia',
        ]);
        expect($extComplete->isProfileComplete())->toBeTrue();

        // 5. Eksternal Tanpa Institusi
        $extNoInst = User::factory()->external()->create([
            'name' => 'Peserta Luar',
            'phone' => '+6281234567890',
            'institution_name' => null,
        ]);
        expect($extNoInst->isProfileComplete())->toBeFalse();
    });
});
