<?php

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Sub-step 4.8 — Test Rate Limiter Bernama (login, register, upload)
| Acuan: docs/02-ARCHITECTURE.md §13, docs/05-FEATURE-SPECS-A.md F-01/F-02
|--------------------------------------------------------------------------
*/

describe('Sub-step 4.8 Named Rate Limiters', function () {
    beforeEach(function () {
        RateLimiter::clear('login');
        RateLimiter::clear('register');
        RateLimiter::clear('upload');
    });

    it('registers login, register, and upload named limiters in RateLimiter', function () {
        expect(RateLimiter::limiter('login'))->not->toBeNull()
            ->and(RateLimiter::limiter('register'))->not->toBeNull()
            ->and(RateLimiter::limiter('upload'))->not->toBeNull();
    });

    it('throttles login attempts to 5 per minute per email and IP (Arch §13, F-02)', function () {
        $email = 'rate.limit.login@mercubuana.ac.id';
        $ip = '198.51.100.1';

        for ($i = 0; $i < 5; $i++) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->post('/login', [
                    'email' => $email,
                    'password' => 'WrongPassword123',
                ]);

            $response->assertSessionHasErrors('email');
            $response->assertStatus(302);
        }

        // Percobaan ke-6 harus ditolak dengan status 429 Too Many Requests
        $response = $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post('/login', [
                'email' => $email,
                'password' => 'WrongPassword123',
            ]);

        $response->assertStatus(429);
    });

    it('isolates login rate limit by email and IP address', function () {
        $ip1 = '198.51.100.10';
        $ip2 = '198.51.100.20';
        $email = 'isolated.target@mercubuana.ac.id';

        // 5 percobaan dari IP 1
        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip1])
                ->post('/login', [
                    'email' => $email,
                    'password' => 'WrongPassword123',
                ]);
        }

        // IP 1 terkena throttle
        $this->withServerVariables(['REMOTE_ADDR' => $ip1])
            ->post('/login', [
                'email' => $email,
                'password' => 'WrongPassword123',
            ])->assertStatus(429);

        // IP 2 untuk email yang sama masih bisa mencoba (tidak terblokir)
        $this->withServerVariables(['REMOTE_ADDR' => $ip2])
            ->post('/login', [
                'email' => $email,
                'password' => 'WrongPassword123',
            ])->assertSessionHasErrors('email')
            ->assertStatus(302);
    });

    it('throttles registration attempts to 5 per hour per IP on POST /register (Arch §13, F-01)', function () {
        $ip = '198.51.100.42';

        for ($i = 0; $i < 5; $i++) {
            $response = $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->post('/register', [
                    'account_type' => 'umb',
                    'name' => 'Peserta Uji',
                    'email' => "invalid-attempt-{$i}@test.com",
                    'nim' => 'invalid-nim',
                ]);

            // Validasi gagal (redirect kembali 302), namun request dihitung oleh rate limiter
            $response->assertStatus(302);
        }

        // Percobaan ke-6 dari IP yang sama harus terkena 429 Too Many Requests
        $response = $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->post('/register', [
                'account_type' => 'umb',
                'name' => 'Peserta Uji',
                'email' => 'attempt-six@test.com',
                'nim' => '41524010099',
            ]);

        $response->assertStatus(429);
    });

    it('isolates registration rate limit by IP address', function () {
        $ip1 = '198.51.100.51';
        $ip2 = '198.51.100.52';

        for ($i = 0; $i < 5; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip1])
                ->post('/register', [
                    'account_type' => 'umb',
                    'name' => 'Peserta Uji',
                    'email' => "user-ip1-{$i}@test.com",
                    'nim' => 'invalid',
                ]);
        }

        // IP 1 diblokir 429
        $this->withServerVariables(['REMOTE_ADDR' => $ip1])
            ->post('/register', [
                'account_type' => 'umb',
                'name' => 'Peserta Uji',
                'email' => 'user-ip1-blocked@test.com',
                'nim' => 'invalid',
            ])->assertStatus(429);

        // IP 2 masih diizinkan mencoba
        $this->withServerVariables(['REMOTE_ADDR' => $ip2])
            ->post('/register', [
                'account_type' => 'umb',
                'name' => 'Peserta Uji',
                'email' => 'user-ip2@test.com',
                'nim' => 'invalid',
            ])->assertStatus(302);
    });

    it('throttles upload attempts to 10 per minute per authenticated user (Arch §13, F-07)', function () {
        Route::middleware(['auth', 'throttle:upload'])->post('/_test/upload', function () {
            return response()->json(['status' => 'uploaded']);
        });

        $user = User::factory()->umb()->create();

        for ($i = 0; $i < 10; $i++) {
            $response = $this->actingAs($user)->postJson('/_test/upload');
            $response->assertOk();
        }

        // Request ke-11 harus diblokir dengan 429
        $response = $this->actingAs($user)->postJson('/_test/upload');
        $response->assertStatus(429);
    });

    it('isolates upload rate limit per authenticated user', function () {
        Route::middleware(['auth', 'throttle:upload'])->post('/_test/upload-isolated', function () {
            return response()->json(['status' => 'uploaded']);
        });

        $userA = User::factory()->umb()->create();
        $userB = User::factory()->umb()->create();

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($userA)->postJson('/_test/upload-isolated')->assertOk();
        }

        // User A terkena batas 10/menit
        $this->actingAs($userA)->postJson('/_test/upload-isolated')->assertStatus(429);

        // User B masih memiliki kuota 10/menit
        $this->actingAs($userB)->postJson('/_test/upload-isolated')->assertOk();
    });

    it('throttles upload attempts to 10 per minute per IP for guest requests', function () {
        Route::middleware('throttle:upload')->post('/_test/guest-upload', function () {
            return response()->json(['status' => 'uploaded']);
        });

        $ip = '198.51.100.99';

        for ($i = 0; $i < 10; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->postJson('/_test/guest-upload')
                ->assertOk();
        }

        // Request ke-11 dari IP yang sama diblokir 429
        $this->withServerVariables(['REMOTE_ADDR' => $ip])
            ->postJson('/_test/guest-upload')
            ->assertStatus(429);
    });
});
