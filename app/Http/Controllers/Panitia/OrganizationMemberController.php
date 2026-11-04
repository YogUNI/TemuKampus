<?php

namespace App\Http\Controllers\Panitia;

use App\Enums\OrganizationRole;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class OrganizationMemberController extends Controller
{
    /**
     * Daftar anggota organisasi (FR-ORG-008, owner saja).
     */
    public function index(Request $request, Organization $organization): View
    {
        Gate::authorize('update', $organization);

        $members = $organization->members()
            ->with(['user.organizations'])
            ->orderBy('organization_members.role')
            ->orderBy('organization_members.created_at')
            ->get();

        return view('panitia.organizations.members', [
            'organization' => $organization,
            'members' => $members,
        ]);
    }

    /**
     * Undang staf baru lewat email terdaftar (FR-ORG-008, owner saja).
     */
    public function store(Request $request, Organization $organization): RedirectResponse
    {
        Gate::authorize('update', $organization);

        $validated = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
        ], [
            'email.required' => 'Email anggota wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $targetName = null;

        try {
            DB::transaction(function () use ($organization, $validated, &$targetName): void {
                $target = User::query()->where('email', $validated['email'])->first();

                if ($target === null) {
                    throw ValidationException::withMessages(['email' => 'Tidak ada akun terdaftar dengan email tersebut.']);
                }

                if ($target->role === Role::Superadmin) {
                    throw ValidationException::withMessages(['email' => 'Superadmin tidak bisa dijadikan anggota organisasi.']);
                }

                if (! $target->isActive()) {
                    throw ValidationException::withMessages(['email' => 'Akun tersebut sedang ditangguhkan.']);
                }

                $exists = OrganizationMember::query()
                    ->where('organization_id', $organization->id)
                    ->where('user_id', $target->id)
                    ->exists();

                if ($exists) {
                    throw ValidationException::withMessages(['email' => 'Pengguna tersebut sudah menjadi anggota organisasi ini.']);
                }

                /** @var Organization $lockedOrg */
                $lockedOrg = Organization::query()->whereKey($organization->id)->lockForUpdate()->firstOrFail();

                OrganizationMember::create([
                    'organization_id' => $lockedOrg->id,
                    'user_id' => $target->id,
                    'role' => OrganizationRole::Staff,
                ]);

                // Staf yang baru bergabung menjadi panitia (BR-18, I3): role admin ⇔ anggota
                if ($target->role === Role::User) {
                    $target->forceFill(['role' => Role::Admin])->save();
                }

                $targetName = $target->name;
            });

            return redirect()
                ->route('organizer.organization.members.index', $organization)
                ->with('status', __('organization.member_added', ['name' => $targetName]));
        } catch (ValidationException $e) {
            throw $e;
        } catch (DomainException $e) {
            return redirect()
                ->route('organizer.organization.members.index', $organization)
                ->withErrors(['email' => $e->getMessage()]);
        }
    }

    /**
     * Hapus staf dari organisasi (FR-ORG-008, BR-18). Owner tidak bisa dihapus lewat sini.
     */
    public function destroy(Request $request, Organization $organization, User $user): RedirectResponse
    {
        Gate::authorize('update', $organization);

        /** @var User $actor */
        $actor = $request->user();

        if ($actor->id === $user->id) {
            return redirect()
                ->route('organizer.organization.members.index', $organization)
                ->withErrors(['member' => 'Anda tidak dapat menghapus akun Anda sendiri dari organisasi.']);
        }

        $member = OrganizationMember::query()
            ->where('organization_id', $organization->id)
            ->where('user_id', $user->id)
            ->first();

        if (! $member) {
            return redirect()
                ->route('organizer.organization.members.index', $organization)
                ->withErrors(['member' => 'Pengguna tersebut bukan anggota organisasi ini.']);
        }

        if ($member->getAttribute('role') === OrganizationRole::Owner) {
            return redirect()
                ->route('organizer.organization.members.index', $organization)
                ->withErrors(['member' => 'Owner tidak dapat dihapus lewat alur ini.']);
        }

        DB::transaction(function () use ($member, $user): void {
            $member->delete();

            // BR-18: jika admin kehilangan organisasi terakhirnya, role kembali ke user
            if ($user->role === Role::Admin && $user->organizations()->count() === 0) {
                $user->forceFill(['role' => Role::User])->save();
            }
        });

        return redirect()
            ->route('organizer.organization.members.index', $organization)
            ->with('status', __('organization.member_removed', ['name' => $user->name]));
    }
}
