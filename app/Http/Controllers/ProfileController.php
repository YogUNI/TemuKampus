<?php

namespace App\Http\Controllers;

use App\Actions\Fortify\UpdateUserPassword;
use App\Actions\Fortify\UpdateUserProfileInformation;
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
