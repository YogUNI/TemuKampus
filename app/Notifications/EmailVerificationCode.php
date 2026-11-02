<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email verifikasi email dengan kode 6 angka (V2.4, docs/07 §4).
 * Email yang sama memuat tautan verifikasi sebagai jalur cadangan.
 */
class EmailVerificationCode extends Notification
{
    use Queueable;

    public function __construct(
        public string $code,
        public string $url,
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
        return (new MailMessage)
            ->subject('Kode verifikasi email TemuKampus')
            ->greeting('Halo '.(string) $notifiable->name.',')
            ->line('Masukkan kode 6 angka ini di halaman verifikasi TemuKampus agar akunmu aktif.')
            ->line('**'.$this->code.'**')
            ->line('Kode berlaku 60 menit dan hanya bisa dipakai sekali.')
            ->action('Atau klik tautan verifikasi ini', $this->url)
            ->line('Abaikan email ini jika kamu tidak merasa mendaftar akun di TemuKampus.');
    }
}
