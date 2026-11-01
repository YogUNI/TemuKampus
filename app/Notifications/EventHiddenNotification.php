<?php

namespace App\Notifications;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi M12: Event disembunyikan sementara oleh Superadmin (F-30, BR-15, docs/07 §4).
 *
 * Dikirim kepada owner organisasi penyelenggara saat event disembunyikan dari katalog publik.
 */
class EventHiddenNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Event $event,
        public string $reason,
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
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
