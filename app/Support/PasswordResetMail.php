<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Satu sumber isi email reset kata sandi.
 *
 * Web mengirim tautan, aplikasi mengirim tautan **dan** kode 6 angka — isi
 * pesannya tetap dibangun di sini supaya kalimat, subjek, dan masa berlaku
 * tidak pernah berbeda antara kedua kanal.
 */
final class PasswordResetMail
{
    public static function build(object $notifiable, string $url, ?string $code = null): MailMessage
    {
        $name = $notifiable instanceof User ? $notifiable->name : 'Pengguna';

        // Isi pesan mengikuti docs/07 §M2 (greeting/line/action). Tampilannya
        // ber-brand karena tema mail (header cobalt, tombol cobalt, footer)
        // berlaku untuk semua MailMessage.
        $message = (new MailMessage)
            ->subject('Atur ulang password TemuKampus')
            ->greeting('Halo '.$name.',')
            ->line('Kami menerima permintaan atur ulang password. Tautan berlaku 60 menit. Abaikan email ini kalau bukan kamu.');

        if ($code !== null) {
            $message
                ->line('Kalau kamu membuka aplikasi TemuKampus, masukkan kode 6 angka ini:')
                ->line('**'.$code.'**');
        }

        return $message
            ->action('Atur ulang password', $url)
            ->line('Abaikan email ini jika kamu tidak merasa meminta atur ulang password.');
    }
}
