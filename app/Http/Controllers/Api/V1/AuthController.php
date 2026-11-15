<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Enums\EmailCodeCheck;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\UserResource;
use App\Notifications\EmailVerificationCode;
use App\Notifications\PasswordResetCode;
use App\Models\User;
use App\Support\EmailVerificationCodes;
use App\Support\PasswordResetCodes;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Autentikasi aplikasi mobile (token Bearer Sanctum).
 *
 * Aturan login sengaja disamakan dengan website (FortifyServiceProvider):
 * email disimpan lowercase, kata sandi dicek dengan Hash::check, dan akun
 * yang ditangguhkan ditolak dengan alasan yang sama. Bedanya, aplikasi boleh
 * masuk memakai **NIM** selain email.
 */
class AuthController extends Controller
{
    /**
     * POST /api/v1/auth/login
     */
    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'login' => ['required', 'string', 'max:120'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:80'],
        ]);

        $login = trim((string) $validated['login']);
        $user = $this->findByLogin($login);

        if (! $user || ! Hash::check((string) $validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'login' => 'NIM/email atau kata sandi salah.',
            ]);
        }

        if ($user->status === UserStatus::Suspended) {
            $reason = rtrim(trim((string) $user->suspended_reason), '.');

            // 403 + kode khusus (bukan 422 validasi) supaya aplikasi bisa
            // membedakan akun ditangguhkan dari salah kata sandi dan
            // menampilkan dialog pemblokiran beserta alasannya.
            return response()->json([
                'success' => false,
                'message' => $reason !== ''
                    ? __('auth.suspended', ['reason' => $reason])
                    : __('auth.suspended_without_reason'),
                'error_code' => 'ACCOUNT_SUSPENDED',
                'data' => [
                    'user' => new UserResource($user->load('studyProgram', 'organizations')),
                ],
            ], 403);
        }

        $token = $user
            ->createToken($validated['device_name'] ?? 'TemuKampus Mobile')
            ->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Berhasil masuk.',
            'data' => [
                'token' => $token,
                'user' => new UserResource($user->load('studyProgram', 'organizations')),
            ],
        ]);
    }

    /**
     * POST /api/v1/auth/register
     *
     * Memakai `CreateNewUser` — action Fortify yang sama dengan form daftar web:
     * validasi nama/email/kata sandi/NIM, pemisahan akun UMB vs eksternal, dan
     * pengajuan penyelenggara semuanya dijalankan di sana.
     */
    public function register(Request $request, CreateNewUser $creator): JsonResponse
    {
        $payload = $request->all();

        // Aplikasi mengirim `terms_accepted`, form web mengirim `terms`.
        // `CreateNewUser` menegakkan rule `accepted`, jadi salah satunya wajib ada.
        $payload['terms'] = $payload['terms'] ?? $payload['terms_accepted'] ?? null;

        /** @var User $user */
        $user = $creator->create($payload);

        // Memicu listener SendEmailVerificationCode (kode 6 angka ke email).
        event(new Registered($user));

        $token = $user
            ->createToken((string) ($request->input('device_name') ?? 'TemuKampus Mobile'))
            ->plainTextToken;

        return response()->json([
            'success' => true,
            'message' => 'Akun berhasil dibuat. Cek emailmu untuk kode verifikasi.',
            'data' => [
                'token' => $token,
                'user' => new UserResource($user->load('studyProgram', 'organizations')),
            ],
        ], 201);
    }

    /**
     * POST /api/v1/auth/forgot-password
     *
     * Menerbitkan token broker Laravel yang sama dengan halaman web, lalu
     * mengirim satu email berisi tautan **dan** kode 6 angka (aplikasi tidak
     * butuh deep link untuk memakainya).
     */
    public function forgotPassword(Request $request, PasswordResetCodes $codes): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:191'],
        ]);

        $email = Str::lower(trim((string) $validated['email']));
        $user = User::query()->where('email', $email)->first();

        // Anti-enumerasi: alamat yang tidak terdaftar tetap dijawab sama
        // seperti web (`FailedPasswordResetLinkRequestResponse`).
        $genericMessage = 'Kalau email itu terdaftar, kami sudah mengirim tautan dan kode atur ulang password.';

        if ($user === null || $user->status === UserStatus::Suspended) {
            return response()->json([
                'success' => true,
                'message' => $genericMessage,
            ]);
        }

        ['code' => $code, 'token' => $token] = $codes->issue($user);

        $url = URL::temporarySignedRoute(
            'password.reset',
            now()->addMinutes((int) config('auth.passwords.users.expire', 60)),
            ['token' => $token, 'email' => $user->getEmailForPasswordReset()],
        );

        $user->notify(new PasswordResetCode($code, $url));

        return response()->json([
            'success' => true,
            'message' => $genericMessage,
        ]);
    }

    /**
     * POST /api/v1/auth/reset-password
     *
     * Kode diverifikasi terhadap baris token yang sama dengan tautan web,
     * lalu `ResetUserPassword` (action Fortify) mengganti kata sandi,
     * mengacak remember_token, dan mengeluarkan semua sesi lain.
     */
    public function resetPassword(
        Request $request,
        PasswordResetCodes $codes,
        ResetUserPassword $resetter,
    ): JsonResponse {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:191'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $email = Str::lower(trim((string) $validated['email']));
        $user = User::query()->where('email', $email)->first();

        $result = $user === null
            ? EmailCodeCheck::Missing
            : $codes->verify($user, (string) $validated['code']);

        if ($result !== EmailCodeCheck::Valid || $user === null) {
            // Pesan khusus reset: kode yang sudah dipakai/kedaluwarsa tidak
            // boleh terdengar seperti "kode verifikasi email belum dikirim".
            $message = $result === EmailCodeCheck::Missing
                ? 'Kode sudah dipakai atau kedaluwarsa. Minta kode baru lewat menu Lupa Kata Sandi.'
                : __($result->messageKey());

            throw ValidationException::withMessages([
                'code' => [$message],
            ]);
        }

        // Action yang sama dengan form reset web (aturan kata sandi + sesi).
        $resetter->reset($user, [
            'password' => (string) $validated['password'],
            'password_confirmation' => (string) $request->input('password_confirmation'),
        ]);

        $codes->clear($user);

        return response()->json([
            'success' => true,
            'message' => __('passwords.reset'),
        ]);
    }

    /**
     * POST /api/v1/auth/verify-email-code
     */
    public function verifyEmailCode(Request $request, EmailVerificationCodes $codes): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'success' => true,
                'message' => 'Email sudah terverifikasi.',
            ]);
        }

        $validated = $request->validate([
            'code' => ['required', 'digits:6'],
        ]);

        $result = $codes->verify($user, (string) $validated['code']);

        if ($result !== EmailCodeCheck::Valid) {
            throw ValidationException::withMessages([
                'code' => [__($result->messageKey())],
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => 'Email berhasil diverifikasi.',
            'data' => [
                'user' => new UserResource($user->fresh()->load('studyProgram', 'organizations')),
            ],
        ]);
    }

    /**
     * POST /api/v1/auth/resend-email-code
     */
    public function resendEmailCode(Request $request, EmailVerificationCodes $codes): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'success' => true,
                'message' => 'Email sudah terverifikasi.',
            ]);
        }

        $code = $codes->issue($user);

        $url = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(EmailVerificationCodes::TTL_MINUTES),
            ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())],
        );

        $user->notify(new EmailVerificationCode($code, $url));

        return response()->json([
            'success' => true,
            'message' => 'Kode verifikasi baru telah dikirimkan ke emailmu.',
        ]);
    }

    /**
     * GET /api/v1/auth/me
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json([
            'success' => true,
            'data' => new UserResource($user->load('studyProgram', 'organizations')),
        ]);
    }

    /**
     * POST /api/v1/auth/logout — hanya mencabut token perangkat ini.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil keluar.',
        ]);
    }

    /**
     * Cari pengguna dari email (lowercase, seperti web) atau NIM 11 digit.
     */
    private function findByLogin(string $login): ?User
    {
        if (filter_var($login, FILTER_VALIDATE_EMAIL)) {
            return User::query()->where('email', Str::lower($login))->first();
        }

        if (preg_match('/^\d{11}$/', $login) === 1) {
            return User::query()->where('nim', $login)->first();
        }

        // Cadangan: sebagian pengguna mengetik email tanpa format valid.
        return User::query()->where('email', Str::lower($login))->first();
    }
}
