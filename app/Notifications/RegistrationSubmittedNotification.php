<?php

namespace App\Notifications;

use App\Models\Event;
use App\Models\Registration;
use App\Support\Rupiah;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use App\Notifications\Concerns\HasAppPayload;
use Illuminate\Support\Facades\Route;

/**
 * Notifikasi M3: Pendaftaran terkirim untuk event berbayar (docs/07 §4, F-19).
 *
 * Dikirim ke peserta setelah pendaftaran berbayar berhasil dibuat dan menunggu verifikasi panitia.
 */
class RegistrationSubmittedNotification extends Notification implements ShouldQueue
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
        $ticketCode = $this->registration->ticket_code;

        return $this->appPayload(
            title: 'Pendaftaran diterima',
            message: 'Pendaftaranmu di '.$this->event->title.' sedang menunggu verifikasi panitia.',
            category: 'registration',
            icon: 'clock',
            action: ['label' => 'Lihat tiket', 'route' => '/tickets/'.$ticketCode],
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = (string) ($notifiable->name ?? 'Peserta');
        $eventTitle = $this->event->title;
        $orgName = $this->event->organization->name;
        $amountFormatted = Rupiah::format($this->registration->amount_due);
        $ticketCode = $this->registration->ticket_code;

        $ticketUrl = Route::has('tickets.show')
            ? route('tickets.show', ['code' => $ticketCode])
            : url("/tiket/{$ticketCode}");

        $mail = (new MailMessage)
            ->subject("Pendaftaran {$eventTitle} diterima")
            ->greeting("Halo {$name},")
            ->line("Pendaftaranmu untuk acara **{$eventTitle}** yang diselenggarakan oleh **{$orgName}** telah kami terima.")
            ->line("**Kode Tiket:** `{$ticketCode}`")
            ->line("**Nominal Transfer:** {$amountFormatted}")
            ->line('**Status:** Menunggu verifikasi')
            ->line('Bukti pembayaranmu sedang ditinjau oleh panitia. Biasanya verifikasi selesai dalam 1×24 jam.')
            ->action('Lihat tiket', $ticketUrl)
            ->line('Email ini dikirim karena kamu memakai TemuKampus. Butuh bantuan? Hubungi admin@temukampus.test.');

        if (! empty($this->event->organization->contact_email)) {
            $mail->replyTo($this->event->organization->contact_email, $orgName);
        }

        return $mail;
    }
}
