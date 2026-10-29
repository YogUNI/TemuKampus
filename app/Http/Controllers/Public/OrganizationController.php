<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Organization;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OrganizationController extends Controller
{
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
            ->where(function ($query) use ($now): void {
                $query->where('end_at', '>=', $now)
                    ->orWhere(function ($sub) use ($now): void {
                        $sub->whereNull('end_at')->where('start_at', '>=', $now);
                    });
            })
            ->with(['organization', 'category'])
            ->withCount(['registrations as registrations_count' => fn ($query) => $query->active()])
            ->orderBy('start_at')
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

        return view('organizations.show', [
            'organization' => $organization,
            'upcomingEvents' => $upcomingEvents,
            'pastEvents' => $pastEvents,
        ]);
    }
}
