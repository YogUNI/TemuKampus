<?php

use App\Models\StudyProgram;

/*
|--------------------------------------------------------------------------
| F-01 Registrasi akun & F-02 Login — tampilan (sub-step 3.3c)
|--------------------------------------------------------------------------
*/

it('renders the login page', function () {
    $this->withoutVite();

    $this->get('/login')
        ->assertOk()
        ->assertSee('Masuk')
        ->assertSee('Lanjutkan mendaftar event kampus.')
        ->assertSee('name="email"', false)
        ->assertSee('name="password"', false)
        ->assertSee('name="remember"', false)
        ->assertSee('Lupa password?')
        ->assertSee('Belum punya akun?')
        ->assertSee('Daftar')
        ->assertSee('action="http://temukampus.test/login"', false);
});

it('wires the login fields for password managers and screen readers', function () {
    $this->withoutVite();

    $this->get('/login')
        ->assertOk()
        ->assertSee('autocomplete="username"', false)
        ->assertSee('autocomplete="current-password"', false)
        ->assertSee('autofocus', false)
        // Tombol tampil/sembunyi password.
        ->assertSee('aria-pressed', false)
        ->assertSee('Tampilkan password')
        // Label selalu terlihat, bukan placeholder saja.
        ->assertSee('for="email"', false)
        ->assertSee('for="password"', false);
});

it('renders the register page with every F-01 field', function () {
    $this->withoutVite();

    $this->get('/register')
        ->assertOk()
        ->assertSee('Buat akun')
        ->assertSee('Gratis, dan cukup sekali.')
        ->assertSee('name="account_type"', false)
        ->assertSee('value="umb"', false)
        ->assertSee('value="external"', false)
        ->assertSee('name="name"', false)
        ->assertSee('name="email"', false)
        ->assertSee('name="nim"', false)
        ->assertSee('name="institution_name"', false)
        ->assertSee('name="phone"', false)
        ->assertSee('name="password"', false)
        ->assertSee('name="password_confirmation"', false)
        ->assertSee('name="terms"', false)
        ->assertSee('action="http://temukampus.test/register"', false);
});

it('makes the NIM numeric and capped at eleven digits', function () {
    $this->withoutVite();

    $this->get('/register')
        ->assertOk()
        ->assertSee('inputmode="numeric"', false)
        ->assertSee('maxlength="11"', false)
        ->assertSee('11 digit, tanpa spasi atau tanda hubung.');
});

it('keeps the WhatsApp number optional while registering', function () {
    $this->withoutVite();

    $html = $this->get('/register')->assertOk()->getContent();

    preg_match('/<input[^>]*name="phone"[^>]*>/', $html, $matches);

    expect($matches)->not->toBeEmpty()
        ->and($matches[0])->not->toContain('required')
        ->and($matches[0])->toContain('autocomplete="tel"');
});

it('links the terms and privacy pages and requires the checkbox', function () {
    $this->withoutVite();

    $this->get('/register')
        ->assertOk()
        ->assertSee('http://temukampus.test/syarat', false)
        ->assertSee('http://temukampus.test/privasi', false)
        ->assertSee('Syarat penggunaan')
        ->assertSee('Kebijakan privasi')
        ->assertSee('required', false);
});

it('shows the password requirements checklist', function () {
    $this->withoutVite();

    $this->get('/register')
        ->assertOk()
        ->assertSee('Minimal 8 karakter')
        ->assertSee('Ada huruf')
        ->assertSee('Ada angka')
        ->assertSee('password-rules', false);
});

it('sends the study programme map so the NIM preview can name the programme', function () {
    StudyProgram::factory()->create(['code' => '415', 'name' => 'Teknik Informatika']);
    StudyProgram::factory()->create(['code' => '418', 'name' => 'Sistem Informasi']);

    $this->withoutVite();

    $this->get('/register')
        ->assertOk()
        ->assertSee('Teknik Informatika')
        ->assertSee('Sistem Informasi')
        ->assertSee('Program studi belum dikenali, tidak apa-apa. Admin akan meninjau.');
});

it('links the two auth pages to each other without a fake tab bar', function () {
    $this->withoutVite();

    $this->get('/login')
        ->assertOk()
        ->assertSee(url('/register'), false)
        ->assertDontSee('aria-current="page"', false);

    $this->get('/register')
        ->assertOk()
        ->assertSee(url('/login'), false)
        ->assertDontSee('aria-current="page"', false);
});

it('uses the split auth layout on both pages', function () {
    $this->withoutVite();

    foreach (['/login', '/register'] as $url) {
        $this->get($url)
            ->assertOk()
            ->assertSee('Satu akun untuk semua event kampus.')
            ->assertSee('Isi data sekali. Daftar event berikutnya tinggal klik.')
            ->assertSee('Tiket kamu')
            ->assertSee('Lewati ke konten');
    }
});

it('never separates metadata with a middle dot', function () {
    $this->withoutVite();

    foreach (['/login', '/register'] as $url) {
        expect($this->get($url)->assertOk()->getContent())->not->toContain('·');
    }
});

it('disables the submit button while the form is sending', function () {
    $this->withoutVite();

    foreach (['/login', '/register'] as $url) {
        $html = $this->get($url)->assertOk()->getContent();

        expect($html)->toContain('x-bind:disabled="loading"')
            ->and($html)->toContain('x-on:submit="loading = true"');
    }
});

it('keeps the register submit label short and action oriented', function () {
    $this->withoutVite();

    $this->get('/register')
        ->assertOk()
        ->assertSee('Buat akun')
        ->assertDontSee('Submit')
        ->assertDontSee('Klik di sini');
});

it('wires client-side account type toggle and live NIM preview (sub-step 4.3c)', function () {
    $this->withoutVite();

    $html = $this->get('/register')->assertOk()->getContent();

    expect($html)->toContain('x-model="type"')
        ->and($html)->toContain('value="umb"')
        ->and($html)->toContain('value="external"')
        ->and($html)->toContain('x-bind:required="type === \'umb\' && peran === \'peserta\'"')
        ->and($html)->toContain('x-bind:disabled="peran !== \'peserta\' || type !== \'umb\'"')
        ->and($html)->toContain('x-bind:required="type === \'external\' && peran === \'peserta\'"')
        ->and($html)->toContain('x-bind:disabled="peran !== \'peserta\' || type !== \'external\'"')
        ->and($html)->toContain('aria-live="polite"')
        ->and($html)->toContain('x-show="digits.length >= 5"');
});
