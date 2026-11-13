<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Sumber tunggal daftar tiket peserta per tab.
 *
 * Dipakai BERSAMA oleh halaman web (`TicketController`) dan API mobile, supaya
 * tab "akan datang / menunggu / selesai / dibatalkan" tidak pernah berbeda
 * isinya antara kedua permukaan.
 */
final class TicketFeed
{
    /**
     * Nama tab versi web (URL) — dipakai `?tab=` di halaman /tiket.
     */
    public const TABS = ['akan-datang', 'menunggu', 'selesai', 'dibatalkan'];

    /**
     * Padanan tab versi aplikasi mobile (`?tab=` di GET /api/v1/tickets).
     *
     * @var array<string, string>
     */
    public const APP_TABS = [
        'upcoming' => 'akan-datang',
        'pending' => 'menunggu',
        'completed' => 'selesai',
        'cancelled' => 'dibatalkan',
    ];

    /**
     * Terjemahkan tab aplikasi ke tab web; nilai tak dikenal jatuh ke default.
     */
    public function normalizeTab(?string $tab): string
    {
        if ($tab === null || $tab === '') {
            return self::TABS[0];
        }

        $mapped = self::APP_TABS[$tab] ?? $tab;

        return in_array($mapped, self::TABS, true) ? $mapped : self::TABS[0];
    }

    /**
     * @return Builder<Registration>
     */
    public function queryFor(User $user, string $tab): Builder
    {
        return match ($tab) {
            'menunggu' => $this->base($user)
                ->awaitingVerification()
                ->orderByDesc('registrations.created_at'),
            'selesai' => $this->base($user)
                ->forFinishedEvents()
                ->orderByDesc($this->eventSort('end_at')),
            'dibatalkan' => $this->base($user)
                ->cancelledOrRejected()
                ->orderByDesc('registrations.updated_at'),
            default => $this->base($user)
                ->forUpcomingEvents()
                ->orderBy($this->eventSort('start_at')),
        };
    }

    /**
     * Jumlah tiket per tab (badge di tab bar web & aplikasi).
     *
     * @return array<string, int>
     */
    public function counts(User $user): array
    {
        $statusCounts = Registration::query()
            ->whereBelongsTo($user)
            ->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $revisionCount = (int) ($statusCounts[RegistrationStatus::NeedsRevision->value] ?? 0);

        return [
            'akan-datang' => $this->queryFor($user, 'akan-datang')->count(),
            'menunggu' => (int) ($statusCounts[RegistrationStatus::PendingVerification->value] ?? 0) + $revisionCount,
            'selesai' => $this->queryFor($user, 'selesai')->count(),
            'dibatalkan' => (int) ($statusCounts[RegistrationStatus::Cancelled->value] ?? 0)
                + (int) ($statusCounts[RegistrationStatus::Rejected->value] ?? 0),
            'revision' => $revisionCount,
        ];
    }

    /**
     * @return Builder<Registration>
     */
    private function base(User $user): Builder
    {
        return Registration::query()
            ->whereBelongsTo($user)
            ->with(['event.organization', 'event.category']);
    }

    /**
     * Subquery untuk mengurutkan berdasarkan kolom event tanpa join.
     *
     * @return Builder<Event>
     */
    private function eventSort(string $column): Builder
    {
        return Event::query()
            ->select($column)
            ->whereColumn('events.id', 'registrations.event_id');
    }
}
