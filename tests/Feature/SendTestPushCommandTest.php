<?php

use App\Models\DeviceToken;
use App\Models\User;
use App\Services\PushNotifier;
use Illuminate\Support\Facades\Http;

/**
 * Perintah `push:test` — dipakai memverifikasi push dari HP sungguhan.
 */
it('memberi tahu bila pengguna tidak ditemukan', function () {
    $this->artisan('push:test tidak.ada@example.test')
        ->expectsOutputToContain('tidak ditemukan')
        ->assertFailed();
});

it('memberi tahu bila kredensial FCM belum lengkap', function () {
    config(['services.fcm.project_id' => null, 'services.fcm.credentials_path' => null]);

    $user = User::factory()->umb()->create(['email' => 'uji.push@example.test']);

    $this->artisan('push:test '.$user->email)
        ->expectsOutputToContain('Kredensial FCM belum lengkap')
        ->assertFailed();
});

it('memberi tahu bila pengguna belum punya perangkat', function () {
    $credentialsPath = tempnam(sys_get_temp_dir(), 'fcm').'.json';
    file_put_contents($credentialsPath, json_encode([
        'client_email' => 'uji@temukampus.test',
        'private_key' => 'kunci-palsu',
    ]));
    config([
        'services.fcm.project_id' => 'temukampus-uji',
        'services.fcm.credentials_path' => $credentialsPath,
    ]);

    $user = User::factory()->umb()->create(['email' => 'tanpa.perangkat@example.test']);

    $this->artisan('push:test '.$user->email)
        ->expectsOutputToContain('belum punya perangkat terdaftar')
        ->assertFailed();

    @unlink($credentialsPath);
});

it('mengirim push ke perangkat terdaftar', function () {
    $credentialsPath = tempnam(sys_get_temp_dir(), 'fcm').'.json';
    file_put_contents($credentialsPath, json_encode([
        'client_email' => 'uji@temukampus.test',
        'private_key' => 'kunci-palsu',
    ]));
    config([
        'services.fcm.project_id' => 'temukampus-uji',
        'services.fcm.credentials_path' => $credentialsPath,
    ]);

    $this->app->bind(PushNotifier::class, fn () => new class extends PushNotifier
    {
        protected function accessToken(): ?string
        {
            return 'ya29.palsu';
        }
    });

    Http::fake([
        'fcm.googleapis.com/*' => Http::response(['name' => 'projects/temukampus-uji/messages/1'], 200),
    ]);

    $user = User::factory()->umb()->create(['email' => 'punya.perangkat@example.test']);
    DeviceToken::create(['user_id' => $user->id, 'token' => 'token-uji', 'platform' => 'android']);

    $this->artisan('push:test '.$user->email)
        ->expectsOutputToContain('Push terkirim ke 1 dari 1 perangkat')
        ->assertSuccessful();

    Http::assertSent(fn ($request) => str_contains($request->url(), 'messages:send'));

    @unlink($credentialsPath);
});
