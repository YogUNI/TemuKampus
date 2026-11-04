<?php

namespace App\Http\Controllers\Panitia;

use App\Enums\EventStatus;
use App\Enums\OrganizationStatus;
use App\Enums\RegistrationStatus;
use App\Enums\Role;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class DashboardController
{
    /**
     * Tampilkan ringkasan dashboard panitia untuk organisasi aktif (F-24).
     */
    public function __invoke(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->isActive() || ! in_array($user->role, [Role::Admin, Role::Superadmin], true)) {
            abort(403);
        }

        $organization = $user->activeOrganization();

        if (! $organization instanceof Organization) {
            return view('panitia.events.no-organization');
        }

        $eventIds = $organization->events()->pluck('id');

        $activeEventsCount = $organization->events()
            ->where('status', EventStatus::Published)
            ->where('end_at', '>=', now())
            ->count();

        // "Event terbit" di kartu metrik: semua acara tayang, termasuk yang sudah lewat.
        $publishedEventsCount = $organization->events()
            ->where('status', EventStatus::Published)
            ->count();

        $totalRegistrationsCount = Registration::query()
            ->whereIn('event_id', $eventIds)
            ->active()
            ->count();

        $pendingVerificationCount = Registration::query()
            ->whereIn('event_id', $eventIds)
            ->whereIn('status', [
                RegistrationStatus::PendingVerification,
                RegistrationStatus::NeedsRevision,
            ])
            ->count();

        $confirmedRegistrationsCount = Registration::query()
            ->whereIn('event_id', $eventIds)
            ->where('status', RegistrationStatus::Confirmed)
            ->count();

        $totalVerifiedAmount = (int) Registration::query()
            ->whereIn('event_id', $eventIds)
            ->where('status', RegistrationStatus::Confirmed)
            ->sum('amount_due');

        $totalEventsCount = $organization->events()->count();

        $recentEvents = $organization->events()
            ->with(['category', 'organization'])
            ->withCount([
                'registrations as active_registrations_count' => fn ($q) => $q->active(),
                'registrations as pending_verification_count' => fn ($q) => $q->whereIn('status', [
                    RegistrationStatus::PendingVerification,
                    RegistrationStatus::NeedsRevision,
                ]),
            ])
            ->latest('created_at')
            ->take(5)
            ->get();

        // Badge sidebar "Verifikasi": pakai data yang sudah dimuat (0 query tambahan).
        $queueEvent = $recentEvents->first(fn ($event) => (int) $event->getAttribute('pending_verification_count') > 0);

        $userOrganizations = $user->organizations()
            ->where('organizations.status', OrganizationStatus::Active)
            ->orderBy('name')
            ->get();

        return view('panitia.dashboard', [
            'organization' => $organization,
            'activeEventsCount' => $activeEventsCount,
            'publishedEventsCount' => $publishedEventsCount,
            'totalRegistrationsCount' => $totalRegistrationsCount,
            'pendingVerificationCount' => $pendingVerificationCount,
            'confirmedRegistrationsCount' => $confirmedRegistrationsCount,
            'totalVerifiedAmount' => $totalVerifiedAmount,
            'totalEventsCount' => $totalEventsCount,
            'recentEvents' => $recentEvents,
            'panelPendingVerifications' => $pendingVerificationCount,
            'panelVerificationHref' => $queueEvent instanceof Event
                ? route('organizer.verification.index', $queueEvent)
                : route('organizer.events.index'),
            'userOrganizations' => $userOrganizations,
        ]);
    }
}
