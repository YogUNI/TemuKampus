<?php

use App\Models\DeviceToken;
use App\Models\Event;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\User;
use App\Notifications\RegistrationConfirmedNotification;
use App\Services\PushNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/**
 * Push FCM: satu notifikasi database = tepat satu push per perangkat.
 *
 * Regresi: listener `SendPushForDatabaseNotification` pernah terdaftar dua kali
 * (manual di AppServiceProvider + event discovery Laravel), sehingga satu
 * persetujuan pendaftaran mengirim DUA push identik ke HP pengguna.
 */
uses(RefreshDatabase::class);

beforeEach(function () {
    $credentialsPath = tempnam(sys_get_temp_dir(), 'fcm').'.json';
    file_put_contents($credentialsPath, json_encode([
        'client_email' => 'uji@temukampus.test',
        'private_key' => 'kunci-palsu',
    ]));

    $this->credentialsPath = $credentialsPath;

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

    $this->user = User::factory()->umb()->create(['email_verified_at' => now()]);

    DeviceToken::create([
        'user_id' => $this->user->id,
        'token' => 'token-uji-satu-perangkat',
        'platform' => 'android',
    ]);

    $organization = Organization::factory()->create();

    $this->event = Event::factory()->create([
        'organization_id' => $organization->id,
        'status' => 'published',
    ]);

    $this->registration = Registration::factory()->create([
        'event_id' => $this->event->id,
        'user_id' => $this->user->id,
        'status' => 'confirmed',
    ]);
});

afterEach(function () {
    @unlink($this->credentialsPath);
});

test('satu notifikasi database dikirim ke FCM tepat satu kali', function () {
    $this->user->notify(new RegistrationConfirmedNotification($this->registration, $this->event));

    Http::assertSentCount(1);
});

test('notifikasi tanpa kanal database tidak memicu push', function () {
    // Notifikasi yang hanya lewat email tidak boleh muncul sebagai push.
    Mail::fake();
    $this->user->notify(new class($this->registration) extends \Illuminate\Notifications\Notification
    {
        public function __construct(private readonly Registration $registration) {}

        public function via(object $notifiable): array
        {
            return ['mail'];
        }

        public function toMail(object $notifiable): \Illuminate\Mail\Mailable
        {
            return (new \Illuminate\Mail\Mailable)->subject('Uji');
        }
    });

    Http::assertNothingSent();
});
