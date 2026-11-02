<?php

namespace App\Enums;

/**
 * Hasil pemeriksaan kode verifikasi email 6-angka (V2.4).
 */
enum EmailCodeCheck: string
{
    case Valid = 'valid';
    case Missing = 'missing';
    case Expired = 'expired';
    case Invalid = 'invalid';
    case Locked = 'locked';

    /**
     * Kunci terjemahan `lang/id/auth.php` untuk pesan galat yang ditampilkan ke pengguna.
     */
    public function messageKey(): string
    {
        return match ($this) {
            self::Valid => 'auth.verify.code_ok',
            self::Missing => 'auth.verify.code_missing',
            self::Expired => 'auth.verify.code_expired',
            self::Invalid => 'auth.verify.code_invalid',
            self::Locked => 'auth.verify.code_locked',
        };
    }
}
