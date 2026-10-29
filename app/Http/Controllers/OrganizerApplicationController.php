<?php

namespace App\Http\Controllers;

use App\Actions\Organizer\SubmitOrganizerApplication;
use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Enums\Role;
use App\Http\Requests\StoreOrganizerApplicationRequest;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\OrganizerApplication;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class OrganizerApplicationController extends Controller
{
    /**
     * Tampilkan halaman formulir pengajuan penyelenggara atau status pengajuan terakhir (sub-step 5.1, F-07).
     */
    public function create(Request $request): View|RedirectResponse
    {
        /** @var User $user */
        $user = Auth::user();

        // Superadmin tidak perlu mengajukan peran penyelenggara
        if ($user->role === Role::Superadmin) {
            return redirect()->route('admin.dashboard');
        }

        /** @var OrganizerApplication|null $latestApplication */
        $latestApplication = $user->organizerApplications()
            ->with(['organization', 'reviewer'])
            ->latest('id')
            ->first();

        // Organisasi aktif di mana pengguna belum menjadi anggota
        $availableOrganizations = Organization::query()
            ->where('status', OrganizationStatus::Active)
            ->whereDoesntHave('members', fn ($query) => $query->where('user_id', $user->id))
            ->orderBy('name')
            ->get(['id', 'name', 'type', 'slug']);

        // Tipe organisasi yang diizinkan untuk diusulkan oleh pengguna (tanpa 'kampus')
        $proposedTypes = array_values(array_filter(
            OrganizationType::cases(),
            fn (OrganizationType $type) => $type !== OrganizationType::Kampus
        ));

        $faculties = Faculty::query()->orderBy('name')->get(['id', 'code', 'name']);
        $studyPrograms = StudyProgram::query()->orderBy('name')->get(['id', 'code', 'name', 'faculty_id']);

        return view('applications.create', [
            'user' => $user,
            'latestApplication' => $latestApplication,
            'availableOrganizations' => $availableOrganizations,
            'proposedTypes' => $proposedTypes,
            'faculties' => $faculties,
            'studyPrograms' => $studyPrograms,
        ]);
    }

    /**
     * Simpan pengajuan penyelenggara baru (sub-step 5.2, F-07, BR-17).
     */
    public function store(
        StoreOrganizerApplicationRequest $request,
        SubmitOrganizerApplication $submitAction,
    ): RedirectResponse {
        /** @var User $user */
        $user = $request->user();

        $submitAction->handle($user, $request->validated());

        return redirect()
            ->route('applications.create')
            ->with('status', 'Pengajuanmu terkirim. Kami kabari lewat email.');
    }
}
