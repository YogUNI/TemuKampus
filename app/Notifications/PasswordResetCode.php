<?php

namespace App\Notifications;

use App\Support\PasswordResetMail;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Email reset kata sandi untuk aplikasi mobile: tautan (sama seperti web)
 * ditambah kode 6 angka agar pengguna tidak perlu deep link.
 */
class PasswordResetCode extends Notification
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
        return PasswordResetMail::build($notifiable, $this->url, $this->code);
    }
}
