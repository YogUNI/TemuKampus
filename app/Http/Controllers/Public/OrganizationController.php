<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OrganizationController extends Controller
{
    /**
     * Daftar organisasi kampus untuk menu "Organisasi" di navigasi utama.
     */
    public function index(Request $request): View
    {
        $organizations = Organization::query()
            ->active()
            ->with('faculty')
            ->withCount([
                'events as upcoming_events_count' => fn ($query) => $query->visible()->activeOrUpcoming(),
            ])
            ->orderBy('name')
            ->get();

        return view('organizations.index', [
            'organizations' => $organizations,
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
