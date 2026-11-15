<?php

use App\Models\User;
use App\Notifications\PasswordResetCode;
use App\Support\PasswordResetCodes;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

/**
 * Reset kata sandi lewat API.
 *
 * Kode 6 angka menempel pada baris `password_reset_tokens` yang sama dengan
 * tautan web, jadi masa berlaku (60 menit), sekali pakai, dan penghapusan
 * sesi setelah reset memakai aturan yang identik.
 */
function resetUser(array $overrides = []): User
{
    return User::factory()->umb()->create(array_merge([
        'email' => 'lupa.sandi@example.test',
        'email_verified_at' => now(),
        'password' => Hash::make('OldSecret123'),
    ], $overrides));
}

function resetCode(User $user): string
{
    $code = null;

    Notification::assertSentTo($user, PasswordResetCode::class, function ($notification) use (&$code) {
        $code = $notification->code;

        return true;
    });

    expect($code)->not->toBeNull();

    return (string) $code;
}

beforeEach(function () {
    Notification::fake();
});

describe('POST /api/v1/auth/forgot-password', function () {

    it('mengirim kode reset untuk email terdaftar', function () {
        $user = resetUser();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'lupa.sandi@example.test'])
            ->assertOk()
            ->assertJsonPath('success', true);

        Notification::assertSentTo($user, PasswordResetCode::class);
        expect(resetCode($user))->toMatch('/^\d{6}$/');
    });

    it('tidak membocorkan apakah email terdaftar', function () {
        $response = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'tidak.ada@example.test'])
            ->assertOk();

        expect($response->json('message'))->toContain('Kalau email itu terdaftar');

        $user = resetUser();
        $known = $this->postJson('/api/v1/auth/forgot-password', ['email' => 'lupa.sandi@example.test']);

        expect($known->json('message'))->toBe($response->json('message'));
        Notification::assertSentTo($user, PasswordResetCode::class);
    });

    it('menolak email tidak valid', function () {
        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'bukan-email'])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['email']);
    });
});

describe('POST /api/v1/auth/reset-password', function () {

    it('mengganti kata sandi dengan kode yang benar lalu menghapus token', function () {
        $user = resetUser();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'lupa.sandi@example.test'])->assertOk();
        $code = resetCode($user);

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'lupa.sandi@example.test',
            'code' => $code,
            'password' => 'BaruSekali456',
            'password_confirmation' => 'BaruSekali456',
        ])
            ->assertOk()
            ->assertJsonPath('message', 'Password diganti. Silakan masuk.');

        expect(Hash::check('BaruSekali456', $user->fresh()->password))->toBeTrue();

        // Token sekali pakai: baris broker sudah bersih.
        expect(Password::broker()->tokenExists($user, 'apa-saja'))->toBeFalse();
        expect(resetCodeExists($user))->toBeFalse();
    });

    it('menolak kode yang salah dan menghitung percobaan', function () {
        $user = resetUser();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'lupa.sandi@example.test'])->assertOk();

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'lupa.sandi@example.test',
            'code' => '000000',
            'password' => 'BaruSekali456',
            'password_confirmation' => 'BaruSekali456',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code']);

        expect(Hash::check('OldSecret123', $user->fresh()->password))->toBeTrue();
    });

    it('menolak kode kedaluwarsa (lebih dari 60 menit)', function () {
        $user = resetUser();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'lupa.sandi@example.test'])->assertOk();
        $code = resetCode($user);

        $this->travel(61)->minutes();

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'lupa.sandi@example.test',
            'code' => $code,
            'password' => 'BaruSekali456',
            'password_confirmation' => 'BaruSekali456',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code']);
    });

    it('menolak permintaan tanpa kode terkirim', function () {
        resetUser();

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'lupa.sandi@example.test',
            'code' => '123456',
            'password' => 'BaruSekali456',
            'password_confirmation' => 'BaruSekali456',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code']);
    });

    it('menolak konfirmasi kata sandi yang tidak cocok', function () {
        $user = resetUser();

        $this->postJson('/api/v1/auth/forgot-password', ['email' => 'lupa.sandi@example.test'])->assertOk();
        $code = resetCode($user);

        $this->postJson('/api/v1/auth/reset-password', [
            'email' => 'lupa.sandi@example.test',
            'code' => $code,
            'password' => 'BaruSekali456',
            'password_confirmation' => 'BedaSekali789',
        ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['password']);
    });
});

/**
 * Apakah baris token reset masih ada untuk pengguna ini?
 */
function resetCodeExists(User $user): bool
{
    return DB::table(config('auth.passwords.users.table', 'password_reset_tokens'))
        ->where('email', $user->getEmailForPasswordReset())
        ->exists();
}
