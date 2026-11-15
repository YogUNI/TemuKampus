<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\PushNotifier;
use Illuminate\Notifications\Events\NotificationSent;

/**
 * Teruskan notifikasi in-app ke HP lewat push (FCM).
 *
 * Dipicu setelah channel `database` menyimpan notifikasi, jadi isi push selalu
 * sama dengan yang tampil di lonceng aplikasi. Tanpa kredensial FCM, listener
 * ini tidak melakukan apa-apa (lihat `PushNotifier::configured()`).
 */
class SendPushForDatabaseNotification
{
    public function __construct(private readonly PushNotifier $push) {}

    public function handle(NotificationSent $event): void
    {
        if ($event->channel !== 'database') {
            return;
        }

        if (! $event->notifiable instanceof User) {
            return;
        }

        $data = method_exists($event->notification, 'toArray')
            ? $event->notification->toArray($event->notifiable)
            : [];

        if (! is_array($data) || empty($data['title'])) {
            return;
        }

        $this->push->send($event->notifiable, $data);
    }
}
