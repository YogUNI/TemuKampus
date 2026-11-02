<?php

namespace App\Support;

use App\Enums\EmailCodeCheck;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Hash;

/**
 * Siklus kode verifikasi email 6-angka (V2.4).
 *
 * Satu kode aktif per akun: diterbitkan saat registrasi dan setiap kali
 * dikirim ulang. Kode hanya disimpan sebagai hash (bcrypt), kedaluwarsa
 * 60 menit, dan kunci setelah 5 percobaan salah.
 */
final class EmailVerificationCodes
{
    public const TTL_MINUTES = 60;

    public const MAX_ATTEMPTS = 5;

    /**
     * Terbitkan kode baru untuk pengguna, kembalikan kode mentah untuk dikirim.
     */
    public function issue(User $user): string
    {
        $code = (string) random_int(100000, 999999);

        $user->forceFill([
            'verification_code_hash' => Hash::make($code),
            'verification_code_expires_at' => now()->addMinutes(self::TTL_MINUTES),
            'verification_attempts' => 0,
        ])->save();

        return $code;
    }

    /**
     * Apakah masih ada kode aktif yang belum kedaluwarsa?
     */
    public function hasPending(User $user): bool
    {
        return $user->verification_code_hash !== null
            && $this->expiresAt($user)?->isFuture() === true;
    }

    /**
     * Periksa kode: sah, salah, kedaluwarsa, terkunci, atau belum ada kode.
     * Kode yang benar langsung diverifikasi dan dibersihkan.
     */
    public function verify(User $user, string $code): EmailCodeCheck
    {
        $expiresAt = $this->expiresAt($user);

        if ($user->verification_code_hash === null || $expiresAt === null) {
            return EmailCodeCheck::Missing;
        }

        if ($expiresAt->isPast()) {
            return EmailCodeCheck::Expired;
        }

        if ((int) $user->verification_attempts >= self::MAX_ATTEMPTS) {
            return EmailCodeCheck::Locked;
        }

        if (! Hash::check($code, $user->verification_code_hash)) {
            $user->forceFill(['verification_attempts' => (int) $user->verification_attempts + 1])->save();

            return EmailCodeCheck::Invalid;
        }

        $this->clear($user);
        $user->markEmailAsVerified();

        return EmailCodeCheck::Valid;
    }

    /**
     * Kolom waktu kedaluwarsa yang sudah dicast datetime — disempitkan lewat
     * `instanceof` supaya PHPStan yakin ini Carbon.
     */
    private function expiresAt(User $user): ?CarbonInterface
    {
        $value = $user->verification_code_expires_at;

        return $value instanceof CarbonInterface ? $value : null;
    }

    /**
     * Hapus kode aktif (dipakai setelah verifikasi berhasil).
     */
    public function clear(User $user): void
    {
        $user->forceFill([
            'verification_code_hash' => null,
            'verification_code_expires_at' => null,
            'verification_attempts' => 0,
        ])->save();
    }
}
