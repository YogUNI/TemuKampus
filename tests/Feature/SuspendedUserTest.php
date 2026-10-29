<?php

use App\Enums\UserStatus;
use App\Http\Middleware\EnsureActive;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\HttpFoundation\Response;

/*
|--------------------------------------------------------------------------
| Sub-step 4.5 — Akun suspended: login block + middleware active (F-02, F-06)
|--------------------------------------------------------------------------
*/

describe('Sub-step 4.5 Suspended user handling', function () {
    it('allows active users to login with valid credentials', function () {
        $user = User::factory()->umb()->create([
            'email' => 'active.student@mercubuana.ac.id',
            'password' => Hash::make('Secret12345'),
            'status' => UserStatus::Active->value,
        ]);

        $response = $this->post('/login', [
            'email' => 'active.student@mercubuana.ac.id',
            'password' => 'Secret12345',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    });

    it('rejects login with generic error when password is wrong for active user', function () {
        User::factory()->umb()->create([
            'email' => 'active.student@mercubuana.ac.id',
            'password' => Hash::make('Secret12345'),
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'active.student@mercubuana.ac.id',
            'password' => 'WrongPassword',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email' => __('auth.failed')]);
        $this->assertGuest();
    });

    it('rejects login with generic error when account does not exist', function () {
        $response = $this->from('/login')->post('/login', [
            'email' => 'nonexistent@mercubuana.ac.id',
            'password' => 'Secret12345',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors(['email' => __('auth.failed')]);
        $this->assertGuest();
    });

    it('rejects login with generic error when password is wrong for suspended user without leaking status', function () {
        User::factory()->umb()->suspended()->create([
            'email' => 'suspended.user@mercubuana.ac.id',
            'password' => Hash::make('Secret12345'),
            'suspended_reason' => 'Penyalahgunaan tiket.',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'suspended.user@mercubuana.ac.id',
            'password' => 'WrongPassword',
        ]);

        $response->assertRedirect('/login');
        // Harus pesan generik, bukan membocorkan bahwa akun sedang ditangguhkan
        $response->assertSessionHasErrors(['email' => __('auth.failed')]);
        $this->assertGuest();
    });

    it('blocks login for suspended user with correct password and shows suspension reason', function () {
        User::factory()->umb()->suspended()->create([
            'email' => 'suspended.user@mercubuana.ac.id',
            'password' => Hash::make('Secret12345'),
            'suspended_reason' => 'Melanggar ketentuan komunitas kampus.',
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'suspended.user@mercubuana.ac.id',
            'password' => 'Secret12345',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'email' => 'Akunmu ditangguhkan. Alasan: Melanggar ketentuan komunitas kampus. Hubungi admin untuk bantuan.',
        ]);
        $this->assertGuest();
    });

    it('blocks login for suspended user without reason and shows default suspension message', function () {
        $user = User::factory()->umb()->create([
            'email' => 'suspended.noreason@mercubuana.ac.id',
            'password' => Hash::make('Secret12345'),
        ]);

        $user->forceFill([
            'status' => UserStatus::Suspended->value,
            'suspended_at' => now(),
            'suspended_reason' => null,
        ])->save();

        $response = $this->from('/login')->post('/login', [
            'email' => 'suspended.noreason@mercubuana.ac.id',
            'password' => 'Secret12345',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors([
            'email' => 'Akunmu ditangguhkan. Hubungi admin untuk bantuan.',
        ]);
        $this->assertGuest();
    });

    it('increments rate limiter when suspended user attempts login with correct credentials', function () {
        User::factory()->umb()->suspended()->create([
            'email' => 'throttle.check@mercubuana.ac.id',
            'password' => Hash::make('Secret12345'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->from('/login')->post('/login', [
                'email' => 'throttle.check@mercubuana.ac.id',
                'password' => 'Secret12345',
            ])->assertSessionHasErrors('email');
        }

        // Percobaan ke-6 harus ditolak oleh throttle:login (429 Too Many Requests)
        $response = $this->from('/login')->post('/login', [
            'email' => 'throttle.check@mercubuana.ac.id',
            'password' => 'Secret12345',
        ]);

        $response->assertStatus(429);
    });

    it('supports case-insensitive email matching during login', function () {
        $user = User::factory()->umb()->create([
            'email' => 'lowercase.student@mercubuana.ac.id',
            'password' => Hash::make('Secret12345'),
        ]);

        $response = $this->post('/login', [
            'email' => 'LOWERCASE.STUDENT@mercubuana.ac.id',
            'password' => 'Secret12345',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    });

    it('kicks active session when suspended user accesses a route protected by active middleware', function () {
        $this->withoutVite();

        $user = User::factory()->umb()->create();

        // Masuk sebagai user yang awalnya aktif
        $this->actingAs($user);

        // Akses awal berhasil
        $this->get('/tiket')->assertOk();

        // User ditangguhkan oleh admin saat sesi masih berjalan
        $user->forceFill([
            'status' => UserStatus::Suspended->value,
            'suspended_at' => now(),
            'suspended_reason' => 'Perilaku melanggar aturan saat acara.',
        ])->save();

        // Request berikutnya ke rute ber-middleware active menendang sesi
        $response = $this->get('/tiket');

        $response->assertRedirect(route('login'));
        $response->assertSessionHasErrors([
            'email' => 'Akunmu ditangguhkan. Alasan: Perilaku melanggar aturan saat acara. Hubungi admin untuk bantuan.',
        ]);

        // User benar-benar telah logout
        $this->assertGuest();
    });

    it('returns 403 json response when suspended user makes json request to active route', function () {
        $user = User::factory()->umb()->suspended()->create([
            'suspended_reason' => 'Penyalahgunaan API.',
        ]);

        $response = $this->actingAs($user)->getJson('/tiket');

        $response->assertStatus(403)
            ->assertJson([
                'message' => 'Akunmu ditangguhkan. Alasan: Penyalahgunaan API. Hubungi admin untuk bantuan.',
            ]);

        $this->assertGuest();
    });

    it('allows active authenticated users to access routes with active middleware', function () {
        $this->withoutVite();

        $user = User::factory()->umb()->create();

        $this->actingAs($user)
            ->get('/tiket')
            ->assertOk();
    });

    it('allows guest to pass through active middleware when used without auth', function () {
        $middleware = new EnsureActive;
        $request = Request::create('/test-public', 'GET');

        $passed = false;
        $response = $middleware->handle($request, function ($req) use (&$passed) {
            $passed = true;

            return new Response('OK');
        });

        expect($passed)->toBeTrue();
        expect($response->getContent())->toBe('OK');
    });

    it('verifies helper methods isActive and isSuspended on User model', function () {
        $activeUser = User::factory()->umb()->make([
            'status' => UserStatus::Active->value,
        ]);

        expect($activeUser->isActive())->toBeTrue();
        expect($activeUser->isSuspended())->toBeFalse();

        $suspendedUser = User::factory()->umb()->suspended()->make();

        expect($suspendedUser->isActive())->toBeFalse();
        expect($suspendedUser->isSuspended())->toBeTrue();
    });
});

