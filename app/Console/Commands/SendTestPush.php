<?php

namespace App\Console\Commands;

use App\Models\DeviceToken;
use App\Models\User;
use App\Services\PushNotifier;
use Illuminate\Console\Command;

/**
 * Kirim push percobaan ke perangkat milik satu pengguna.
 *
 * Dipakai untuk memverifikasi bahwa Firebase Cloud Messaging benar-benar
 * sampai ke HP setelah aplikasi memasang `google-services.json`.
 *
 * Contoh:
 *   php artisan push:test yoga@mercubuana.ac.id
 *   php artisan push:test peserta1@example.test --title="Halo" --body="Uji push"
 */
class SendTestPush extends Command
{
    protected $signature = 'push:test
        {email : Email pengguna tujuan}
        {--title=Uji Push TemuKampus : Judul notifikasi}
        {--body=Kalau kamu melihat ini, push notification sudah jalan. : Isi notifikasi}
        {--route=/notifications : Rute aplikasi yang dibuka saat notifikasi diketuk}';

    protected $description = 'Kirim push notification percobaan ke perangkat pengguna';

    public function handle(PushNotifier $push): int
    {
        $email = (string) $this->argument('email');

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            $this->error("Pengguna dengan email {$email} tidak ditemukan.");

            return self::FAILURE;
        }

        if (! $push->configured()) {
            $this->error('Kredensial FCM belum lengkap. Isi FCM_PROJECT_ID dan FCM_CREDENTIALS_PATH di .env.');

            return self::FAILURE;
        }

        $devices = DeviceToken::query()->where('user_id', $user->id)->count();

        if ($devices === 0) {
            $this->warn('Pengguna ini belum punya perangkat terdaftar.');
            $this->line('Jalankan aplikasi di HP, masuk dengan akun ini, lalu izinkan notifikasi.');

            return self::FAILURE;
        }

        $sent = $push->send($user, [
            'title' => (string) $this->option('title'),
            'message' => (string) $this->option('body'),
            'category' => 'account',
            'action' => [
                'label' => 'Buka',
                'route' => (string) $this->option('route'),
            ],
        ]);

        if ($sent === 0) {
            $this->error("Push gagal dikirim ke {$devices} perangkat. Cek storage/logs/laravel.log (Push FCM gagal).");

            return self::FAILURE;
        }

        $this->info("Push terkirim ke {$sent} dari {$devices} perangkat.");

        return self::SUCCESS;
    }
}
