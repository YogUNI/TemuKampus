<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
use App\Actions\Profile\UpdateAvatar;
use App\Http\Requests\UpdateAvatarRequest;
use App\Http\Requests\UpdatePasswordRequest;
use App\Http\Requests\UpdateProfileRequest;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    /**
     * Tampilkan halaman profil pengguna (F-05).
     */
    public function show(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        // Eager load program studi dan fakultas untuk akun UMB
        $user->loadMissing('studyProgram.faculty');

        return view('profile.show', [
            'user' => $user,
        ]);
    }

    /**
     * Perbarui data profil: nama, no WhatsApp, asal institusi (F-05).
     */
    public function update(UpdateProfileRequest $request, UpdateUserProfileInformation $updater): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $updater->update($user, $request->all());

        return redirect()->route('profile.show')->with('status', __('profile.personal.saved'));
    }

    /**
     * Perbarui foto profil: terima gambar hasil crop/zoom dari klien (F-05).
     */
    public function updateAvatar(UpdateAvatarRequest $request, UpdateAvatar $updater): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $updater->update($user, $request->file('avatar'));

        return back()->with('status', __('profile.avatar.saved'));
    }

    /**
     * Hapus foto profil, kembali ke inisial nama.
     */
    public function removeAvatar(Request $request, UpdateAvatar $updater): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $updater->remove($user);

        return back()->with('status', __('profile.avatar.removed'));
    }

    /**
     * Perbarui password akun pengguna (F-05).
     */
    public function updatePassword(UpdatePasswordRequest $request, UpdateUserPassword $updater): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $updater->update($user, $request->all());

        return redirect()->route('profile.show')->with('status', __('profile.security.saved'));
    }
}
