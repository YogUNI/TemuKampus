<?php

use App\Models\Event;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Event as EventFacade;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

/*
|--------------------------------------------------------------------------
| Sub-step 4.4 — Verifikasi email, banner peringatan, dan middleware verified
|--------------------------------------------------------------------------
*/

describe('Sub-step 4.4 Email verification flow and route protection', function () {
    it('redirects unauthenticated guests to login when accessing email verification notice', function () {
        $this->get('/email/verify')
            ->assertRedirect('/login');
    });

    it('renders email verification notice for authenticated unverified users', function () {
        $this->withoutVite();

        $user = User::factory()->umb()->unverified()->create();

        $response = $this->actingAs($user)->get('/email/verify');

        $response->assertOk()
            ->assertSee('Verifikasi emailmu')
            ->assertSee($user->email)
            ->assertSee('Kirim ulang email verifikasi');
    });

    it('redirects already verified users from verify email notice to home', function () {
        $user = User::factory()->umb()->create();

        $this->actingAs($user)
            ->get('/email/verify')
            ->assertRedirect('/');
    });

    it('can resend verification email and enforces rate limiting of 6 per minute', function () {
        Notification::fake();

        $user = User::factory()->umb()->unverified()->create();

        // 1st request succeeds and dispatches notification
        $response = $this->actingAs($user)
            ->from('/email/verify')
            ->post('/email/verification-notification');

        $response->assertRedirect('/email/verify');
        $response->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentTo($user, VerifyEmail::class);

        // Requests 2 through 6 succeed
        for ($i = 2; $i <= 6; $i++) {
            $this->actingAs($user)
                ->post('/email/verification-notification')
                ->assertRedirect();
        }

        // 7th request within the same minute hits throttle:6,1
        $this->actingAs($user)
            ->post('/email/verification-notification')
            ->assertStatus(429);
    });

    it('customizes verification email message to match M1 catalog specification', function () {
        $user = User::factory()->umb()->unverified()->create([
            'name' => 'Budi Setiawan',
        ]);

        $notification = new VerifyEmail;
        $mail = $notification->toMail($user);

        expect($mail->subject)->toBe('Verifikasi emailmu di TemuKampus');
        expect($mail->greeting)->toBe('Halo Budi Setiawan,');
        expect($mail->introLines)->toContain('Satu langkah lagi. Verifikasi emailmu supaya bisa mendaftar event. Tautan berlaku 60 menit.');
        expect($mail->actionText)->toBe('Verifikasi email');
        expect($mail->outroLines)->toContain('Abaikan email ini jika kamu tidak merasa mendaftar akun di TemuKampus.');
    });

    it('verifies an unverified user with a valid signed url and redirects with verified=1', function () {
        EventFacade::fake([Verified::class]);

        $user = User::factory()->umb()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        $response->assertRedirect('/?verified=1');
        expect($user->fresh()->hasVerifiedEmail())->toBeTrue();

        EventFacade::assertDispatched(Verified::class, fn (Verified $event) => $event->user->is($user));
    });

    it('rejects tampered verification signed url with 403', function () {
        $user = User::factory()->umb()->unverified()->create();

        $tamperedUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->getKey(), 'hash' => sha1('tampered-email@mercubuana.ac.id')]
        );

        $this->actingAs($user)
            ->get($tamperedUrl)
            ->assertForbidden();

        expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
    });

    it('rejects expired verification signed url with 403', function () {
        $user = User::factory()->umb()->unverified()->create();

        $expiredUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->subMinutes(5),
            ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())]
        );

        $this->actingAs($user)
            ->get($expiredUrl)
            ->assertForbidden();

        expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
    });

    it('redirects already verified user visiting verification url without firing verified event again', function () {
        EventFacade::fake([Verified::class]);

        $user = User::factory()->umb()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        $response->assertRedirect('/?verified=1');
        EventFacade::assertNotDispatched(Verified::class);
    });

    it('displays unverified email warning banner in app layout and hides it once verified', function () {
        $this->withoutVite();

        $unverifiedUser = User::factory()->umb()->unverified()->create();

        $response = $this->actingAs($unverifiedUser)->get('/');

        $response->assertOk()
            ->assertSee('aria-label="Peringatan verifikasi email"', false)
            ->assertSee('Email kamu belum diverifikasi. Verifikasi emailmu untuk mendaftar acara dan mengajukan diri sebagai penyelenggara.')
            ->assertSee('Verifikasi sekarang')
            ->assertSee(route('verification.notice'));

        $verifiedUser = User::factory()->umb()->create();

        $verifiedResponse = $this->actingAs($verifiedUser)->get('/');

        $verifiedResponse->assertOk()
            ->assertDontSee('aria-label="Peringatan verifikasi email"', false)
            ->assertDontSee('Email kamu belum diverifikasi.');
    });

    it('displays verified success alert in app layout when verified=1 query param is present', function () {
        $this->withoutVite();

        $user = User::factory()->umb()->create();

        $response = $this->actingAs($user)->get('/?verified=1');

        $response->assertOk()
            ->assertSee('role="status"', false)
            ->assertSee('Email kamu berhasil diverifikasi. Selamat datang di TemuKampus!');
    });

    it('displays unverified email warning banner in panel layout for unverified admin', function () {
        $this->withoutVite();

        $admin = User::factory()->admin()->unverified()->create();

        $response = $this->actingAs($admin)->get('/panitia/acara/buat');

        $response->assertOk()
            ->assertSee('aria-label="Peringatan verifikasi email"', false)
            ->assertSee('Email kamu belum diverifikasi. Verifikasi emailmu untuk mendaftar acara dan mengajukan diri sebagai penyelenggara.')
            ->assertSee(route('verification.notice'));
    });

    it('guards event registration route with auth and verified middleware', function () {
        $event = Event::factory()->published()->create();

        // 1. Guest -> redirected to login
        $this->get('/e/'.$event->slug.'/daftar')
            ->assertRedirect('/login');

        // 2. Unverified user -> redirected to email verification notice
        $unverifiedUser = User::factory()->umb()->unverified()->create();

        $this->actingAs($unverifiedUser)
            ->get('/e/'.$event->slug.'/daftar')
            ->assertRedirect(route('verification.notice'));

        // 3. Verified user -> allowed
        $this->withoutVite();
        $verifiedUser = User::factory()->umb()->create();

        $this->actingAs($verifiedUser)
            ->get('/e/'.$event->slug.'/daftar')
            ->assertOk();
    });

    it('guards organizer application route with auth and verified middleware', function () {
        // 1. Guest -> redirected to login
        $this->get('/ajukan-penyelenggara')
            ->assertRedirect('/login');

        // 2. Unverified user -> redirected to email verification notice
        $unverifiedUser = User::factory()->umb()->unverified()->create();

        $this->actingAs($unverifiedUser)
            ->get('/ajukan-penyelenggara')
            ->assertRedirect(route('verification.notice'));

        // 3. Verified user -> allowed
        $verifiedUser = User::factory()->umb()->create();

        $this->actingAs($verifiedUser)
            ->get('/ajukan-penyelenggara')
            ->assertOk();
    });
});
