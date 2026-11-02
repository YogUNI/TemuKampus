<?php

namespace App\Http\Controllers\Public;

use App\Enums\OrganizationType;
use App\Http\Controllers\Controller;
use App\Models\Faculty;
use App\Models\Organization;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OrganizationController extends Controller
{
    /**
     * Daftar organisasi kampus untuk menu "Organisasi" di navigasi utama.
     */
    /**
     * Kelompok jenis organisasi untuk chip filter direktori (docs/12 V1.7
     * perluasan): BEM dan DPM digabung, sisanya satu chip per jenis.
     *
     * @return array<string, array{label: string, types: array<int, OrganizationType>}>
     */
    private function organizationGroups(): array
    {
        return [
            'bem-dpm' => [
                'label' => 'BEM dan DPM',
                'types' => [OrganizationType::BemUniversitas, OrganizationType::BemFakultas, OrganizationType::Dpm],
            ],
            'hima' => [
                'label' => 'Himpunan',
                'types' => [OrganizationType::Hima],
            ],
            'ukm' => [
                'label' => 'UKM',
                'types' => [OrganizationType::Ukm],
            ],
            'ukk' => [
                'label' => 'UKK',
                'types' => [OrganizationType::Ukk],
            ],
        ];
    }

    /**
     * Direktori organisasi publik dengan filter sisi server (tipe, cari, fakultas)
     * supaya bisa dibagikan lewat URL dan tetap bekerja tanpa JavaScript.
     */
    public function index(Request $request): View
    {
        $groups = $this->organizationGroups();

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
                array_map(fn (OrganizationType $type): string => $type->value, $groups[$activeGroup]['types'])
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
                ->whereIn('type', array_map(fn (OrganizationType $type): string => $type->value, $group['types']))
                ->count();
        }

        return view('organizations.index', [
            'organizations' => $organizations,
            'groups' => $groups,
            'activeGroup' => $activeGroup,
            'query' => $query,
            'faculties' => Faculty::query()->orderBy('name')->get(),
            'facultyId' => $facultyId,
            'counts' => $counts,
        ]);
    }

    /**
     * Tampilkan halaman publik organisasi (F-09, ARCHITECTURE §10.1).
     *
     * Menampilkan profil organisasi, tautan Instagram, email kontak,
     * serta tab acara mendatang dan arsip acara.
     * Organisasi yang berstatus suspended mengembalikan 404.
     */
    public function show(Request $request, Organization $organization): View
    {
        if ($organization->isSuspended()) {
            abort(404);
        }

        $organization->load(['faculty', 'studyProgram']);

        $now = now();

        $upcomingEvents = $organization->events()
            ->visible()
            ->activeOrUpcoming()
            ->with(['organization', 'category'])
            ->withCount(['registrations as registrations_count' => fn ($query) => $query->active()])
            ->availableFirst()
            ->orderByClosest()
            ->get();

        $pastEvents = $organization->events()
            ->visible()
            ->where(function ($query) use ($now): void {
                $query->where('end_at', '<', $now)
                    ->orWhere(function ($sub) use ($now): void {
                        $sub->whereNull('end_at')->where('start_at', '<', $now);
                    });
            })
            ->with(['organization', 'category'])
            ->withCount(['registrations as registrations_count' => fn ($query) => $query->active()])
            ->orderByDesc('start_at')
            ->get();

        $logoUrl = $organization->logo_path
            ? Storage::disk('public')->url($organization->logo_path)
            : null;

        return view('organizations.show', [
            'organization' => $organization,
            'upcomingEvents' => $upcomingEvents,
            'pastEvents' => $pastEvents,
            'logoUrl' => $logoUrl,
            'jsonLd' => $this->jsonLd($organization, $logoUrl),
        ]);
    }

    /**
     * Data terstruktur Schema.org/Organization untuk mesin pencari (F-09).
     *
     * @return array<string, mixed>
     */
    private function jsonLd(Organization $organization, ?string $logoUrl): array
    {
        $sameAs = [];
        if ($organization->instagram) {
            $sameAs[] = 'https://instagram.com/'.$organization->instagram;
        }

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Organization',
            'name' => $organization->name,
            'description' => $organization->description,
            'url' => route('organizations.show', $organization),
            'logo' => $logoUrl,
            'email' => $organization->contact_email,
            'sameAs' => $sameAs !== [] ? $sameAs : null,
        ]);
    }
}
