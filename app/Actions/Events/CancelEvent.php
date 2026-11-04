<?php

namespace App\Actions\Events;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;
use App\Notifications\EventCancelledNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancelEvent
{
    /**
     * Batalkan acara dan kirim notifikasi email ke seluruh peserta aktif (F-14, BR-15).
     *
     * @throws ValidationException
     */
    public function handle(User $user, Event $event, string $reason): Event
    {
        $trimmedReason = trim($reason);
        $reasonLength = mb_strlen($trimmedReason);

        if ($reasonLength < 10 || $reasonLength > 500) {
            throw ValidationException::withMessages([
                'cancellation_reason' => 'Alasan pembatalan wajib diisi antara 10 hingga 500 karakter.',
            ]);
        }

        if ($event->status === EventStatus::Cancelled) {
            throw ValidationException::withMessages([
                'event' => 'Acara ini sudah dibatalkan sebelumnya.',
            ]);
        }

        $lockedEvent = DB::transaction(function () use ($user, $event, $trimmedReason): Event {
            /** @var Event $lockedEvent */
            $lockedEvent = Event::query()->lockForUpdate()->findOrFail($event->id);

            $lockedEvent->status = EventStatus::Cancelled;
            $lockedEvent->cancellation_reason = $trimmedReason;
            $lockedEvent->cancelled_at = now();
            $lockedEvent->cancelled_by = $user->id;
            $lockedEvent->save();

            return $lockedEvent;
        });

        // Notifikasi DILUAR transaksi: kalau transaksi di-rollback, email tidak
        // pernah terkirim; kalau sukses, worker tidak membaca data setengah jalan.
        $activeRegistrations = $lockedEvent->registrations()
            ->active()
            ->with(['user', 'event.organization'])
            ->get();

        foreach ($activeRegistrations as $registration) {
            if ($registration->user) {
                $registration->user->notify(new EventCancelledNotification($lockedEvent, $trimmedReason));
            }
        }

        return $lockedEvent;
    }
}
