<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileComplete
{
    /**
     * Pastikan profil pengguna sudah lengkap sebelum mendaftar event (FR-AUTH-008, F-05, BR-02).
     * Jika profil belum lengkap, pengguna dialihkan ke halaman profil dengan pesan peringatan.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }

            return redirect()->guest(route('login'));
        }

        if (! $user->isProfileComplete()) {
            $message = __('registration.errors.PROFILE_INCOMPLETE');

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $message,
                    'redirect' => route('profile.show'),
                ], 403);
            }

            return redirect()->route('profile.show')->with('warning', $message);
        }

        return $next($request);
    }
}
