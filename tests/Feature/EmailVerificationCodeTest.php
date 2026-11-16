<?php

use App\Models\User;
use App\Notifications\EmailVerificationCode;
use App\Support\EmailVerificationCodes;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;

/*
||--------------------------------------------------------------------------
|| V2.4 — Verifikasi email via kode 6 angka
||--------------------------------------------------------------------------
*/

describe('V2.4 Email verification code flow', function () {
    it('issues a code and emails it when a user registers', function () {
        Notification::fake();

        $this->withoutVite();

        $response = $this->post('/register', [
            'account_type' => 'umb',
            'name' => 'Kode Duta',
            'email' => 'kode.duta@mercubuana.ac.id',
            'password' => 'Rahasia123',
            'password_confirmation' => 'Rahasia123',
            'nim' => '41524019999',
            'terms' => '1',
        ]);

        $user = User::query()->where('email', 'kode.duta@mercubuana.ac.id')->firstOrFail();

        expect($user->hasVerifiedEmail())->toBeFalse();

        Notification::assertSentTo($user, EmailVerificationCode::class, function (EmailVerificationCode $notification) use ($user): bool {
            expect($notification->code)->toMatch('/^\d{6}$/');

            $mail = $notification->toMail($user);

            // Email memakai template ber-brand (bukan MailMessage polos):
            // kode & tautan dikirim sebagai data view.
            expect($mail->subject)->toBe('Kode verifikasi email TemuKampus')
                ->and($mail->view)->toBe('emails.auth.verify-code')
                ->and($mail->viewData['code'] ?? null)->toBe($notification->code)
                ->and((string) ($mail->viewData['name'] ?? ''))->toBe((string) $user->name)
                ->and((string) ($mail->viewData['url'] ?? ''))->toContain('email/verify/')
                ->and($notification->url)->toContain('email/verify/');

            return true;
        });
    });

    it('verifies an unverified user with the correct code and redirects with verified=1', function () {
        $this->withoutVite();

        $user = User::factory()->umb()->unverified()->create();

        $service = app(EmailVerificationCodes::class);
        $code = $service->issue($user);

        $response = $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.code.verify'), ['code' => $code]);

        $response->assertRedirect('/?verified=1');

        expect($user->fresh()->hasVerifiedEmail())->toBeTrue()
            ->and($user->fresh()->verification_code_hash)->toBeNull()
            ->and((int) $user->fresh()->verification_attempts)->toBe(0);
    });

    it('rejects a wrong code and counts the attempt', function () {
        $this->withoutVite();

        $user = User::factory()->umb()->unverified()->create();

        $service = app(EmailVerificationCodes::class);
        $service->issue($user);

        $response = $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.code.verify'), ['code' => '000000']);

        $response->assertSessionHasErrors('code');
        $response->assertSessionHasErrors(['code' => 'Kode yang kamu masukkan salah. Periksa kembali keenam angkanya.']);

        expect($user->fresh()->hasVerifiedEmail())->toBeFalse()
            ->and((int) $user->fresh()->verification_attempts)->toBe(1);
    });

    it('locks the code after five wrong attempts', function () {
        $this->withoutVite();

        $user = User::factory()->umb()->unverified()->create();

        $service = app(EmailVerificationCodes::class);
        $service->issue($user);

        for ($i = 1; $i <= 5; $i++) {
            $response = $this->actingAs($user)
                ->from(route('verification.notice'))
                ->post(route('verification.code.verify'), ['code' => '111111']);

            if ($i < 5) {
                $response->assertSessionHasErrors(['code' => 'Kode yang kamu masukkan salah. Periksa kembali keenam angkanya.']);
            }
        }

        // Percobaan ke-6 ditolak mentah-mentah, kode benar sekalipun.
        $response = $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.code.verify'), ['code' => '222222']);

        $response->assertSessionHasErrors(['code' => 'Terlalu banyak percobaan. Kirim kode baru untuk melanjutkan.']);
        expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
    });

    it('rejects an expired code', function () {
        $this->withoutVite();

        $user = User::factory()->umb()->unverified()->create();

        $service = app(EmailVerificationCodes::class);
        $code = $service->issue($user);

        $user->forceFill(['verification_code_expires_at' => now()->subMinute()])->save();

        $response = $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.code.verify'), ['code' => $code]);

        $response->assertSessionHasErrors(['code' => 'Kode sudah kedaluwarsa. Kirim kode baru untuk mencoba lagi.']);
        expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
    });

    it('requires a six digit code', function () {
        $this->withoutVite();

        $user = User::factory()->umb()->unverified()->create();

        $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.code.verify'), ['code' => '12'])
            ->assertSessionHasErrors('code');

        $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.code.verify'), ['code' => 'abcdef'])
            ->assertSessionHasErrors('code');
    });

    it('resends a fresh code and shows the sent banner', function () {
        Notification::fake();

        $this->withoutVite();

        $user = User::factory()->umb()->unverified()->create();

        $first = app(EmailVerificationCodes::class);
        $first->issue($user);
        $oldHash = $user->fresh()->verification_code_hash;

        $response = $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.code.resend'));

        $response->assertRedirect(route('verification.notice'));
        $response->assertSessionHas('status', 'verification-code-sent');

        expect($user->fresh()->verification_code_hash)->not->toBe($oldHash)
            ->and((int) $user->fresh()->verification_attempts)->toBe(0);

        Notification::assertSentTo($user, EmailVerificationCode::class);
    });

    it('redirects already verified users away from code routes', function () {
        $user = User::factory()->umb()->create();

        $this->actingAs($user)
            ->post(route('verification.code.verify'), ['code' => '123456'])
            ->assertRedirect('/');

        $this->actingAs($user)
            ->post(route('verification.code.resend'))
            ->assertRedirect('/');
    });

    it('still works through the Fortify signed-URL fallback', function () {
        $user = User::factory()->umb()->unverified()->create();

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())]
        );

        $this->actingAs($user)->get($url)->assertRedirect('/?verified=1');
        expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    });

    it('renders the code form on the verify notice page', function () {
        $this->withoutVite();

        $user = User::factory()->umb()->unverified()->create([
            'email' => 'kode.form@mercubuana.ac.id',
        ]);

        $response = $this->actingAs($user)->get(route('verification.notice'));

        $response->assertOk()
            ->assertSee('Verifikasi emailmu')
            ->assertSee('kode.form@mercubuana.ac.id')
            ->assertSee('Kode 6 angka')
            ->assertSee('name="code"', false)
            ->assertSee('autocomplete="one-time-code"', false)
            ->assertSee('Kirim ulang kode')
            ->assertSee('action="http://temukampus.test/email/verification-code"', false);

        expect($response->getContent())->not->toContain('·');
    });
});
