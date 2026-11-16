<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\OrganizationType;
use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\EventResource;
use App\Http\Resources\Api\V1\OrganizationResource;
use App\Models\Organization;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Direktori organisasi kampus untuk aplikasi mobile.
 *
 * Sumber aturannya sama dengan web (`Public\OrganizationController`): hanya
 * organisasi aktif, pengelompokan chip BEM/DPM, Himpunan, UKM, UKK, hitungan
 * acara mendatang, dan organisasi suspended 404 di halaman detail. Tidak ada
 * query atau aturan baru di sini supaya web dan aplikasi tidak pernah berbeda.
 */
class OrganizationController extends Controller
{
    /**
     * Kelompok jenis organisasi (sama dengan chip di web).
     *
     * @return array<string, array{label: string, types: array<int, OrganizationType>}>
     */
    private function groups(): array
    {
        return [
            'bem-dpm' => [
                'label' => 'BEM dan DPM',
                'types' => [
                    OrganizationType::BemUniversitas,
                    OrganizationType::BemFakultas,
                    OrganizationType::Dpm,
                ],
            ],
            'hima' => ['label' => 'Himpunan', 'types' => [OrganizationType::Hima]],
            'ukm' => ['label' => 'UKM', 'types' => [OrganizationType::Ukm]],
            'ukk' => ['label' => 'UKK', 'types' => [OrganizationType::Ukk]],
        ];
    }

    public function index(Request $request): JsonResponse
    {
        $groups = $this->groups();

        $activeGroup = (string) $request->query('tipe', '');

        if ($activeGroup !== '' && ! isset($groups[$activeGroup])) {
            $activeGroup = '';
        }

        $query = trim((string) $request->query('q', ''));
        $facultyId = (int) $request->query('fakultas', 0);

        $organizations = Organization::query()
            ->active()
            ->when($activeGroup !== '', fn ($q) => $q->whereIn(
                'type',
                array_map(fn (OrganizationType $t): string => $t->value, $groups[$activeGroup]['types'])
            ))
            ->when($query !== '', fn ($q) => $q->where('name', 'like', '%'.$query.'%'))
            ->when($facultyId > 0, fn ($q) => $q->where('faculty_id', $facultyId))
            ->with('faculty')
            ->withCount([
                'events as upcoming_events_count' => fn ($q) => $q->visible()->activeOrUpcoming(),
            ])
            ->orderBy('name')
            ->get();

        $counts = ['semua' => Organization::query()->active()->count()];

        foreach ($groups as $key => $group) {
            $counts[$key] = Organization::query()
                ->active()
                ->whereIn('type', array_map(fn (OrganizationType $t): string => $t->value, $group['types']))
                ->count();
        }

        return response()->json([
            'success' => true,
            'data' => OrganizationResource::collection($organizations)->resolve(),
            'meta' => [
                'active_group' => $activeGroup,
                'query' => $query,
                'faculty_id' => $facultyId ?: null,
                'total' => $organizations->count(),
                'counts' => $counts,
                'groups' => collect($groups)->map(fn (array $g, string $key): array => [
                    'key' => $key,
                    'label' => $g['label'],
                ])->values()->all(),
            ],
        ]);
    }

    public function show(Request $request, Organization $organization): JsonResponse
    {
        if ($organization->isSuspended()) {
            return response()->json([
                'success' => false,
                'message' => 'Organisasi tidak ditemukan.',
            ], 404);
        }

        $organization->load(['faculty', 'studyProgram']);

        $upcoming = $organization->events()
            ->visible()
            ->activeOrUpcoming()
            ->with(['organization', 'category'])
            ->withCount(['registrations as registrations_count' => fn ($q) => $q->active()])
            ->availableFirst()
            ->orderByClosest()
            ->limit(20)
            ->get();

        $past = $organization->events()
            ->visible()
            ->where(function ($q): void {
                $q->where('end_at', '<', now())
                    ->orWhere(fn ($sub) => $sub->whereNull('end_at')->where('start_at', '<', now()));
            })
            ->with(['organization', 'category'])
            ->withCount(['registrations as registrations_count' => fn ($q) => $q->active()])
            ->orderByDesc('start_at')
            ->limit(20)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'organization' => (new OrganizationResource($organization))->resolve(),
                'upcoming_events' => EventResource::collection($upcoming)->resolve(),
                'past_events' => EventResource::collection($past)->resolve(),
            ],
        ]);
    }
}
