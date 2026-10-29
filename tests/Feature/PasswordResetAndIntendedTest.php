<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;

/*
|--------------------------------------------------------------------------
| Sub-step 4.9 — Redirect Intended & Reset Password
| Acuan: docs/01-PRD.md FR-AUTH-005, FR-AUTH-009,
| docs/05-FEATURE-SPECS-A.md §F-01, §F-02, §F-04,
| docs/07-MESSAGES-AND-EMAILS.md §4 (M2)
|--------------------------------------------------------------------------
*/

describe('Sub-step 4.9 Redirect intended and password reset', function () {
    describe('Redirect intended flow (FR-AUTH-009, F-01, F-02, E-10)', function () {
        it('redirects guest to intended URL after logging in', function () {
            $user = User::factory()->umb()->create([
                'password' => Hash::make('Secret12345'),
            ]);

            // Tamu mencoba akses /tiket, ditendang ke /login dengan intended URL tersimpan
            $this->get('/tiket')
                ->assertRedirect('/login');

            expect(session()->get('url.intended'))->toBe(url('/tiket'));

            // Login berhasil -> dialihkan ke /tiket (intended), bukan ke /
            $response = $this->post('/login', [
                'email' => $user->email,
                'password' => 'Secret12345',
            ]);

            $response->assertRedirect('/tiket');
            $this->assertAuthenticatedAs($user);
        });

        it('redirects user to home when logging in without intended URL', function () {
            $user = User::factory()->umb()->create([
                'password' => Hash::make('Secret12345'),
            ]);

            $response = $this->post('/login', [
                'email' => $user->email,
                'password' => 'Secret12345',
            ]);

            $response->assertRedirect('/');
            $this->assertAuthenticatedAs($user);
        });

        it('redirects user to intended URL after successful registration if intended URL was set (FR-AUTH-009, F-01)', function () {
            $intendedUrl = url('/acara');
            $this->withSession(['url.intended' => $intendedUrl]);

            $response = $this->post('/register', [
                'account_type' => 'umb',
                'name' => 'Peserta Intended',
                'email' => 'intended.student@mercubuana.ac.id',
                'nim' => '41524010077',
                'phone' => '081234567890',
                'password' => 'SandiKuat2026',
                'password_confirmation' => 'SandiKuat2026',
                'terms' => '1',
            ]);

            // Dialihkan langsung ke intended URL
            $response->assertRedirect($intendedUrl);
            $this->assertAuthenticated();
        });

        it('redirects user to email verification notice after registration when no intended URL was set', function () {
            $response = $this->post('/register', [
                'account_type' => 'external',
                'name' => 'Peserta Biasa',
                'email' => 'regular.student@gmail.com',
                'institution_name' => 'Universitas Indonesia',
                'password' => 'SandiKuat2026',
                'password_confirmation' => 'SandiKuat2026',
                'terms' => '1',
            ]);

            $response->assertRedirect('/email/verify');
            $this->assertAuthenticated();
        });

        it('redirects to intended URL after email verification is completed (F-03, E-10)', function () {
            $user = User::factory()->umb()->unverified()->create();

            $intendedUrl = url('/tiket');

            // Set intended URL saat mengakses halaman verifikasi
            $this->actingAs($user)->withSession(['url.intended' => $intendedUrl]);

            $verifyUrl = URL::temporarySignedRoute(
                'verification.verify',
                now()->addMinutes(60),
                ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())]
            );

            $verifyResponse = $this->actingAs($user)->get($verifyUrl);

            // Setelah email terverifikasi, diarahkan ke intended URL
            $verifyResponse->assertRedirect($intendedUrl);
            expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
        });
    });

    describe('Forgot password anti-enumeration (F-04, ARCH §13)', function () {
        it('sends reset link and returns generic success message when email exists', function () {
            Notification::fake();

            $user = User::factory()->umb()->create([
                'email' => 'registered.user@mercubuana.ac.id',
            ]);

            $response = $this->post('/forgot-password', [
                'email' => 'registered.user@mercubuana.ac.id',
            ]);

            $response->assertRedirect();
            $response->assertSessionHas('status', 'Jika email terdaftar, tautan atur ulang sudah dikirim.');

            Notification::assertSentTo($user, ResetPassword::class);
        });

        it('returns identical success message without errors when email does not exist (anti-enumeration)', function () {
            Notification::fake();

            $response = $this->post('/forgot-password', [
                'email' => 'unknown.ghost@mercubuana.ac.id',
            ]);

            $response->assertRedirect();
            $response->assertSessionHas('status', 'Jika email terdaftar, tautan atur ulang sudah dikirim.');
            $response->assertSessionDoesntHaveErrors();

            Notification::assertNothingSent();
        });

        it('returns identical JSON success message for unregistered email requests', function () {
            Notification::fake();

            $response = $this->postJson('/forgot-password', [
                'email' => 'unregistered.json@mercubuana.ac.id',
            ]);

            $response->assertOk();
            $response->assertJson([
                'message' => 'Jika email terdaftar, tautan atur ulang sudah dikirim.',
            ]);

            Notification::assertNothingSent();
        });

        it('customizes reset password email to match catalog M2 specification', function () {
            $user = User::factory()->umb()->create([
                'name' => 'Raden Mas Bagus',
            ]);

            $notification = new ResetPassword('sample-token-12345');
            $mail = $notification->toMail($user);

            expect($mail->subject)->toBe('Atur ulang password TemuKampus');
            expect($mail->greeting)->toBe('Halo Raden Mas Bagus,');
            expect($mail->introLines)->toContain('Kami menerima permintaan atur ulang password. Tautan berlaku 60 menit. Abaikan email ini kalau bukan kamu.');
            expect($mail->actionText)->toBe('Atur ulang password');
            expect($mail->actionUrl)->toContain('/reset-password/sample-token-12345');
            expect($mail->outroLines)->toContain('Abaikan email ini jika kamu tidak merasa meminta atur ulang password.');
        });
    });

    describe('Password reset execution and session invalidation (F-04)', function () {
        it('resets password with valid token and redirects to login with flash message', function () {
            $user = User::factory()->umb()->create([
                'password' => Hash::make('OldPassword123'),
            ]);

            // Buat token reset password yang sah
            $token = Password::broker()->createToken($user);

            $response = $this->post('/reset-password', [
                'token' => $token,
                'email' => $user->email,
                'password' => 'NewPassword2026',
                'password_confirmation' => 'NewPassword2026',
            ]);

            $response->assertRedirect('/login');
            $response->assertSessionHas('status', 'Password diganti. Silakan masuk.');

            // Password lama tidak berlaku lagi
            expect(Hash::check('OldPassword123', $user->fresh()->password))->toBeFalse();
            // Password baru berlaku
            expect(Hash::check('NewPassword2026', $user->fresh()->password))->toBeTrue();

            // Bisa login dengan password baru
            $this->post('/login', [
                'email' => $user->email,
                'password' => 'NewPassword2026',
            ])->assertRedirect('/');

            $this->assertAuthenticatedAs($user);
        });

        it('invalidates existing database sessions upon password reset (F-04)', function () {
            if (! Schema::hasTable('sessions')) {
                $this->markTestSkipped('Tabel sessions tidak ada di environment pengujian ini.');
            }

            $user = User::factory()->umb()->create([
                'password' => Hash::make('OldPassword123'),
            ]);

            // Simulasi sesi aktif user di tabel sessions
            DB::table('sessions')->insert([
                'id' => 'session-device-a',
                'user_id' => $user->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'Mozilla/5.0 Device A',
                'payload' => serialize(['dummy' => 'payload']),
                'last_activity' => now()->timestamp,
            ]);

            expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(1);

            $token = Password::broker()->createToken($user);

            $this->post('/reset-password', [
                'token' => $token,
                'email' => $user->email,
                'password' => 'NewPassword2026',
                'password_confirmation' => 'NewPassword2026',
            ]);

            // Semua sesi user di tabel sessions harus sudah dihapus
            expect(DB::table('sessions')->where('user_id', $user->id)->count())->toBe(0);
        });

        it('rejects password reset with invalid or expired token', function () {
            $user = User::factory()->umb()->create([
                'password' => Hash::make('OldPassword123'),
            ]);

            $response = $this->from('/reset-password/invalid-token')->post('/reset-password', [
                'token' => 'invalid-token-value',
                'email' => $user->email,
                'password' => 'NewPassword2026',
                'password_confirmation' => 'NewPassword2026',
            ]);

            $response->assertRedirect('/reset-password/invalid-token');
            $response->assertSessionHasErrors('email');

            // Password tidak berubah
            expect(Hash::check('OldPassword123', $user->fresh()->password))->toBeTrue();
        });

        it('rejects password reset token reuse', function () {
            $user = User::factory()->umb()->create([
                'password' => Hash::make('OriginalPass123'),
            ]);

            $token = Password::broker()->createToken($user);

            // Penggunaan pertama berhasil
            $this->post('/reset-password', [
                'token' => $token,
                'email' => $user->email,
                'password' => 'NewPassword2026',
                'password_confirmation' => 'NewPassword2026',
            ])->assertRedirect('/login');

            // Penggunaan token yang sama kedua kali harus ditolak
            $response = $this->from('/reset-password/'.$token)->post('/reset-password', [
                'token' => $token,
                'email' => $user->email,
                'password' => 'AnotherNewPass2026',
                'password_confirmation' => 'AnotherNewPass2026',
            ]);

            $response->assertRedirect('/reset-password/'.$token);
            $response->assertSessionHasErrors('email');

            // Password tidak berganti ke sandi kedua
            expect(Hash::check('AnotherNewPass2026', $user->fresh()->password))->toBeFalse();
            expect(Hash::check('NewPassword2026', $user->fresh()->password))->toBeTrue();
        });
    });
});
