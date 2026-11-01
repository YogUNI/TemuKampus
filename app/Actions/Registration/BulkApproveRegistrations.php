<?php

namespace App\Actions\Registration;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Persetujuan massal (bulk approve) verifikasi pendaftaran acara (F-26 v1.5, Step 9.8).
 */
class BulkApproveRegistrations
{
    public function __construct(
        protected ApproveRegistration $approveAction
    ) {}

    /**
     * Setujui pendaftaran terpilih secara massal dalam transaksi database.
     *
     * @param  array<int, int|string>  $registrationIds
     * @return array{approved_count: int, skipped_count: int}
     */
    public function handle(Event $event, array $registrationIds, User $actor): array
    {
        if (empty($registrationIds)) {
            return ['approved_count' => 0, 'skipped_count' => 0];
        }

        return DB::transaction(function () use ($event, $registrationIds, $actor): array {
            $registrations = Registration::query()
                ->where('event_id', $event->id)
                ->whereIn('id', $registrationIds)
                ->lockForUpdate()
                ->get();

            $approvedCount = 0;
            $skippedCount = 0;

            foreach ($registrations as $registration) {
                if ($registration->status !== RegistrationStatus::PendingVerification) {
                    $skippedCount++;

                    continue;
                }

                $this->approveAction->handle($registration, $actor);
                $approvedCount++;
            }

            return [
                'approved_count' => $approvedCount,
                'skipped_count' => $skippedCount,
            ];
        });
    }
}
