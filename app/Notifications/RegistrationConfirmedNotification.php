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
 * Notifikasi M4: Pendaftaran terkonfirmasi untuk event gratis atau setelah disetujui (docs/07 §4, BR-13, F-20).
 *
 * Satu-satunya email yang memuat link grup WhatsApp atau URL meeting online.
 */
class RegistrationConfirmedNotification extends Notification implements ShouldQueue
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
            title: 'Pendaftaran terkonfirmasi',
            message: 'Kamu terdaftar di '.$this->event->title.'. Kode tiket '.$ticketCode.'.',
            category: 'registration',
            icon: 'ticket',
            action: ['label' => 'Lihat tiket', 'route' => '/tickets/'.$ticketCode],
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

        $dateFormatted = $this->event->start_at
            ? $this->event->start_at->locale('id')->isoFormat('dddd, D MMMM Y, HH:mm [WIB]')
            : 'Menyusul';
        $location = $this->event->isOnline() ? 'Online' : (string) ($this->event->location_name ?? 'Kampus UMB');

        $mail = (new MailMessage)
            ->subject("Kamu terdaftar di {$eventTitle}")
            ->greeting("Halo {$name},")
            ->line("Selamat! Pendaftaranmu untuk acara **{$eventTitle}** yang diselenggarakan oleh **{$orgName}** telah **terkonfirmasi**.")
            ->line("**Kode Tiket:** `{$ticketCode}`")
            ->line("**Waktu:** {$dateFormatted}")
            ->line("**Lokasi:** {$location}");

        // BR-13: Link grup WhatsApp dan tautan meeting hanya dikirim ke peserta terkonfirmasi
        if (! empty($this->event->wa_group_link)) {
            $mail->line("**Tautan Grup WhatsApp:** {$this->event->wa_group_link}");
        }

        if ($this->event->isOnline() && ! empty($this->event->online_url)) {
            $mail->line("**Tautan Pertemuan Online:** {$this->event->online_url}");
        }

        if (Route::has('events.calendar') && ! empty($this->event->slug)) {
            $calendarUrl = route('events.calendar', $this->event->slug);
            $mail->line("[Tambah ke Kalender (ICS)]({$calendarUrl})");
        }

        $mail->action('Lihat tiket', $ticketUrl)
            ->line('Simpan tiket ini untuk proses registrasi di lokasi atau kehadiran online.')
            ->line('Email ini dikirim karena kamu memakai TemuKampus. Butuh bantuan? Hubungi admin@temukampus.test.');

        if (! empty($this->event->organization->contact_email)) {
            $mail->replyTo($this->event->organization->contact_email, $orgName);
        }

        return $mail;
    }
}
