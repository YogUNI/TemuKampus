<?php

namespace App\Notifications;

use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App\Notifications\Concerns\HasAppPayload;
use Illuminate\Notifications\Notification;

class EventCancelledNotification extends Notification implements ShouldQueue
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
            title: 'Acara dibatalkan',
            message: $this->reason !== ''
                ? $this->reason
                : $this->event->title.' dibatalkan penyelenggara.',
            category: 'event',
            icon: 'calendar',
            action: ['label' => 'Lihat acara', 'route' => '/events/'.$this->event->slug],
        );
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = (string) ($notifiable->name ?? 'Peserta');
        $eventTitle = $this->event->title;
        $orgName = $this->event->organization->name;

        $mail = (new MailMessage)
            ->subject("Acara {$eventTitle} dibatalkan")
            ->greeting("Halo {$name},")
            ->line("Kami memberitahukan bahwa acara **{$eventTitle}** yang diselenggarakan oleh **{$orgName}** telah dibatalkan.")
            ->line("**Alasan pembatalan:** {$this->reason}");

        if ($this->event->is_paid) {
            $contactInfo = [];
            if ($this->event->organization->contact_email) {
                $contactInfo[] = "email {$this->event->organization->contact_email}";
            }
            if ($this->event->organization->instagram) {
                $contactInfo[] = "Instagram @{$this->event->organization->instagram}";
            }
            $contacts = ! empty($contactInfo) ? implode(' atau ', $contactInfo) : 'kontak penyelenggara';

            $mail->line("**Pengembalian dana:** TemuKampus tidak memproses pengembalian dana secara otomatis. Panitia akan mengurus pengembalian dana peserta di luar sistem. Silakan hubungi panitia melalui {$contacts}.");
        }

        return $mail
            ->action('Lihat acara lain', route('events.index'))
            ->line('Email ini dikirim karena kamu terdaftar pada acara ini.');
    }
}
