<?php

namespace App\Support;

use App\Enums\EmailCodeCheck;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;

/**
 * Kode 6 angka untuk reset kata sandi dari aplikasi mobile.
 *
 * **Bukan mekanisme baru**: kode menempel pada baris `password_reset_tokens`
 * yang dibuat broker Laravel (`Password::broker()->createToken()`), sehingga
 * token tautan web dan kode aplikasi menunjuk data yang sama — masa berlaku
 * mengikuti `config('auth.passwords.users.expire')`, sekali pakai, dan
 * penghapusannya memakai `Password::broker()->deleteToken()`.
 */
final class PasswordResetCodes
{
    public const MAX_ATTEMPTS = 5;

    /**
     * Terbitkan token broker + kode 6 angka untuk pengguna.
     *
     * @return array{code: string, token: string}
     */
    public function issue(User $user): array
    {
        // Membuat/menyegarkan baris token (hash token + created_at).
        $token = (string) Password::broker()->createToken($user);

        $code = (string) random_int(100000, 999999);

        DB::table($this->table())
            ->where('email', $user->getEmailForPasswordReset())
            ->update([
                'code_hash' => Hash::make($code),
                'attempts' => 0,
            ]);

        return ['code' => $code, 'token' => $token];
    }

    /**
     * Periksa kode: sah, salah, kedaluwarsa, terkunci, atau belum ada.
     */
    public function verify(User $user, string $code): EmailCodeCheck
    {
        $row = $this->row($user);

        if ($row === null || $row->code_hash === null) {
            return EmailCodeCheck::Missing;
        }

        // `DB::table()` tidak meng-cast kolom waktu, jadi nilai mentah
        // (string) harus diparse lebih dulu.
        $createdAt = $row->created_at instanceof CarbonInterface
            ? $row->created_at
            : ($row->created_at !== null ? CarbonImmutable::parse((string) $row->created_at) : null);

        if ($createdAt === null) {
            return EmailCodeCheck::Missing;
        }

        $expireMinutes = (int) config('auth.passwords.users.expire', 60);

        if ($createdAt->addMinutes($expireMinutes)->isPast()) {
            return EmailCodeCheck::Expired;
        }

        if ((int) $row->attempts >= self::MAX_ATTEMPTS) {
            return EmailCodeCheck::Locked;
        }

        if (! Hash::check($code, (string) $row->code_hash)) {
            DB::table($this->table())
                ->where('email', $user->getEmailForPasswordReset())
                ->increment('attempts');

            return EmailCodeCheck::Invalid;
        }

        return EmailCodeCheck::Valid;
    }

    /**
     * Hapus baris token (dipakai setelah reset berhasil).
     */
    public function clear(User $user): void
    {
        Password::broker()->deleteToken($user);
    }

    private function row(User $user): ?object
    {
        return DB::table($this->table())
            ->where('email', $user->getEmailForPasswordReset())
            ->first();
    }

    private function table(): string
    {
        return (string) config('auth.passwords.users.table', 'password_reset_tokens');
    }
}
