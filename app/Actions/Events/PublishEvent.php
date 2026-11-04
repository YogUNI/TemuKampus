<?php

namespace App\Actions\Events;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;
use App\Services\EventPublishValidator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PublishEvent
{
    public function __construct(
        protected EventPublishValidator $validator
    ) {}

    /**
     * Publikasikan acara (F-14, BR-15, BR-19, BR-21, BR-31).
     *
     * @throws ValidationException
     */
    public function handle(User $user, Event $event): Event
    {
        // BR-15: Event yang disembunyikan Superadmin tidak boleh dipublikasikan panitia
        if ($event->hidden_at !== null) {
            throw ValidationException::withMessages([
                'event' => 'Acara yang sedang disembunyikan oleh Superadmin tidak dapat dipublikasikan.',
            ]);
        }

        // BR-15: pembatalan permanent — event yang dibatalkan tidak boleh terbit lagi
        if ($event->status === EventStatus::Cancelled) {
            throw ValidationException::withMessages([
                'event' => 'Acara yang sudah dibatalkan tidak dapat dipublikasikan kembali.',
            ]);
        }

        if ($event->organization->isSuspended()) {
            throw ValidationException::withMessages([
                'event' => 'Organisasi ini sedang ditangguhkan sehingga tidak dapat mempublikasikan acara.',
            ]);
        }

        // Validasi kelengkapan data publikasi
        if (! $this->validator->passes($event)) {
            throw ValidationException::withMessages($this->validator->errors($event));
        }

        return DB::transaction(function () use ($event): Event {
            /** @var Event $lockedEvent */
            $lockedEvent = Event::query()->lockForUpdate()->findOrFail($event->id);

            $now = now();

            if ($lockedEvent->published_at === null) {
                $lockedEvent->published_at = $now;
            }

            // Default registration_open_at adalah saat acara diterbitkan (ARCHITECTURE Kamus Data)
            if ($lockedEvent->registration_open_at === null) {
                $lockedEvent->registration_open_at = $lockedEvent->published_at;
            }

            // Default registration_close_at adalah saat acara dimulai (ARCHITECTURE Kamus Data)
            if ($lockedEvent->registration_close_at === null) {
                $lockedEvent->registration_close_at = $lockedEvent->start_at;
            }

            $lockedEvent->status = EventStatus::Published;
            $lockedEvent->save();

            return $lockedEvent;
        });
    }
}
