<?php

namespace App\Actions\Events;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class UnpublishEvent
{
    /**
     * Kembalikan acara dari published ke draf (BR-28, F-14).
     *
     * Hanya diizinkan bila jumlah pendaftaran aktif (pending_verification +
     * needs_revision + confirmed) bernilai 0.
     *
     * @throws ValidationException
     */
    public function handle(User $user, Event $event): Event
    {
        if ($event->status !== EventStatus::Published) {
            throw ValidationException::withMessages([
                'event' => 'Hanya acara yang sedang terbit yang dapat dibatalkan publikasinya.',
            ]);
        }

        return DB::transaction(function () use ($event): Event {
            /** @var Event $lockedEvent */
            $lockedEvent = Event::query()->lockForUpdate()->findOrFail($event->id);

            // BR-28: Batal publikasi dilarang jika sudah ada pendaftaran aktif
            $activeCount = $lockedEvent->registrations()->active()->count();
            if ($activeCount > 0) {
                throw ValidationException::withMessages([
                    'event' => "Acara tidak dapat dikembalikan ke draf karena sudah memiliki {$activeCount} pendaftaran aktif (BR-28). Gunakan opsi batalkan acara jika acara batal diadakan.",
                ]);
            }

            $lockedEvent->status = EventStatus::Draft;
            $lockedEvent->save();

            return $lockedEvent;
        });
    }
}
