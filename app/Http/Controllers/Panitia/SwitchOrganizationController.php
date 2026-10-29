<?php

namespace App\Http\Controllers\Panitia;

use App\Enums\OrganizationStatus;
use App\Http\Controllers\Controller;
use App\Models\Organization;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SwitchOrganizationController extends Controller
{
    /**
     * Beralih ke organisasi aktif lain (F-09, FR-ORG-009).
     */
    public function __invoke(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'organization_id' => ['required', 'integer', 'exists:organizations,id'],
        ], [
            'organization_id.required' => 'Organisasi harus dipilih.',
            'organization_id.exists' => 'Organisasi yang dipilih tidak ditemukan.',
        ]);

        /** @var User $user */
        $user = $request->user();

        /** @var Organization|null $organization */
        $organization = Organization::query()
            ->where('id', $validated['organization_id'])
            ->where('status', OrganizationStatus::Active)
            ->first();

        if (! $organization || ! $user->isMemberOf($organization)) {
            abort(403, 'Kamu bukan anggota dari organisasi ini atau organisasi sedang ditangguhkan.');
        }

        $user->switchOrganization($organization);

        return back()->with('status', "Organisasi aktif berhasil diubah ke {$organization->name}.");
    }
}
