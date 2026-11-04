<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Users\AnonymizeUser;
use App\Actions\Users\CorrectNim;
use App\Actions\Users\ReleaseNim;
use App\Actions\Users\SuspendUser;
use App\Actions\Users\UnsuspendUser;
use App\Enums\AccountType;
use App\Enums\Role;
use App\Enums\UserStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CorrectNimRequest;
use App\Http\Requests\Admin\ReleaseNimRequest;
use App\Http\Requests\Admin\SuspendUserRequest;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Controller manajemen dan moderasi pengguna oleh Superadmin (F-31, docs/05-FEATURE-SPECS-B.md).
 */
class UserController extends Controller
{
    /**
     * Tampilkan daftar akun pengguna dengan filter & statistik ringkas.
     */
    public function index(Request $request): View
    {
        $this->authorizeSuperadmin($request->user());

        $search = trim((string) $request->input('q', ''));
        $role = (string) $request->input('role', 'all');
        $status = (string) $request->input('status', 'all');
        $unknownProgram = (bool) $request->boolean('unknown_program');

        $query = User::query()
            ->with(['studyProgram.faculty'])
            ->latest('id');

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('nim', 'like', "%{$search}%");
            });
        }

        if ($role !== 'all' && Role::tryFrom($role) !== null) {
            $query->where('role', $role);
        }

        if ($status !== 'all' && UserStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        if ($unknownProgram) {
            $query->where('account_type', AccountType::Umb)
                ->whereNotNull('nim')
                ->whereNull('study_program_id');
        }

        $users = $query->paginate(15)->withQueryString();

        $counts = [
            'total' => User::query()->count(),
            'umb' => User::query()->where('account_type', AccountType::Umb)->count(),
            'suspended' => User::query()->where('status', UserStatus::Suspended)->count(),
            'unknown_program' => User::query()
                ->where('account_type', AccountType::Umb)
                ->whereNotNull('nim')
                ->whereNull('study_program_id')
                ->count(),
        ];

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'role' => $role,
            'status' => $status,
            'unknownProgram' => $unknownProgram,
            'counts' => $counts,
        ]);
    }

    /**
     * Tangguhkan akun pengguna (BR-16, F-31).
     */
    public function suspend(
        SuspendUserRequest $request,
        User $user,
        SuspendUser $action
    ): RedirectResponse {
        Gate::authorize('suspend', $user);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $action->handle($user, $actor, (string) $request->validated('reason'));

            return redirect()
                ->route('admin.users.index')
                ->with('status', "Akun {$user->name} berhasil ditangguhkan.");
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->withErrors(['user' => $e->getMessage()]);
        }
    }

    /**
     * Aktifkan kembali akun pengguna yang ditangguhkan (F-31).
     */
    public function unsuspend(
        Request $request,
        User $user,
        UnsuspendUser $action
    ): RedirectResponse {
        Gate::authorize('unsuspend', $user);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $action->handle($user, $actor);

            return redirect()
                ->route('admin.users.index')
                ->with('status', "Akun {$user->name} berhasil diaktifkan kembali.");
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->withErrors(['user' => $e->getMessage()]);
        }
    }

    /**
     * Koreksi NIM akun mahasiswa UMB (BR-23, F-31).
     */
    public function correctNim(
        CorrectNimRequest $request,
        User $user,
        CorrectNim $action
    ): RedirectResponse {
        Gate::authorize('correctNim', $user);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $action->handle(
                $user,
                $actor,
                (string) $request->validated('nim'),
                (string) $request->validated('reason')
            );

            return redirect()
                ->route('admin.users.index')
                ->with('status', "NIM akun {$user->name} berhasil dikoreksi.");
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->withErrors(['user' => $e->getMessage()]);
        }
    }

    /**
     * Rilis NIM dari akun pengguna (BR-30, F-31).
     */
    public function releaseNim(
        ReleaseNimRequest $request,
        User $user,
        ReleaseNim $action
    ): RedirectResponse {
        Gate::authorize('releaseNim', $user);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $action->handle($user, $actor, (string) $request->validated('reason'));

            return redirect()
                ->route('admin.users.index')
                ->with('status', "NIM akun {$user->name} berhasil dirilis.");
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->withErrors(['user' => $e->getMessage()]);
        }
    }

    /**
     * Pastikan pengguna adalah superadmin aktif.
     */
    /**
     * Anonimisasi akun atas permintaan pengguna (NFR-02, docs/06).
     */
    public function anonymize(
        Request $request,
        User $user,
        AnonymizeUser $action
    ): RedirectResponse {
        $this->authorizeSuperadmin($request->user());

        try {
            /** @var User $admin */
            $admin = $request->user();
            $action->handle($user, $admin);

            return redirect()
                ->route('admin.users.index')
                ->with('status', 'Akun dianonimkan. Data pribadi dihapus, riwayat pendaftaran tetap ada.');
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->withErrors(['user' => $e->getMessage()]);
        }
    }

    protected function authorizeSuperadmin(?User $user): void
    {
        if (! $user || ! $user->isActive() || $user->role !== Role::Superadmin) {
            abort(403, 'Akses ditolak. Halaman khusus Superadmin.');
        }
    }
}
