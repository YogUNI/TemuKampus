<?php

namespace App\Notifications;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App\Notifications\Concerns\HasAppPayload;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi M12: Event disembunyikan sementara oleh Superadmin (F-30, BR-15, docs/07 §4).
 *
 * Dikirim kepada owner organisasi penyelenggara saat event disembunyikan dari katalog publik.
 */
class EventHiddenNotification extends Notification implements ShouldQueue
{
    use Queueable;
    use HasAppPayload;

    public function __construct(
        public Event $event,
        public string $reason,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return $this->appChannels();
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return $this->appPayload(
            title: 'Acara disembunyikan',
            message: $this->reason !== ''
                ? $this->reason
                : $this->event->title.' untuk sementara disembunyikan dari katalog.',
            category: 'event',
            icon: 'eye-off',
            action: null,
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = (string) ($notifiable->name ?? 'Penyelenggara');
        $eventTitle = $this->event->title;

        return (new MailMessage)
            ->subject("Event {$eventTitle} disembunyikan sementara")
            ->greeting("Halo {$name},")
            ->line("Kami memberitahukan bahwa acara **{$eventTitle}** saat ini telah disembunyikan dari katalog publik oleh Superadmin TemuKampus (BR-15).")
            ->line("**Alasan penyembunyian:** {$this->reason}")
            ->line('Selama disembunyikan, pendaftaran baru ditutup dan halaman publik acara tidak dapat diakses umum. Anda tetap dapat meninjau pratinjau acara melalui panel panitia.')
            ->line('Jika Anda merasa ada kekeliruan atau ingin mengajukan peninjauan kembali, silakan hubungi tim administrator kampus.')
            ->action('Pratinjau Acara', route('organizer.events.preview', $this->event))
            ->line('Email ini dikirim kepada pemilik organisasi penyelenggara di TemuKampus.');
    }
}
