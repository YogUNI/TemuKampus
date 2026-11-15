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
 * Notifikasi M5: Permintaan revisi bukti transfer peserta (docs/07 §4, F-23, F-26).
 *
 * Dikirimkan ke peserta ketika panitia meminta bukti pembayaran baru.
 */
class RegistrationRevisionRequestedNotification extends Notification implements ShouldQueue
{
    use Queueable;
    use HasAppPayload;

    public function __construct(
        public Registration $registration,
        public Event $event,
        public string $reviewNote,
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
        $ticketCode = $this->registration->ticket_code;

        return $this->appPayload(
            title: 'Bukti bayar perlu revisi',
            message: $this->reviewNote !== ''
                ? $this->reviewNote
                : 'Panitia meminta kamu mengunggah ulang bukti transfer untuk '.$this->event->title.'.',
            category: 'registration',
            icon: 'alert',
            action: ['label' => 'Unggah ulang', 'route' => '/tickets/'.$ticketCode],
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = (string) ($notifiable->name ?? 'Peserta');
        $eventTitle = $this->event->title;
        $orgName = $this->event->organization->name;
        $ticketCode = $this->registration->ticket_code;

        $ticketUrl = Route::has('tickets.show')
            ? route('tickets.show', ['code' => $ticketCode])
            : url("/tiket/{$ticketCode}");

        $mail = (new MailMessage)
            ->subject("Bukti bayar {$eventTitle} perlu diperbaiki")
            ->greeting("Halo {$name},")
            ->line("Panitia acara **{$eventTitle}** yang diselenggarakan oleh **{$orgName}** telah memeriksa berkas bukti pembayaranmu dan memerlukan perbaikan.")
            ->line('**Catatan dari Panitia:**')
            ->line("> {$this->reviewNote}")
            ->line('Silakan unggah ulang bukti transfer yang jelas dan sesuai dengan nominal tagihan agar pendaftaranmu dapat segera diverifikasi.')
            ->action('Kirim bukti baru', $ticketUrl)
            ->line('Email ini dikirim karena kamu memakai TemuKampus. Butuh bantuan? Hubungi admin@temukampus.test.');

        if (! empty($this->event->organization->contact_email)) {
            $mail->replyTo($this->event->organization->contact_email, $orgName);
        }

        return $mail;
    }
}
