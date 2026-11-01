<?php

namespace App\Actions\Events;

use App\Models\Event;
use App\Models\ModerationLog;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Menampilkan kembali acara yang disembunyikan oleh Superadmin (F-30, BR-15).
 */
class UnhideEvent
{
    /**
     * Tampilkan kembali acara.
     *
     * @throws DomainException
     */
    public function handle(Event $event, User $actor): Event
    {
        return DB::transaction(function () use ($event, $actor): Event {
            /** @var Event $locked */
            $locked = Event::query()
                ->whereKey($event->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->hidden_at === null) {
                throw new DomainException('Acara ini tidak dalam status tersembunyi.');
            }

            $locked->forceFill([
                'hidden_at' => null,
                'hidden_by' => null,
                'hidden_reason' => null,
            ]);
            $locked->save();

            // Catat ke ModerationLog
            ModerationLog::create([
                'actor_id' => $actor->id,
                'action' => 'event.unhide',
                'target_type' => 'event',
                'target_id' => $locked->id,
                'reason' => 'Ditampilkan kembali oleh Superadmin',
                'meta' => [
                    'event_title' => $locked->title,
                    'organization_id' => $locked->organization_id,
                ],
            ]);

            return $locked;
        });
    }
}
