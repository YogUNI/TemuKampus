<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Organizer\ApproveOrganizerApplication;
use App\Actions\Organizer\RejectOrganizerApplication;
use App\Enums\ApplicationStatus;
use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\OrganizerApplication;
use App\Models\StudyProgram;
use App\Models\User;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrganizerApplicationController extends Controller
{
    /**
     * Tampilkan daftar pengajuan penyelenggara untuk Superadmin (F-08).
     */
    public function index(Request $request): View
    {
        $this->authorizeAdmin($request->user());

        $currentTab = $request->query('tab', 'pending');
        if (! in_array($currentTab, ['pending', 'approved', 'rejected'], true)) {
            $currentTab = 'pending';
        }

        $pendingCount = OrganizerApplication::query()->where('status', ApplicationStatus::Pending)->count();
        $approvedCount = OrganizerApplication::query()->where('status', ApplicationStatus::Approved)->count();
        $rejectedCount = OrganizerApplication::query()->where('status', ApplicationStatus::Rejected)->count();

        $query = OrganizerApplication::query()
            ->with(['user.studyProgram.faculty', 'organization', 'reviewer']);

        if ($currentTab === 'pending') {
            $query->where('status', ApplicationStatus::Pending)->oldest('id');
        } elseif ($currentTab === 'approved') {
            $query->where('status', ApplicationStatus::Approved)->latest('reviewed_at');
        } else {
            $query->where('status', ApplicationStatus::Rejected)->latest('reviewed_at');
        }

        $applications = $query->paginate(15)->withQueryString();

        return view('admin.applications.index', [
            'currentTab' => $currentTab,
            'applications' => $applications,
            'pendingCount' => $pendingCount,
            'approvedCount' => $approvedCount,
            'rejectedCount' => $rejectedCount,
        ]);
    }

    /**
     * Tampilkan detail pengajuan penyelenggara (F-08).
     */
    public function show(Request $request, OrganizerApplication $application): View
    {
        $this->authorizeAdmin($request->user());

        $application->load(['user.studyProgram.faculty', 'organization', 'reviewer']);

        $previousApplications = OrganizerApplication::query()
            ->where('user_id', $application->user_id)
            ->where('id', '!=', $application->id)
            ->with(['organization', 'reviewer'])
            ->latest('id')
            ->get();

        $proposedTypes = array_values(array_filter(
            OrganizationType::cases(),
            fn (OrganizationType $type) => $type !== OrganizationType::Kampus
        ));

        $faculties = Faculty::query()->orderBy('name')->get(['id', 'code', 'name']);
        $studyPrograms = StudyProgram::query()->orderBy('name')->get(['id', 'code', 'name', 'faculty_id']);

        // Organisasi aktif untuk opsi "gabung ke organisasi yang sudah ada" (FR-ORG-002)
        $organizations = Organization::query()
            ->where('status', OrganizationStatus::Active)
            ->orderBy('name')
            ->get(['id', 'name', 'type']);

        return view('admin.applications.show', [
            'application' => $application,
            'previousApplications' => $previousApplications,
            'proposedTypes' => $proposedTypes,
            'faculties' => $faculties,
            'studyPrograms' => $studyPrograms,
            'organizations' => $organizations,
        ]);
    }

    /**
     * Setujui pengajuan penyelenggara (F-08, BR-17).
     */
    public function approve(
        Request $request,
        OrganizerApplication $application,
        ApproveOrganizerApplication $action
    ): RedirectResponse {
        $this->authorizeAdmin($request->user());

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'min:3', 'max:150'],
            'type' => ['nullable', Rule::enum(OrganizationType::class)],
            'faculty_id' => ['nullable', 'integer', 'exists:faculties,id'],
            'study_program_id' => ['nullable', 'integer', 'exists:study_programs,id'],
            'organization_id' => ['nullable', 'integer', 'exists:organizations,id'],
        ], [
            'organization_id.exists' => 'Organisasi tujuan tidak ditemukan.',
        ]);

        // Mode gabung: pemohon dilekatkan ke organisasi yang sudah ada (staff),
        // bukan membuat organisasi baru. Berlaku hanya untuk pengajuan yang
        // belum punya organisasi.
        if (! empty($validated['organization_id']) && $application->organization_id === null) {
            $targetOrg = Organization::find((int) $validated['organization_id']);

            if ($targetOrg === null || $targetOrg->isSuspended()) {
                return redirect()
                    ->back()
                    ->withErrors(['organization_id' => 'Organisasi tujuan tidak aktif.']);
            }

            $application->organization_id = $targetOrg->id;
            $application->save();
        } elseif (! empty($validated['organization_id']) && $application->organization_id !== null
            && (int) $validated['organization_id'] !== $application->organization_id) {
            return redirect()
                ->back()
                ->withErrors(['organization_id' => 'Pengajuan ini sudah terarah ke organisasi tertentu.']);
        }

        try {
            /** @var User $admin */
            $admin = $request->user();
            $action->handle($application, $admin, $validated);

            return redirect()
                ->route('admin.applications.index')
                ->with('status', 'Disetujui.');
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->withErrors(['application' => $e->getMessage()]);
        }
    }

    /**
     * Tolak pengajuan penyelenggara dengan catatan wajib (F-08, BR-17).
     */
    public function reject(
        Request $request,
        OrganizerApplication $application,
        RejectOrganizerApplication $action
    ): RedirectResponse {
        $this->authorizeAdmin($request->user());

        $validated = $request->validate([
            'review_note' => ['required', 'string', 'min:10', 'max:500'],
        ], [
            'review_note.required' => 'Catatan penolakan wajib diisi.',
            'review_note.min' => 'Catatan penolakan minimal :min karakter.',
            'review_note.max' => 'Catatan penolakan maksimal :max karakter.',
        ]);

        try {
            /** @var User $admin */
            $admin = $request->user();
            $action->handle($application, $admin, (string) $validated['review_note']);

            return redirect()
                ->route('admin.applications.index')
                ->with('status', 'Ditolak.');
        } catch (DomainException $e) {
            return redirect()
                ->back()
                ->withErrors(['application' => $e->getMessage()]);
        }
    }

    /**
     * Pastikan pengguna saat ini adalah superadmin.
     */
    protected function authorizeAdmin(?User $user): void
    {
        if (! $user || $user->role !== Role::Superadmin) {
            abort(403, 'Akses ditolak. Halaman khusus Superadmin.');
        }
    }
}
