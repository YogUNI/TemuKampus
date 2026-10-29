<?php

namespace App\Notifications;

use App\Models\Organization;
use App\Models\OrganizerApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrganizerApplicationApprovedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public OrganizerApplication $application,
        public Organization $organization,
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
        $name = (string) ($notifiable->name ?? 'Pengguna');
        $orgName = $this->organization->name;

        return (new MailMessage)
            ->subject("Kamu sekarang penyelenggara {$orgName}")
            ->greeting("Halo {$name},")
            ->line("Selamat! Pengajuanmu untuk menjadi penyelenggara acara di {$orgName} telah disetujui oleh admin TemuKampus.")
            ->line('Kamu sekarang memiliki hak akses panitia untuk mempublikasikan dan mengelola acara kampus. Mulai dengan membuat acara pertamamu di panel panitia.')
            ->action('Buka panel panitia', route('panitia.events.create'))
            ->line('Email ini dikirim karena kamu memakai TemuKampus. Butuh bantuan? Hubungi admin@temukampus.test.');
    }
}
