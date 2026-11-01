<?php

use App\Models\User;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;

/*
|--------------------------------------------------------------------------
| Sub-step 4.1 — Pasang Fortify, 2FA dimatikan, MustVerifyEmail aktif
|--------------------------------------------------------------------------
*/

it('ensures User model implements MustVerifyEmail contract', function () {
    $user = new User;
    expect($user)->toBeInstanceOf(MustVerifyEmail::class);
});

it('configures Fortify features according to architecture specifications', function () {
    // 2FA harus dimatikan (tidak ada di ERD)
    expect(Features::enabled(Features::twoFactorAuthentication()))->toBeFalse();

    // Fitur wajib harus aktif
    expect(Features::enabled(Features::registration()))->toBeTrue()
        ->and(Features::enabled(Features::resetPasswords()))->toBeTrue()
        ->and(Features::enabled(Features::emailVerification()))->toBeTrue()
        ->and(Features::enabled(Features::updatePasswords()))->toBeTrue()
        ->and(Features::enabled(Features::updateProfileInformation()))->toBeTrue();
});

it('ensures no two-factor or passkey migrations exist in database/migrations', function () {
    $twoFactorMigrations = glob(database_path('migrations/*two_factor*.php')) ?: [];
    $passkeyMigrations = glob(database_path('migrations/*passkeys*.php')) ?: [];

    expect($twoFactorMigrations)->toBeEmpty()
        ->and($passkeyMigrations)->toBeEmpty();
});

it('registers Fortify authentication routes', function () {
    expect(Route::has('login'))->toBeTrue()
        ->and(Route::has('register'))->toBeTrue()
        ->and(Route::has('password.request'))->toBeTrue()
        ->and(Route::has('password.reset'))->toBeTrue()
        ->and(Route::has('verification.notice'))->toBeTrue();
});

it('renders the custom login view via Fortify loginView route', function () {
    $this->withoutVite();

    $this->get('/login')
        ->assertOk()
        ->assertSee('Lanjutkan mendaftar event kampus.')
        ->assertSee('name="email"', false)
        ->assertSee('name="password"', false);
});

it('renders the custom register view via Fortify registerView route', function () {
    $this->withoutVite();

    $this->get('/register')
        ->assertOk()
        ->assertSee('Gratis, dan cukup sekali.')
        ->assertSee('name="account_type"', false)
        ->assertSee('name="nim"', false);
});
