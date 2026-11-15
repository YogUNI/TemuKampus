<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Actions\Profile\UpdateAvatar;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateAvatarRequest;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Http\Resources\Api\V1\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Profil pengguna untuk aplikasi mobile.
 *
 * Seluruh validasi & penulisan memakai komponen yang sama dengan halaman
 * `/profil` web (`UpdateProfileRequest`, `UpdatePasswordRequest`,
 * `UpdateAvatarRequest` beserta action Fortify), jadi aturan nama, nomor
 * WhatsApp, asal institusi, dan kata sandi tidak mungkin berbeda.
 */
class ProfileController extends Controller
{
    /**
     * GET /api/v1/profile
     */
    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->loadMissing('studyProgram.faculty', 'organizations');

        return response()->json([
            'success' => true,
            'data' => new UserResource($user),
        ]);
    }

    /**
     * PUT /api/v1/profile — nama, nomor WhatsApp, asal institusi.
     */
    public function update(UpdateProfileRequest $request, UpdateUserProfileInformation $updater): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $updater->update($user, $request->all());

        return response()->json([
            'success' => true,
            'message' => __('profile.personal.saved'),
            'data' => new UserResource($user->fresh()->load('studyProgram.faculty', 'organizations')),
        ]);
    }

    /**
     * PUT /api/v1/profile/password
     */
    public function updatePassword(UpdatePasswordRequest $request, UpdateUserPassword $updater): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $updater->update($user, $request->all());

        return response()->json([
            'success' => true,
            'message' => __('profile.security.saved'),
        ]);
    }

    /**
     * POST /api/v1/profile/avatar — multipart `avatar` (gambar hasil crop klien).
     */
    public function updateAvatar(UpdateAvatarRequest $request, UpdateAvatar $updater): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $updater->update($user, $request->file('avatar'));

        return response()->json([
            'success' => true,
            'message' => __('profile.avatar.saved'),
            'data' => new UserResource($user->fresh()->load('studyProgram.faculty', 'organizations')),
        ]);
    }

    /**
     * DELETE /api/v1/profile/avatar
     */
    public function removeAvatar(Request $request, UpdateAvatar $updater): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $updater->remove($user);

        return response()->json([
            'success' => true,
            'message' => __('profile.avatar.removed'),
            'data' => new UserResource($user->fresh()->load('studyProgram.faculty', 'organizations')),
        ]);
    }
}
