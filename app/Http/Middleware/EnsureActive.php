<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureActive
{
    /**
     * Pastikan akun pengguna tidak ditangguhkan (F-02, F-06, BR-16).
     * Jika akun ditangguhkan, sesi aktif langsung diputus (logout paksa)
     * dan pengguna dialihkan ke halaman login beserta alasan penangguhan.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && $user->status === UserStatus::Suspended) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $reason = rtrim(trim((string) $user->suspended_reason), '.');
            $message = $reason !== ''
                ? __('auth.suspended', ['reason' => $reason])
                : __('auth.suspended_without_reason');

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                ], 403);
            }

            return redirect()->route('login')->withErrors([
                'email' => $message,
            ]);
        }

        return $next($request);
    }
}
