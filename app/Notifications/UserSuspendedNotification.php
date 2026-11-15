<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App\Notifications\Concerns\HasAppPayload;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi M13 — Akun ditangguhkan oleh Superadmin (docs/07-MESSAGES-AND-EMAILS.md §4).
 */
class UserSuspendedNotification extends Notification implements ShouldQueue
{
    use Queueable;
    use HasAppPayload;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public readonly string $reason
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $this->appChannels();
    }

    /**
     * Get the mail representation of the notification.
     */
    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->appPayload(
            title: 'Akun ditangguhkan',
            message: $this->reason !== ''
                ? $this->reason
                : 'Akunmu ditangguhkan sementara oleh admin kampus.',
            category: 'account',
            icon: 'lock',
            action: null,
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Akun TemuKampus ditangguhkan')
            ->greeting('Halo, '.$notifiable->name)
            ->line('Akun TemuKampus Anda telah ditangguhkan sementara oleh tim Superadmin.')
            ->line('Alasan penangguhan:')
            ->line('"'.$this->reason.'"')
            ->line('Selama status penangguhan aktif, Anda tidak dapat masuk ke sistem atau melakukan pendaftaran acara.')
            ->line('Jika Anda merasa hal ini adalah kekeliruan atau ingin mengajukan banding, silakan hubungi tim pengelola TemuKampus.')
            ->salutation('Salam hormat,'."\n".'Tim Pengelola TemuKampus');
    }
}
