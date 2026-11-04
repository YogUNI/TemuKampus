<?php

namespace App\Http\Controllers\Public;

use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Enums\Role;
use App\Models\Event;
use App\Models\User;
use App\Services\RegistrationGate;
use App\Support\EligibilitySummary;
use App\Support\IcsBuilder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

/**
 * Katalog dan detail event publik (F-16, F-17, docs/04-DESIGN.md §6.2).
 */
class EventController
{
    /**
     * Katalog acara kampus dengan pencarian dan filter (F-16, Livewire 7.8).
     */
    public function index(Request $request): View
    {
        $page = (int) $request->query('page', 1);

        $hasActiveFilter = false;
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) >= 2) {
            $hasActiveFilter = true;
        }

        foreach (['kategori', 'waktu', 'harga', 'skp', 'format', 'org', 'cocok', 'arsip'] as $param) {
            $val = $request->query($param);
            if (is_string($val) && $val !== '') {
                $hasActiveFilter = true;
                break;
            }
        }

        if ($request->query('urut') === 'terbaru') {
            $hasActiveFilter = true;
        }

        $noIndex = $hasActiveFilter || $page > 1;

        return view('events.index', [
            'noIndex' => $noIndex,
        ]);
    }

    public function show(Request $request, Event $event, RegistrationGate $gate): View
    {
        $user = $request->user();
        if ($user !== null) {
            $user->loadMissing('studyProgram.faculty');
        }

        $event->load(['organization.faculty', 'category', 'faculties', 'studyPrograms'])
            ->loadCount(['registrations as registrations_count' => fn ($query) => $query->active()]);

        $this->ensureVisible($event, $user);

        $gateResult = $gate->check($event, $user);

        return view('events.show', [
            'event' => $event,
            'gate' => $gateResult,
            'eligibility' => EligibilitySummary::for($event),
            'remaining' => $this->remainingSeats($event),
            'cta' => [
                'label' => $gateResult->label ?? ($event->is_paid ? 'Daftar & bayar' : 'Daftar'),
                'href' => $gateResult->actionUrl,
                'disabled' => ! $gateResult->canRegister && $gateResult->actionUrl === null,
                'message' => $gateResult->message,
            ],
            'managesEvent' => $user !== null && $this->manages($event, $user),
            'jsonLd' => $this->jsonLd($event),
            'posterUrl' => $event->poster_path
                ? Storage::disk('public')->url($event->poster_path)
                : null,
        ]);
    }

    /**
     * Unduh berkas kalender iCalendar (.ics) untuk acara (F-18).
     */
    public function calendar(Request $request, Event $event): Response
    {
        $this->ensureVisible($event, $request->user());

        $ics = IcsBuilder::fromEvent($event);

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="'.$event->slug.'.ics"',
        ]);
    }

    /**
     * Draft & hidden hanya untuk pengelola/superadmin; cancelled tanpa pendaftar
     * juga tidak boleh dibuka publik. Policy penuh menyusul di Fase 5.
     */
    private function ensureVisible(Event $event, ?User $user): void
    {
        if ($user !== null && $this->manages($event, $user)) {
            return;
        }

        if ($event->status === EventStatus::Draft || $event->hidden_at !== null) {
            abort(404);
        }

        // Organisasi ditangguhkan: detail acaranya tidak dibuka ke publik (FR-SA-005)
        if ($event->organization->isSuspended()) {
            abort(404);
        }

        if ($event->status === EventStatus::Cancelled && $event->registrations()->active()->doesntExist()) {
            abort(404);
        }
    }

    private function manages(Event $event, User $user): bool
    {
        if ($user->role === Role::Superadmin) {
            return true;
        }

        return $user->organizations()->where('organizations.id', $event->organization_id)->exists();
    }

    private function remainingSeats(Event $event): ?int
    {
        if ($event->quota === null) {
            return null;
        }

        return max(0, $event->quota - $event->registrations_count);
    }

    /**
     * Data terstruktur JSON-LD (schema.org/Event) untuk mesin pencari.
     *
     * @return array<string, mixed>
     */
    private function jsonLd(Event $event): array
    {
        $remaining = $this->remainingSeats($event);

        $location = $event->format === EventFormat::Offline
            ? [
                '@type' => 'Place',
                'name' => $event->location_name,
                'address' => $event->location_address,
            ]
            : [
                '@type' => 'VirtualLocation',
                'url' => route('events.show', $event->slug),
            ];

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Event',
            'name' => $event->title,
            'description' => $event->summary,
            'startDate' => $event->start_at?->toIso8601String(),
            'endDate' => $event->end_at?->toIso8601String(),
            'eventStatus' => $event->status === EventStatus::Cancelled
                ? 'https://schema.org/EventCancelled'
                : 'https://schema.org/EventScheduled',
            'eventAttendanceMode' => match ($event->format) {
                EventFormat::Offline => 'https://schema.org/OfflineEventAttendanceMode',
                EventFormat::Online => 'https://schema.org/OnlineEventAttendanceMode',
                EventFormat::Hybrid => 'https://schema.org/MixedEventAttendanceMode',
            },
            'location' => $location,
            'organizer' => [
                '@type' => 'Organization',
                'name' => $event->organization->name,
            ],
            'offers' => array_filter([
                '@type' => 'Offer',
                'price' => $event->is_paid ? $event->price : 0,
                'priceCurrency' => 'IDR',
                'url' => route('events.show', $event->slug),
                'availability' => $remaining === 0
                    ? 'https://schema.org/SoldOut'
                    : 'https://schema.org/InStock',
                'validFrom' => $event->published_at?->toIso8601String(),
            ]),
            'url' => route('events.show', $event->slug),
        ]);
    }
}
