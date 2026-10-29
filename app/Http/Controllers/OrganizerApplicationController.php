<?php

namespace App\Http\Controllers;

use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Enums\Role;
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
}
