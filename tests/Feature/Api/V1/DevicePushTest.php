<?php

use App\Models\DeviceToken;
use App\Models\User;
use App\Services\PushNotifier;
use Illuminate\Support\Facades\Http;

/**
 * Token perangkat & pengiriman push.
 *
 * Push FCM hanya aktif bila kredensial Firebase diisi; tanpa itu aplikasi
 * tetap menerima notifikasi in-app (tabel `notifications`).
 */
function deviceHeaders(User $user): array
{
    return ['Authorization' => 'Bearer '.$user->createToken('test')->plainTextToken];
}

describe('POST /api/v1/devices', function () {

    it('mendaftarkan token perangkat pengguna', function () {
        $user = User::factory()->umb()->create(['email_verified_at' => now()]);

        $this->withHeaders(deviceHeaders($user))
            ->postJson('/api/v1/devices', [
                'token' => 'fcm-token-abc',
                'platform' => 'android',
                'device_name' => 'Redmi Note 12',
            ])
            ->assertCreated()
            ->assertJsonPath('success', true);

        expect(DeviceToken::query()->where('token', 'fcm-token-abc')->value('user_id'))->toBe($user->id);
    });

    it('memindahkan token ke akun baru saat perangkat berganti pengguna', function () {
        $first = User::factory()->umb()->create(['email_verified_at' => now()]);
        $second = User::factory()->umb()->create(['email_verified_at' => now()]);

        $this->withHeaders(deviceHeaders($first))
            ->postJson('/api/v1/devices', ['token' => 'fcm-token-shared'])
            ->assertCreated();

        // Guard `auth` meng-cache pengguna antar-request dalam satu tes.
        $this->app['auth']->forgetGuards();

        $this->withHeaders(deviceHeaders($second))
            ->postJson('/api/v1/devices', ['token' => 'fcm-token-shared'])
            ->assertCreated();

        expect(DeviceToken::query()->where('token', 'fcm-token-shared')->count())->toBe(1);
        expect(DeviceToken::query()->where('token', 'fcm-token-shared')->value('user_id'))->toBe($second->id);
    });

    it('menolak permintaan tanpa token auth', function () {
        $this->postJson('/api/v1/devices', ['token' => 'x'])->assertUnauthorized();
    });
});

describe('DELETE /api/v1/devices', function () {

    it('menghapus token saat pengguna keluar', function () {
        $user = User::factory()->umb()->create(['email_verified_at' => now()]);

        $this->withHeaders(deviceHeaders($user))
            ->postJson('/api/v1/devices', ['token' => 'fcm-token-hapus'])
            ->assertCreated();

        $this->withHeaders(deviceHeaders($user))
            ->deleteJson('/api/v1/devices', ['token' => 'fcm-token-hapus'])
            ->assertOk();

        expect(DeviceToken::query()->where('token', 'fcm-token-hapus')->exists())->toBeFalse();
    });

    it('tidak menghapus token milik pengguna lain', function () {
        $owner = User::factory()->umb()->create(['email_verified_at' => now()]);
        $other = User::factory()->umb()->create(['email_verified_at' => now()]);

        DeviceToken::create([
            'user_id' => $owner->id,
            'token' => 'fcm-milik-orang-lain',
            'platform' => 'android',
        ]);

        $this->withHeaders(deviceHeaders($other))
            ->deleteJson('/api/v1/devices', ['token' => 'fcm-milik-orang-lain'])
            ->assertOk();

        expect(DeviceToken::query()->where('token', 'fcm-milik-orang-lain')->exists())->toBeTrue();
    });
});

describe('PushNotifier', function () {

    it('tidak mengirim apa pun saat kredensial FCM belum diisi', function () {
        config(['services.fcm.project_id' => null, 'services.fcm.credentials_path' => null]);

        $user = User::factory()->umb()->create();
        DeviceToken::create(['user_id' => $user->id, 'token' => 'abc', 'platform' => 'android']);

        Http::fake();

        $sent = app(PushNotifier::class)->send($user, [
            'title' => 'Judul',
            'message' => 'Isi',
            'category' => 'registration',
        ]);

        expect($sent)->toBe(0);
        Http::assertNothingSent();
    });

    it('mengirim ke FCM ketika kredensial tersedia', function () {
        $credentialsPath = tempnam(sys_get_temp_dir(), 'fcm').'.json';
        file_put_contents($credentialsPath, json_encode([
            'client_email' => 'uji@temukampus.test',
            'private_key' => 'kunci-palsu-untuk-tes',
        ]));

        config([
            'services.fcm.project_id' => 'temukampus-uji',
            'services.fcm.credentials_path' => $credentialsPath,
        ]);

        // Access token OAuth2 dipalsukan agar tes tidak butuh OpenSSL/Firebase.
        $this->app->bind(PushNotifier::class, fn () => new class extends PushNotifier
        {
            protected function accessToken(): ?string
            {
                return 'ya29.palsu';
            }
        });

        $user = User::factory()->umb()->create();
        DeviceToken::create(['user_id' => $user->id, 'token' => 'token-uji', 'platform' => 'android']);

        Http::fake([
            'fcm.googleapis.com/*' => Http::response(['name' => 'projects/temukampus-uji/messages/1'], 200),
        ]);

        $sent = app(PushNotifier::class)->send($user, [
            'title' => 'Pendaftaran terkonfirmasi',
            'message' => 'Kamu terdaftar di Seminar AI.',
            'category' => 'registration',
            'action' => ['label' => 'Lihat tiket', 'route' => '/tickets/TK-1'],
        ]);

        expect($sent)->toBe(1);

        Http::assertSent(function ($request) {
            return str_contains($request->url(), 'messages:send')
                && $request['message']['token'] === 'token-uji'
                && $request['message']['notification']['title'] === 'Pendaftaran terkonfirmasi';
        });

        @unlink($credentialsPath);
    });

    it('membuang token yang ditolak FCM', function () {
        $credentialsPath = tempnam(sys_get_temp_dir(), 'fcm').'.json';
        file_put_contents($credentialsPath, json_encode([
            'client_email' => 'uji@temukampus.test',
            'private_key' => 'kunci-palsu-untuk-tes',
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

        $user = User::factory()->umb()->create();
        DeviceToken::create(['user_id' => $user->id, 'token' => 'token-mati', 'platform' => 'android']);

        Http::fake([
            'fcm.googleapis.com/*' => Http::response(['error' => ['status' => 'NOT_FOUND']], 404),
        ]);

        app(PushNotifier::class)->send($user, ['title' => 'x', 'message' => 'y']);

        expect(DeviceToken::query()->where('token', 'token-mati')->exists())->toBeFalse();

        @unlink($credentialsPath);
    });
});
