<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Organizations\SuspendOrganization;
use App\Actions\Organizations\UnsuspendOrganization;
use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SuspendOrganizationRequest;
use App\Models\Organization;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Controller moderasi organisasi oleh Superadmin (FR-SA-005, Step 10.4).
 */
class OrganizationController extends Controller
{
    /**
     * Tampilkan daftar organisasi dengan filter dan statistik ringkas.
     */
    public function index(Request $request): View
    {
        $this->authorizeSuperadmin($request->user());

        $search = trim((string) $request->input('q', ''));
        $type = (string) $request->input('type', 'all');
        $status = (string) $request->input('status', 'all');

        $query = Organization::query()
            ->with(['faculty', 'studyProgram'])
            ->withCount(['events', 'members'])
            ->latest('id');

        if ($search !== '') {
            $query->where(function (Builder $q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($type !== 'all' && OrganizationType::tryFrom($type) !== null) {
            $query->where('type', $type);
        }

        if ($status !== 'all' && OrganizationStatus::tryFrom($status) !== null) {
            $query->where('status', $status);
        }

        $organizations = $query->paginate(15)->withQueryString();

        $counts = [
            'total' => Organization::query()->count(),
            'active' => Organization::query()->where('status', OrganizationStatus::Active)->count(),
            'suspended' => Organization::query()->where('status', OrganizationStatus::Suspended)->count(),
        ];

        return view('admin.organizations.index', [
            'organizations' => $organizations,
            'search' => $search,
            'type' => $type,
            'status' => $status,
            'counts' => $counts,
        ]);
    }

    /**
     * Tangguhkan organisasi (FR-SA-005).
     */
    public function suspend(
        SuspendOrganizationRequest $request,
        Organization $organization,
        SuspendOrganization $action
    ): RedirectResponse {
        Gate::authorize('suspend', $organization);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $action->handle($organization, $actor, (string) $request->validated('reason'));

            return redirect()
                ->route('admin.organizations.index')
                ->with('status', "Organisasi {$organization->name} berhasil ditangguhkan.");
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->withErrors(['organization' => $e->getMessage()]);
        }
    }

    /**
     * Aktifkan kembali organisasi yang ditangguhkan.
     */
    public function unsuspend(
        Request $request,
        Organization $organization,
        UnsuspendOrganization $action
    ): RedirectResponse {
        Gate::authorize('unsuspend', $organization);

        /** @var User $actor */
        $actor = $request->user();

        try {
            $action->handle($organization, $actor);

            return redirect()
                ->route('admin.organizations.index')
                ->with('status', "Organisasi {$organization->name} berhasil diaktifkan kembali.");
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->withErrors(['organization' => $e->getMessage()]);
        }
    }

    /**
     * Pastikan pengguna adalah superadmin aktif.
     */
    protected function authorizeSuperadmin(?User $user): void
    {
        if (! $user || ! $user->isActive() || $user->role !== Role::Superadmin) {
            abort(403, 'Akses ditolak. Halaman khusus Superadmin.');
        }
    }
}
