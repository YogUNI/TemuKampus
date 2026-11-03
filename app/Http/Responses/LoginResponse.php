<?php

namespace App\Http\Responses;

use App\Enums\ApplicationStatus;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

/**
 * Landing setelah login (V2.6): panitia ke panel, superadmin ke dashboard admin,
 * peserta dengan pengajuan penyelenggara pending ke halaman status pengajuan.
 * Halaman publik tetap bisa dibuka semua peran — ini hanya titik mendarat.
 */
class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        if ($request->wantsJson()) {
            return response()->json(['two_factor' => false]);
        }

        // `intended` diutamakan: kalau tadi diarahkan ke halaman terkunci,
        // pengguna kembali ke halaman itu, bukan ke dashboard.
        $intended = (string) session()->pull('url.intended', '');

        if ($intended !== '' && ! str_contains($intended, '/login') && ! str_contains($intended, '/register')) {
            return redirect()->to($intended);
        }

        if ($user instanceof User) {
            if ($user->role === Role::Superadmin) {
                return redirect()->route('admin.dashboard');
            }

            if ($user->role === Role::Admin) {
                return redirect()->route('organizer.dashboard');
            }

            $hasPendingApplication = $user->organizerApplications()
                ->where('status', ApplicationStatus::Pending->value)
                ->exists();

            if ($hasPendingApplication) {
                return redirect()->route('applications.create');
            }
        }

        return redirect(config('fortify.home', '/'));
    }
}
