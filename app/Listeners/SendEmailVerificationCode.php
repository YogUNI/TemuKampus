<?php

namespace App\Listeners;

use App\Models\User;
use App\Notifications\EmailVerificationCode;
use App\Support\EmailVerificationCodes;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\URL;

/**
 * Registrasi → terbitkan kode 6 angka dan kirim email berisi kode + tautan
 * cadangan (V2.4). Menggantikan perilaku sebelumnya yang tidak mengirim
 * email apa pun saat registrasi.
 */
class SendEmailVerificationCode
{
    public function __construct(private readonly EmailVerificationCodes $codes) {}

    public function handle(Registered $event): void
    {
        $user = $event->user;

        if (! $user instanceof User || $user->hasVerifiedEmail()) {
            return;
        }

        $code = $this->codes->issue($user);

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(EmailVerificationCodes::TTL_MINUTES),
            ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())]
        );

        $user->notify(new EmailVerificationCode($code, $url));
    }
}
