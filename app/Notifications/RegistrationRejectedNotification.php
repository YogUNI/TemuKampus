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
 * Notifikasi M6: Penolakan pendaftaran peserta (docs/07 §4, F-26, BR-11).
 *
 * Dikirimkan ke peserta saat panitia menolak verifikasi pendaftaran.
 */
class RegistrationRejectedNotification extends Notification implements ShouldQueue
{
    use Queueable;
    use HasAppPayload;

    public function __construct(
        public Registration $registration,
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
            title: 'Pendaftaran ditolak',
            message: $this->reason !== ''
                ? $this->reason
                : 'Pendaftaranmu di '.$this->event->title.' ditolak panitia.',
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

        $ticketUrl = Route::has('tickets.show')
            ? route('tickets.show', ['code' => $ticketCode])
            : url("/tiket/{$ticketCode}");

        $mail = (new MailMessage)
            ->subject("Pendaftaran {$eventTitle} tidak dapat dilanjutkan")
            ->greeting("Halo {$name},")
            ->line("Mohon maaf, pendaftaranmu untuk acara **{$eventTitle}** yang diselenggarakan oleh **{$orgName}** belum dapat disetujui oleh panitia.")
            ->line('**Alasan Penolakan:**')
            ->line("> {$this->reason}")
            ->line('Harap dicatat bahwa status penolakan bersifat final untuk acara ini. Jika kamu merasa ada kekeliruan atau membutuhkan klarifikasi lebih lanjut mengenai bukti transfer, silakan hubungi panitia melalui kontak penyelenggara tertera.')
            ->action('Lihat tiket', $ticketUrl)
            ->line('Email ini dikirim karena kamu memakai TemuKampus. Butuh bantuan? Hubungi admin@temukampus.test.');

        if (! empty($this->event->organization->contact_email)) {
            $mail->replyTo($this->event->organization->contact_email, $orgName);
        }

        return $mail;
    }
}
