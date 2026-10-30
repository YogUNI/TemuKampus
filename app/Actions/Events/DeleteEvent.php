<?php

namespace App\Actions\Events;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class DeleteEvent
{
    /**
     * Hapus acara draf tanpa pendaftaran (F-14, FR-EVT-008).
     *
     * Berkas fisik poster dan QRIS pada disk publik ikut dibersihkan.
     *
     * @throws ValidationException
     */
    public function handle(User $user, Event $event): bool
    {
        if ($event->status !== EventStatus::Draft) {
            throw ValidationException::withMessages([
                'event' => 'Hanya acara berstatus draf yang boleh dihapus. Untuk acara terbit, gunakan pembatalan acara.',
            ]);
        }

        if ($event->registrations()->exists()) {
            throw ValidationException::withMessages([
                'event' => 'Acara yang telah memiliki data pendaftaran tidak boleh dihapus.',
            ]);
        }

        return DB::transaction(function () use ($event): bool {
            /** @var Event $lockedEvent */
            $lockedEvent = Event::query()->lockForUpdate()->findOrFail($event->id);

            // Bersihkan berkas poster dan variannya dari disk public jika ada
            if ($lockedEvent->poster_path) {
                $disk = Storage::disk('public');
                $disk->delete($lockedEvent->poster_path);
                $disk->delete((string) preg_replace('/\.webp$/i', '_800.webp', $lockedEvent->poster_path));
                $disk->delete((string) preg_replace('/\.webp$/i', '_1200.webp', $lockedEvent->poster_path));
            }

            // Bersihkan berkas QRIS jika ada
            if ($lockedEvent->payment_qris_path) {
                Storage::disk('public')->delete($lockedEvent->payment_qris_path);
            }

            // Lakukan soft-delete model
            return (bool) $lockedEvent->delete();
        });
    }
}
