<?php

namespace App\Notifications;

use App\Models\Organization;
use App\Models\OrganizerApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use App\Notifications\Concerns\HasAppPayload;
use Illuminate\Notifications\Notification;

class OrganizerApplicationApprovedNotification extends Notification implements ShouldQueue
{
    use Queueable;
    use HasAppPayload;

    public function __construct(
        public OrganizerApplication $application,
        public Organization $organization,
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
            title: 'Pengajuan organisasi disetujui',
            message: 'Selamat! Pengajuan '.$this->organization->name.' sudah disetujui. Kamu bisa mulai membuat acara.',
            category: 'organization',
            icon: 'check',
            action: ['label' => 'Buka profil', 'route' => '/profile'],
        );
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
