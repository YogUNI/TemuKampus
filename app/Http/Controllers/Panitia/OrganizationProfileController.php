<?php

namespace App\Http\Controllers\Panitia;

use App\Actions\Organization\UpdateOrganizationProfile;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panitia\UpdateOrganizationRequest;
use App\Models\Organization;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class OrganizationProfileController extends Controller
{
    /**
     * Tampilkan formulir ubah profil organisasi (F-09, owner saja).
     */
    public function edit(Request $request, Organization $organization): View
    {
        Gate::authorize('update', $organization);

        return view('panitia.organizations.edit', [
            'organization' => $organization->load(['faculty', 'studyProgram']),
        ]);
    }

    /**
     * Simpan perubahan profil organisasi (F-09, owner saja).
     */
    public function update(
        UpdateOrganizationRequest $request,
        Organization $organization,
        UpdateOrganizationProfile $updater
    ): RedirectResponse {
        Gate::authorize('update', $organization);

        $updater->handle(
            $organization,
            $request->validated(),
            $request->file('logo')
        );

        return redirect()
            ->route('organizer.organization.edit', $organization)
            ->with('status', 'Profil organisasi berhasil diperbarui.');
    }
}
