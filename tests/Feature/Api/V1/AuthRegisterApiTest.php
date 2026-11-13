<?php

use App\Enums\AccountType;
use App\Enums\OrganizationStatus;
use App\Models\Organization;
use App\Models\User;
use App\Notifications\EmailVerificationCode;
use App\Support\EmailVerificationCodes;
use Illuminate\Support\Facades\Notification;

/**
 * Pendaftaran akun & verifikasi email lewat API.
 *
 * Registrasi memakai `CreateNewUser` (action Fortify yang sama dengan form web)
 * sehingga aturan NIM, nomor WhatsApp, dan pemisahan akun UMB/eksternal identik.
 */

beforeEach(function () {
    Notification::fake();
});

function registerPayload(array $overrides = []): array
{
    return array_merge([
        'account_type' => AccountType::External->value,
        'name' => 'Peserta Baru',
        'email' => 'peserta.baru@example.test',
        'phone' => '081234567890',
        'institution_name' => 'Universitas Lain',
        'password' => 'Rahasia123',
        'password_confirmation' => 'Rahasia123',
        'terms_accepted' => true,
    ], $overrides);
}

/**
 * Kode verifikasi hanya dikirim lewat email (tersimpan sebagai hash),
 * jadi tes mengambilnya dari notification yang di-fake.
 */
function issuedCode(User $user): string
{
    $code = null;

    Notification::assertSentTo($user, EmailVerificationCode::class, function ($notification) use (&$code) {
        $code = $notification->code;

        return true;
    });

    expect($code)->not->toBeNull();

    return (string) $code;
}

describe('POST /api/v1/auth/register', function () {

    it('membuat akun UMB beserta token dan mengirim kode verifikasi', function () {
        $response = $this->postJson('/api/v1/auth/register', registerPayload([
            'account_type' => AccountType::Umb->value,
            'nim' => '41524010001',
            'email' => 'mahasiswa.baru@example.test',
            'institution_name' => null,
        ]))->assertCreated();

        $response->assertJsonPath('success', true)
            ->assertJsonPath('data.user.email', 'mahasiswa.baru@example.test')
            ->assertJsonPath('data.user.account_type', 'umb')
            ->assertJsonPath('data.user.nim', '41524010001')
            ->assertJsonPath('data.user.email_verified', false)
            ->assertJsonStructure(['data' => ['token', 'user' => ['id', 'name', 'email', 'study_program']]]);

        $user = User::query()->where('email', 'mahasiswa.baru@example.test')->firstOrFail();

        expect($user->verification_code_hash)->not->toBeNull();
        Notification::assertSentTo($user, EmailVerificationCode::class);

        // Token yang dikembalikan benar-benar bisa dipakai.
        $this->withHeader('Authorization', 'Bearer '.$response->json('data.token'))
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.email', 'mahasiswa.baru@example.test');
    });

    it('membuat akun eksternal dengan institusi', function () {
        $this->postJson('/api/v1/auth/register', registerPayload())
            ->assertCreated()
            ->assertJsonPath('data.user.account_type', 'external')
            ->assertJsonPath('data.user.institution_name', 'Universitas Lain');
    });

    it('menolak email yang sudah terdaftar', function () {
        User::factory()->create(['email' => 'sudah.ada@example.test']);

        $this->postJson('/api/v1/auth/register', registerPayload(['email' => 'sudah.ada@example.test']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    });

    it('menolak NIM yang tidak valid untuk akun UMB', function () {
        $this->postJson('/api/v1/auth/register', registerPayload([
            'account_type' => AccountType::Umb->value,
            'nim' => '123',
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['nim']);
    });

    it('menolak kata sandi lemah dan yang sama dengan email', function () {
        $this->postJson('/api/v1/auth/register', registerPayload(['password' => 'abc', 'password_confirmation' => 'abc']))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);

        $this->postJson('/api/v1/auth/register', registerPayload([
            'email' => 'sama@example.test',
            'password' => 'Sama@example.test',
            'password_confirmation' => 'Sama@example.test',
        ]))
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    });

    it('mewajibkan persetujuan syarat & ketentuan', function () {
        $payload = registerPayload();
        unset($payload['terms_accepted']);

        $this->postJson('/api/v1/auth/register', $payload)
            ->assertStatus(422)
            ->assertJsonValidationErrors(['terms']);
    });
});

describe('POST /api/v1/auth/verify-email-code', function () {

    it('memverifikasi email dengan kode 6 angka yang benar', function () {
        $this->postJson('/api/v1/auth/register', registerPayload())->assertCreated();

        $user = User::query()->where('email', 'peserta.baru@example.test')->firstOrFail();
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/verify-email-code', ['code' => issuedCode($user)])
            ->assertOk()
            ->assertJsonPath('data.user.email_verified', true);

        expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
        expect($user->fresh()->verification_code_hash)->toBeNull();
    });

    it('menolak kode yang salah dan menghitung percobaan', function () {
        $this->postJson('/api/v1/auth/register', registerPayload())->assertCreated();

        $user = User::query()->where('email', 'peserta.baru@example.test')->firstOrFail();
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/verify-email-code', ['code' => '000000'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code']);

        expect((int) $user->fresh()->verification_attempts)->toBe(1);
        expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
    });

    it('menolak kode yang sudah kedaluwarsa', function () {
        $this->postJson('/api/v1/auth/register', registerPayload())->assertCreated();

        $user = User::query()->where('email', 'peserta.baru@example.test')->firstOrFail();
        $user->forceFill(['verification_code_expires_at' => now()->subMinute()])->save();

        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/verify-email-code', ['code' => '123456'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code']);
    });

    it('menolak permintaan tanpa token', function () {
        $this->postJson('/api/v1/auth/verify-email-code', ['code' => '123456'])
            ->assertUnauthorized();
    });
});

describe('POST /api/v1/auth/resend-email-code', function () {

    it('menerbitkan kode baru untuk pengguna yang belum terverifikasi', function () {
        $this->postJson('/api/v1/auth/register', registerPayload())->assertCreated();

        $user = User::query()->where('email', 'peserta.baru@example.test')->firstOrFail();
        $firstHash = $user->verification_code_hash;
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/resend-email-code')
            ->assertOk()
            ->assertJsonPath('success', true);

        expect($user->fresh()->verification_code_hash)->not->toBe($firstHash);
    });

    it('tidak mengirim ulang untuk email yang sudah terverifikasi', function () {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $token = $user->createToken('test')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/resend-email-code')
            ->assertOk()
            ->assertJsonPath('message', 'Email sudah terverifikasi.');

        Notification::assertNothingSent();
    });

    it('jatah kirim ulang tidak terpakai bersama oleh endpoint lain', function () {
        // Regresi: throttle numerik di Laravel memakai satu ember per domain+IP,
        // sehingga `throttle:3,1` pada resend pernah menabrak request lain (429).
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        foreach (range(1, 5) as $ignored) {
            $this->withHeader('Authorization', 'Bearer '.$token)
                ->getJson('/api/v1/auth/me')
                ->assertOk();
        }

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/resend-email-code')
            ->assertOk();
    });

    it('membatasi pengiriman ulang maksimal 3 kali per menit', function () {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        foreach (range(1, 3) as $ignored) {
            $this->withHeader('Authorization', 'Bearer '.$token)
                ->postJson('/api/v1/auth/resend-email-code')
                ->assertOk();
        }

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v1/auth/resend-email-code')
            ->assertStatus(429);
    });
});
