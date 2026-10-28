<?php

namespace App\Http\Controllers\Public;

use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Enums\Role;
use App\Models\Event;
use App\Models\User;
use App\Support\EligibilitySummary;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Detail event (F-17, docs/04-DESIGN.md §6.2).
 *
 * Panel CTA masih versi statis sesuai rencana sub-step 3.3b; state lengkap
 * (11 state) dihitung RegistrationGate pada sub-step 7.5.
 */
class EventController
{
    public function show(Request $request, Event $event): View
    {
        $event->load(['organization.faculty', 'category', 'faculties', 'studyPrograms'])
            ->loadCount(['registrations as registrations_count' => fn ($query) => $query->active()]);

        $this->ensureVisible($event, $request->user());

        return view('events.show', [
            'event' => $event,
            'eligibility' => EligibilitySummary::for($event),
            'remaining' => $this->remainingSeats($event),
            'cta' => $this->callToAction($event),
            'managesEvent' => $request->user() !== null && $this->manages($event, $request->user()),
            'jsonLd' => $this->jsonLd($event),
            'posterUrl' => $event->poster_path
                ? Storage::disk('public')->url($event->poster_path)
                : null,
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
     * @return array{label: string, href: string|null, disabled: bool, message: string|null}
     */
    private function callToAction(Event $event): array
    {
        $remaining = $this->remainingSeats($event);

        if ($event->status !== EventStatus::Published || $event->hidden_at !== null) {
            return $this->disabledCta('Belum dibuka', 'Acara ini belum dibuka untuk pendaftaran.');
        }

        if ($event->hasEnded()) {
            return $this->disabledCta('Acara selesai', 'Pendaftaran ditutup karena acara sudah berakhir.');
        }

        if ($remaining === 0) {
            return $this->disabledCta('Kuota penuh', 'Semua slot sudah terisi. Coba acara lain yang masih tersedia.');
        }

        $opensAt = $event->registrationOpensAt();

        if ($opensAt !== null && now()->lessThan($opensAt)) {
            return $this->disabledCta(
                'Dibuka '.$opensAt->translatedFormat('j M'),
                'Pendaftaran dibuka '.$opensAt->translatedFormat('j M Y, H.i').' WIB.',
            );
        }

        $closesAt = $event->registrationClosesAt();

        if ($closesAt !== null && now()->greaterThanOrEqualTo($closesAt)) {
            return $this->disabledCta('Pendaftaran ditutup', 'Pendaftaran ditutup '.$closesAt->translatedFormat('j M Y, H.i').' WIB.');
        }

        return [
            'label' => $event->is_paid ? 'Daftar & bayar' : 'Daftar gratis',
            'href' => url('/e/'.$event->slug.'/daftar'),
            'disabled' => false,
            'message' => null,
        ];
    }

    /**
     * @return array{label: string, href: null, disabled: bool, message: string}
     */
    private function disabledCta(string $label, string $message): array
    {
        return ['label' => $label, 'href' => null, 'disabled' => true, 'message' => $message];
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
