<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Organizer\SubmitOrganizerApplication;
use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOrganizerApplicationRequest;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\OrganizerApplication;
use App\Models\StudyProgram;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Pengajuan menjadi penyelenggara acara (F-07) dari aplikasi.
 *
 * Memakai FormRequest + action yang SAMA dengan website
 * (`StoreOrganizerApplicationRequest`, `SubmitOrganizerApplication`), termasuk
 * policy `create` dan aturan BR-17, jadi syarat pengajuan tidak mungkin berbeda
 * antara web dan aplikasi.
 */
class OrganizerApplicationController extends Controller
{
    /**
     * GET /api/v1/organizer-applications
     *
     * Status pengajuan terakhir + pilihan yang boleh dipilih peserta.
     */
    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->role === Role::Superadmin) {
            return response()->json([
                'success' => false,
                'message' => 'Superadmin tidak perlu mengajukan peran penyelenggara.',
            ], 403);
        }

        $latest = $user->organizerApplications()
            ->with('organization:id,name,slug')
            ->latest('id')
            ->first();

        $organizations = Organization::query()
            ->where('status', OrganizationStatus::Active)
            ->whereDoesntHave('members', fn ($q) => $q->where('user_id', $user->id))
            ->orderBy('name')
            ->get(['id', 'name', 'slug', 'type']);

        $types = array_values(array_filter(
            OrganizationType::cases(),
            fn (OrganizationType $type) => $type !== OrganizationType::Kampus
        ));

        return response()->json([
            'success' => true,
            'data' => [
                'can_apply' => $user->can('create', OrganizerApplication::class),
                'latest_application' => $latest ? [
                    'id' => $latest->id,
                    'status' => $latest->status?->value ?? $latest->status,
                    'status_label' => $latest->status?->label(),
                    'mode' => $latest->organization_id ? 'existing' : 'new',
                    'organization' => $latest->organization?->name,
                    'proposed_org_name' => $latest->proposed_org_name,
                    'reason' => $latest->reason,
                    'review_note' => $latest->review_note,
                    'submitted_at' => $latest->created_at?->toIso8601String(),
                ] : null,
                'organizations' => $organizations->map(fn (Organization $org): array => [
                    'id' => $org->id,
                    'name' => $org->name,
                    'slug' => $org->slug,
                    'type_label' => $org->type?->label(),
                ])->values()->all(),
                'types' => array_map(
                    fn (OrganizationType $type): array => ['value' => $type->value, 'label' => $type->label()],
                    $types
                ),
                'faculties' => Faculty::query()->orderBy('name')->get(['id', 'name'])
                    ->map(fn (Faculty $f): array => ['id' => $f->id, 'name' => $f->name]),
                'study_programs' => StudyProgram::query()->orderBy('name')
                    ->get(['id', 'code', 'name', 'faculty_id'])
                    ->map(fn (StudyProgram $sp): array => [
                        'id' => $sp->id,
                        'code' => $sp->code,
                        'name' => $sp->name,
                        'faculty_id' => $sp->faculty_id,
                    ]),
            ],
        ]);
    }

    /**
     * POST /api/v1/organizer-applications
     */
    public function store(
        StoreOrganizerApplicationRequest $request,
        SubmitOrganizerApplication $action,
    ): JsonResponse {
        /** @var User $user */
        $user = $request->user();

        $action->handle($user, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Pengajuanmu terkirim. Kami kabari lewat email.',
        ], 201);
    }
}
