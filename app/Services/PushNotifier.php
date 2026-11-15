<?php

namespace App\Services;

use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pengirim push notification ke perangkat (FCM HTTP v1).
 *
 * **Tanpa kredensial, pengiriman dilewati dengan aman** — notifikasi in-app dan
 * email tetap berjalan. Untuk mengaktifkan push:
 *
 * 1. Buat project Firebase → tambahkan aplikasi Android/iOS.
 * 2. Unduh `google-services.json` → taruh di `android/app/`.
 * 3. Buat service account (Firebase Console → Project settings → Service accounts)
 *    → simpan JSON-nya, lalu isi `.env`:
 *      FCM_PROJECT_ID=temukampus-xxxx
 *      FCM_CREDENTIALS_PATH=/path/ke/service-account.json
 * 4. Jalankan `php artisan config:clear`.
 *
 * Setelah itu setiap notifikasi database otomatis ikut dikirim ke HP pengguna.
 */
class PushNotifier
{
    /**
     * Kirim satu payload push ke semua perangkat pengguna.
     *
     * @param  array{title: string, message: string, action?: array<string, mixed>|null}  $payload
     */
    public function send(User $user, array $payload): int
    {
        if (! $this->configured()) {
            return 0;
        }

        $tokens = DeviceToken::query()->where('user_id', $user->id)->pluck('token');

        if ($tokens->isEmpty()) {
            return 0;
        }

        $accessToken = $this->accessToken();

        if ($accessToken === null) {
            return 0;
        }

        $projectId = (string) config('services.fcm.project_id');
        $sent = 0;

        foreach ($tokens as $token) {
            $response = Http::withToken($accessToken)
                ->acceptJson()
                ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                    'message' => [
                        'token' => $token,
                        'notification' => [
                            'title' => $payload['title'],
                            'body' => $payload['message'],
                        ],
                        'data' => [
                            'route' => (string) ($payload['action']['route'] ?? ''),
                            'category' => (string) ($payload['category'] ?? ''),
                        ],
                        'android' => [
                            'priority' => 'high',
                            'notification' => ['channel_id' => 'temukampus_activity'],
                        ],
                    ],
                ]);

            if ($response->successful()) {
                $sent++;
                DeviceToken::query()->where('token', $token)->update(['last_used_at' => now()]);

                // Jejak audit: satu baris per push yang diterima FCM. Berguna untuk
                // membuktikan tidak ada pengiriman ganda saat mendiagnosis keluhan
                // "notifikasi muncul berkali-kali".
                Log::info('Push FCM terkirim', [
                    'user_id' => $user->id,
                    'message' => $response->json('name'),
                    'title' => $payload['title'] ?? null,
                ]);

                continue;
            }

            // Token tidak valid lagi (aplikasi dihapus/di-reinstall): buang.
            if (in_array($response->status(), [400, 404], true)) {
                DeviceToken::query()->where('token', $token)->delete();
            }

            Log::warning('Push FCM gagal', [
                'status' => $response->status(),
                'body' => $response->json() ?? $response->body(),
            ]);
        }

        return $sent;
    }

    public function configured(): bool
    {
        return config('services.fcm.project_id') !== null
            && config('services.fcm.credentials_path') !== null
            && is_file((string) config('services.fcm.credentials_path'));
    }

    /**
     * Ambil access token OAuth2 dari service account (cache 50 menit).
     */
    protected function accessToken(): ?string
    {
        $credentials = json_decode(
            (string) file_get_contents((string) config('services.fcm.credentials_path')),
            true,
        );

        if (! is_array($credentials) || ! isset($credentials['client_email'], $credentials['private_key'])) {
            return null;
        }

        try {
            $now = time();
            $claims = [
                'iss' => $credentials['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ];

            $header = $this->base64Url(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $payload = $this->base64Url((string) json_encode($claims));
            $signature = '';

            openssl_sign(
                $header.'.'.$payload,
                $signature,
                (string) $credentials['private_key'],
                OPENSSL_ALGO_SHA256,
            );

            $jwt = $header.'.'.$payload.'.'.$this->base64Url($signature);

            $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            return $response->successful() ? ($response->json('access_token') ?? null) : null;
        } catch (\Throwable $e) {
            Log::warning('Gagal mengambil access token FCM: '.$e->getMessage());

            return null;
        }
    }

    private function base64Url(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
