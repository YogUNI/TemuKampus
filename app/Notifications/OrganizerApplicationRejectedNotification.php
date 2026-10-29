<?php

namespace App\Notifications;

use App\Models\Organization;
use App\Models\OrganizerApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class OrganizerApplicationRejectedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public OrganizerApplication $application,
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
        $targetOrg = $this->application->organization instanceof Organization
            ? $this->application->organization->name
            : ($this->application->proposed_org_name ?? 'organisasi yang diajukan');
        $note = $this->application->review_note ?? '-';

        return (new MailMessage)
            ->subject('Pengajuan penyelenggara belum disetujui')
            ->greeting("Halo {$name},")
            ->line('Terima kasih telah mengajukan peran penyelenggara di TemuKampus.')
            ->line("Saat ini pengajuanmu untuk {$targetOrg} belum dapat disetujui dengan catatan dari admin:")
            ->line("\"{$note}\"")
            ->line('Jangan berkecil hati. Kamu diperbolehkan mengajukan kembali dengan melengkapi data atau alasan yang lebih jelas.')
            ->action('Ajukan lagi', route('applications.create'))
            ->line('Email ini dikirim karena kamu memakai TemuKampus. Butuh bantuan? Hubungi admin@temukampus.test.');
    }
}
