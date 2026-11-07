<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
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

            throw ValidationException::withMessages([
                'login' => $reason !== ''
                    ? __('auth.suspended', ['reason' => $reason])
                    : __('auth.suspended_without_reason'),
            ]);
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
