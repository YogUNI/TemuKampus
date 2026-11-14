<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Kontrak autentikasi API v1 untuk aplikasi mobile.
 *
 * Aturan login sama dengan website (email lowercase, Hash::check, akun
 * ditangguhkan ditolak) dengan tambahan: aplikasi boleh masuk memakai NIM.
 */
describe('POST /api/v1/auth/login', function () {

    it('memberi token saat masuk dengan email', function () {
        $user = User::factory()->umb()->create([
            'email' => 'yoga@mercubuana.ac.id',
            'password' => Hash::make('Password123!'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'login' => 'yoga@mercubuana.ac.id',
            'password' => 'Password123!',
            'device_name' => 'Pixel 7',
        ]);

        $response->assertOk()
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.email', 'yoga@mercubuana.ac.id')
            ->assertJsonStructure(['data' => ['token', 'user' => ['id', 'name', 'role', 'email_verified']]]);

        expect($response->json('data.token'))->toBeString()->not->toBeEmpty();
        expect($user->tokens()->count())->toBe(1);
    });

    it('menerima email dengan huruf besar (dinormalisasi seperti web)', function () {
        User::factory()->umb()->create([
            'email' => 'yoga@mercubuana.ac.id',
            'password' => Hash::make('Password123!'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'login' => 'YOGA@MercuBuana.ac.id',
            'password' => 'Password123!',
        ])->assertOk();
    });

    it('bisa masuk memakai NIM 11 digit', function () {
        $user = User::factory()->umb()->create([
            'nim' => '41524010001',
            'password' => Hash::make('Password123!'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'login' => '41524010001',
            'password' => 'Password123!',
        ])->assertOk()
            ->assertJsonPath('data.user.nim', $user->nim);
    });

    it('menolak kata sandi salah tanpa membocorkan akun mana', function () {
        User::factory()->umb()->create([
            'email' => 'yoga@mercubuana.ac.id',
            'password' => Hash::make('Password123!'),
        ]);

        $this->postJson('/api/v1/auth/login', [
            'login' => 'yoga@mercubuana.ac.id',
            'password' => 'salah-total',
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['login']);
    });

    it('menolak akun yang ditangguhkan beserta alasannya', function () {
        User::factory()->umb()->suspended('melanggar kode etik')->create([
            'email' => 'yoga@mercubuana.ac.id',
            'password' => Hash::make('Password123!'),
        ]);

        $response = $this->postJson('/api/v1/auth/login', [
            'login' => 'yoga@mercubuana.ac.id',
            'password' => 'Password123!',
        ]);

        // 403 + kode khusus: aplikasi membedakannya dari salah kata sandi (422)
        // agar bisa menampilkan dialog pemblokiran beserta alasannya.
        $response->assertStatus(403)
            ->assertJsonPath('error_code', 'ACCOUNT_SUSPENDED')
            ->assertJsonPath('data.user.status', 'suspended');

        expect($response->json('message'))->toContain('ditangguhkan');
    });

    it('mewajibkan login dan password', function () {
        $this->postJson('/api/v1/auth/login', [])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['login', 'password']);
    });
});

describe('GET /api/v1/auth/me', function () {

    it('menolak permintaan tanpa token', function () {
        $this->getJson('/api/v1/auth/me')->assertUnauthorized();
    });

    it('mengembalikan profil lengkap pemilik token', function () {
        $user = User::factory()->umb()->create(['nim' => '41524010001']);

        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.nim', '41524010001')
            ->assertJsonPath('data.account_type', 'umb')
            ->assertJsonStructure(['data' => ['study_program', 'managed_organizations', 'status']]);
    });
});

describe('POST /api/v1/auth/logout', function () {

    it('mencabut token yang dipakai sehingga tidak bisa dipakai lagi', function () {
        $user = User::factory()->umb()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/logout')
            ->assertOk();

        expect($user->tokens()->count())->toBe(0);

        // Dalam satu test, guard `auth` Laravel meng-cache user dari request
        // sebelumnya. Di produksi setiap request memakai instance app baru,
        // jadi cukup lupakan guard di sini agar request berikutnya benar-benar
        // memakai token (yang sudah dicabut).
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    });
});
