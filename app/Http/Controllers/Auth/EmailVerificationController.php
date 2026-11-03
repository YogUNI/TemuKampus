<?php

namespace App\Http\Controllers\Auth;

use App\Enums\EmailCodeCheck;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\EmailVerificationCode;
use App\Support\EmailVerificationCodes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\ValidationException;

/**
 * Verifikasi email via kode 6 angka (V2.4).
 *
 * Halaman prompt tetap milik Fortify (`verification.notice`, menampilkan
 * `auth/verify-email`); kontroler ini hanya melayani periksa kode dan
 * kirim ulang kode.
 */
class EmailVerificationController extends Controller
{
    public function verify(Request $request, EmailVerificationCodes $codes): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(config('fortify.home', '/'));
        }

        $validated = $request->validate(
            ['code' => ['required', 'digits:6']],
            [],
            ['code' => 'kode verifikasi']
        );

        $result = $codes->verify($user, (string) $validated['code']);

        if ($result === EmailCodeCheck::Valid) {
            // Pengajuan penyelenggara pending → langsung ke halaman statusnya (V2.6).
            if ($user->organizerApplications()->where('status', 'pending')->exists()) {
                return redirect()->route('applications.create');
            }

            // `?verified=1` memicu alert sukses di layouts/app (sama seperti
            // tautan verifikasi Fortify).
            return redirect()->to(config('fortify.home', '/').'?verified=1');
        }

        throw ValidationException::withMessages([
            'code' => [__($result->messageKey())],
        ]);
    }

    public function resend(Request $request, EmailVerificationCodes $codes): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(config('fortify.home', '/'));
        }

        $code = $codes->issue($user);

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(EmailVerificationCodes::TTL_MINUTES),
            ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())]
        );

        $user->notify(new EmailVerificationCode($code, $url));

        return back()->with('status', 'verification-code-sent');
    }
}
