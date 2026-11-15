<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DeviceToken;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Pendaftaran token perangkat untuk push notification.
 *
 * Dipanggil aplikasi setiap kali FCM memberi token baru (dan setiap login),
 * lalu dihapus saat pengguna keluar agar tidak ada push nyasar.
 */
class DeviceController extends Controller
{
    /**
     * POST /api/v1/devices
     */
    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:255'],
            'platform' => ['nullable', 'string', 'in:android,ios,web'],
            'device_name' => ['nullable', 'string', 'max:120'],
        ]);

        /** @var User $user */
        $user = $request->user();

        // Token unik per instalasi: pindahkan kepemilikan bila akun berganti
        // di perangkat yang sama (mis. logout lalu masuk akun lain).
        $device = DeviceToken::query()->updateOrCreate(
            ['token' => $validated['token']],
            [
                'user_id' => $user->id,
                'platform' => $validated['platform'] ?? 'android',
                'device_name' => $validated['device_name'] ?? null,
                'last_used_at' => now(),
            ],
        );

        return response()->json([
            'success' => true,
            'message' => 'Perangkat terdaftar untuk notifikasi.',
            'data' => [
                'id' => $device->id,
                'platform' => $device->platform,
            ],
        ], 201);
    }

    /**
     * DELETE /api/v1/devices
     */
    public function destroy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:255'],
        ]);

        /** @var User $user */
        $user = $request->user();

        $deleted = DeviceToken::query()
            ->where('user_id', $user->id)
            ->where('token', $validated['token'])
            ->delete();

        return response()->json([
            'success' => true,
            'message' => $deleted > 0
                ? 'Perangkat berhenti menerima notifikasi.'
                : 'Perangkat tidak terdaftar.',
        ]);
    }
}
