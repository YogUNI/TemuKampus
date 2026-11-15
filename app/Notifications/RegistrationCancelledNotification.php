<?php

namespace App\Notifications;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Notifications\Concerns\HasAppPayload;
use Illuminate\Support\Facades\Route;

/**
 * Notifikasi M7: Konfirmasi pembatalan pendaftaran peserta (docs/07 §4, F-22, BR-12).
 *
 * Dikirimkan ke peserta setelah pendaftarannya berhasil dibatalkan.
 */
class RegistrationCancelledNotification extends Notification implements ShouldQueue
{
    use Queueable;
    use HasAppPayload;

    public function __construct(
        public Registration $registration,
        public Event $event,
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
            title: 'Pendaftaran dibatalkan',
            message: 'Pendaftaranmu di '.$this->event->title.' telah dibatalkan.',
            category: 'registration',
            icon: 'cross',
            action: ['label' => 'Lihat acara', 'route' => '/events/'.$this->event->slug],
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = (string) ($notifiable->name ?? 'Peserta');
        $eventTitle = $this->event->title;
        $orgName = $this->event->organization->name;
        $ticketCode = $this->registration->ticket_code;

        $catalogUrl = Route::has('events.index')
            ? route('events.index')
            : url('/acara');

        $mail = (new MailMessage)
            ->subject("Pendaftaran {$eventTitle} dibatalkan")
            ->greeting("Halo {$name},")
            ->line("Pendaftaranmu untuk acara **{$eventTitle}** yang diselenggarakan oleh **{$orgName}** telah dibatalkan.")
            ->line("**Kode Tiket:** `{$ticketCode}`");

        if ($this->event->is_paid) {
            $mail->line('Karena acara ini berbayar, harap dicatat bahwa pembayaran tidak dikembalikan secara otomatis oleh sistem. Silakan hubungi panitia penyelenggara untuk proses pengembalian dana.');
        }

        $mail->line('Kuota tiketmu telah dilepaskan. Kamu masih bisa mendaftar lagi selama jendela pendaftaran masih dibuka.')
            ->action('Cari event lain', $catalogUrl)
            ->line('Email ini dikirim karena kamu memakai TemuKampus. Butuh bantuan? Hubungi admin@temukampus.test.');

        if (! empty($this->event->organization->contact_email)) {
            $mail->replyTo($this->event->organization->contact_email, $orgName);
        }

        return $mail;
    }
}
