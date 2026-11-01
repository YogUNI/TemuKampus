<?php

namespace App\Actions\Events;

use App\Enums\OrganizationRole;
use App\Models\Event;
use App\Models\ModerationLog;
use App\Models\User;
use App\Notifications\EventHiddenNotification;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Menyembunyikan acara dari katalog publik oleh Superadmin (F-30, BR-15).
 */
class HideEvent
{
    /**
     * Sembunyikan acara dengan alasan wajib (10-500 karakter).
     *
     * @throws DomainException
     */
    public function handle(Event $event, User $actor, string $reason): Event
    {
        return DB::transaction(function () use ($event, $actor, $reason): Event {
            /** @var Event $locked */
            $locked = Event::query()
                ->whereKey($event->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->hidden_at !== null) {
                throw new DomainException('Acara ini sudah dalam status tersembunyi.');
            }

            $locked->forceFill([
                'hidden_at' => now(),
                'hidden_by' => $actor->id,
                'hidden_reason' => $reason,
            ]);
            $locked->save();

            // Catat ke ModerationLog
            ModerationLog::create([
                'actor_id' => $actor->id,
                'action' => 'event.hide',
                'target_type' => 'event',
                'target_id' => $locked->id,
                'reason' => $reason,
                'meta' => [
                    'event_title' => $locked->title,
                    'organization_id' => $locked->organization_id,
                ],
            ]);

            // Kirim notifikasi M12 ke pemilik organisasi penyelenggara
            $owners = $locked->organization
                ->users()
                ->wherePivot('role', OrganizationRole::Owner->value)
                ->get();

            if ($owners->isEmpty()) {
                $owners = $locked->organization->users()->get();
            }

            foreach ($owners as $owner) {
                $owner->notify((new EventHiddenNotification($locked, $reason))->afterCommit());
            }

            return $locked;
        });
    }
}
