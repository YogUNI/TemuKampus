<?php

namespace App\Notifications;

use App\Models\Organization;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App\Notifications\Concerns\HasAppPayload;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi penangguhan organisasi oleh Superadmin (Step 10.4).
 */
class OrganizationSuspendedNotification extends Notification implements ShouldQueue
{
    use Queueable;
    use HasAppPayload;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public readonly Organization $organization,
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
            title: 'Organisasi ditangguhkan',
            message: $this->reason !== ''
                ? $this->reason
                : 'Organisasi '.$this->organization->name.' ditangguhkan sementara.',
            category: 'organization',
            icon: 'building',
            action: null,
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Organisasi {$this->organization->name} ditangguhkan sementara")
            ->greeting('Halo, '.$notifiable->name)
            ->line("Organisasi **{$this->organization->name}** di TemuKampus telah ditangguhkan sementara oleh tim Superadmin.")
            ->line('Alasan penangguhan:')
            ->line('"'.$this->reason.'"')
            ->line('Selama status penangguhan aktif, halaman profil publik organisasi tidak dapat diakses (404) dan pembuatan acara baru dibekukan.')
            ->line('Jika Anda adalah pengurus resmi organisasi dan ingin mengajukan klarifikasi atau banding, silakan hubungi tim pengelola TemuKampus.')
            ->salutation('Salam hormat,'."\n".'Tim Pengelola TemuKampus');
    }
}
