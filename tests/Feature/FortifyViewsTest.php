<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

/*
|--------------------------------------------------------------------------
| Sub-step 4.2 — Hubungkan view Blade ke Fortify
| (forgot-password, reset-password, verify-email)
|--------------------------------------------------------------------------
*/

describe('Sub-step 4.2 Fortify views', function () {
    it('renders the forgot password view with expected elements', function () {
        $this->withoutVite();

        $response = $this->get('/forgot-password');

        $response->assertOk()
            ->assertSee('Atur ulang password')
            ->assertSee('Masukkan email akunmu.')
            ->assertSee('name="email"', false)
            ->assertSee('autocomplete="username"', false)
            ->assertSee('autofocus', false)
            ->assertSee('Kirim tautan atur ulang')
            ->assertSee('Kembali ke halaman masuk')
            ->assertSee('action="http://temukampus.test/forgot-password"', false)
            ->assertSee('Lewati ke konten')
            ->assertSee('Satu akun untuk semua event kampus.');

        expect($response->getContent())->not->toContain('·');
    });

    it('displays status banner and validation errors on forgot password page', function () {
        $this->withoutVite();

        $withStatus = $this->withSession(['status' => 'Tautan atur ulang berhasil dikirim.'])
            ->get('/forgot-password');

        $withStatus->assertOk()
            ->assertSee('role="status"', false)
            ->assertSee('Tautan atur ulang berhasil dikirim.');

        $withErrors = $this->from('/forgot-password')
            ->followingRedirects()
            ->post('/forgot-password', ['email' => 'bukan-email']);

        $withErrors->assertOk()
            ->assertSee('role="alert"', false)
            ->assertSee('email harus berupa alamat email yang valid.');
    });

    it('renders the reset password view with token and email prefill', function () {
        $this->withoutVite();

        $response = $this->get('/reset-password/sample-reset-token-xyz?email=mahasiswa%40mercubuana.ac.id');

        $response->assertOk()
            ->assertSee('Buat password baru')
            ->assertSee('Pilih password baru yang aman')
            ->assertSee('name="token"', false)
            ->assertSee('value="sample-reset-token-xyz"', false)
            ->assertSee('name="email"', false)
            ->assertSee('value="mahasiswa@mercubuana.ac.id"', false)
            ->assertSee('name="password"', false)
            ->assertSee('name="password_confirmation"', false)
            ->assertSee('Simpan password baru')
            ->assertSee('Kembali ke halaman masuk')
            ->assertSee('action="http://temukampus.test/reset-password"', false);

        expect($response->getContent())->not->toContain('·');
    });

    it('shows password requirement checklist on reset password page', function () {
        $this->withoutVite();

        $response = $this->get('/reset-password/sample-token');

        $response->assertOk()
            ->assertSee('Minimal 8 karakter')
            ->assertSee('Ada huruf')
            ->assertSee('Ada angka')
            ->assertSee('password-rules', false);
    });

    it('redirects guests attempting to access verify email notice to login', function () {
        $this->get('/email/verify')
            ->assertRedirect('/login');
    });

    it('renders verify email notice for unverified authenticated users', function () {
        $this->withoutVite();

        $user = User::factory()->umb()->unverified()->create([
            'email' => 'unverified.student@mercubuana.ac.id',
        ]);

        $response = $this->actingAs($user)->get('/email/verify');

        $response->assertOk()
            ->assertSee('Verifikasi emailmu')
            ->assertSee('unverified.student@mercubuana.ac.id')
            ->assertSee('Kami telah mengirimkan tautan verifikasi')
            ->assertSee('Kirim ulang email verifikasi')
            ->assertSee('Keluar atau ganti akun')
            ->assertSee('action="http://temukampus.test/email/verification-notification"', false)
            ->assertSee('action="http://temukampus.test/logout"', false);

        expect($response->getContent())->not->toContain('·');
    });

    it('displays status banner when verification link is resent', function () {
        $this->withoutVite();

        $user = User::factory()->umb()->unverified()->create();

        $response = $this->actingAs($user)
            ->withSession(['status' => 'verification-link-sent'])
            ->get('/email/verify');

        $response->assertOk()
            ->assertSee('role="status"', false)
            ->assertSee('Tautan verifikasi baru sudah dikirim ke alamat email yang kamu daftarkan.');
    });

    it('redirects already verified users from verify email notice to home', function () {
        $user = User::factory()->umb()->create();

        $this->actingAs($user)
            ->get('/email/verify')
            ->assertRedirect('/');
    });

    it('successfully resets password using fortify reset password flow', function () {
        $user = User::factory()->umb()->create([
            'email' => 'reset.me@mercubuana.ac.id',
            'password' => bcrypt('OldPassword123'),
        ]);

        $token = Password::broker()->createToken($user);

        $response = $this->from("/reset-password/{$token}")
            ->post('/reset-password', [
                'token' => $token,
                'email' => 'reset.me@mercubuana.ac.id',
                'password' => 'NewSecret456',
                'password_confirmation' => 'NewSecret456',
            ]);

        $response->assertRedirect('/login');

        expect(Hash::check('NewSecret456', $user->fresh()->password))->toBeTrue();
    });
});
