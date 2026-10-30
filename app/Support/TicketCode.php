<?php

namespace App\Support;

use App\Models\Registration;
use InvalidArgumentException;

/**
 * Generator dan validator kode tiket unik global TemuKampus (ARCHITECTURE §12, DB-RULES §3, F-19/F-20).
 *
 * Format: `TK-XXXXXX` (misal `TK-7F3KQ9`).
 * Karakter acak menggunakan alfabet-angka tanpa karakter ambigu: tanpa '0', 'O', '1', 'I', 'L'
 * untuk menghindari kesalahan membaca peserta maupun panitia pada tiket cetak/layar.
 */
class TicketCode
{
    /**
     * Prefiks bawaan kode tiket.
     */
    public const DEFAULT_PREFIX = 'TK';

    /**
     * Panjang karakter acak setelah prefiks.
     */
    public const CODE_LENGTH = 6;

    /**
     * Karakter alfabet-angka aman (31 karakter, tanpa 0, O, 1, I, L).
     */
    public const CHARSET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    /**
     * Jumlah percobaan maksimal mencari kode unik yang belum ada di database.
     */
    protected const MAX_ATTEMPTS = 10;

    /**
     * Buat kode tiket acak unik global yang belum pernah dipakai di tabel `registrations`.
     *
     * @param  string|null  $prefix  Prefiks khusus (opsional, default 'TK' dari konfigurasi)
     *
     * @throws InvalidArgumentException
     */
    public static function generate(?string $prefix = null): string
    {
        $prefix = strtoupper(trim($prefix ?: (string) config('temukampus.ticket_code_prefix', self::DEFAULT_PREFIX)));

        for ($attempt = 0; $attempt < self::MAX_ATTEMPTS; $attempt++) {
            $randomPart = self::random(self::CODE_LENGTH);
            $candidate = "{$prefix}-{$randomPart}";

            // Periksa apakah kode sudah terpakai di DB registrations
            if (! Registration::query()->where('ticket_code', $candidate)->exists()) {
                return $candidate;
            }
        }

        throw new InvalidArgumentException('Gagal menghasilkan kode tiket unik setelah '.self::MAX_ATTEMPTS.' percobaan.');
    }

    /**
     * Hasilkan string acak sepanjang $length menggunakan charset aman.
     */
    public static function random(int $length = self::CODE_LENGTH): string
    {
        if ($length <= 0) {
            return '';
        }

        $charset = self::CHARSET;
        $maxIndex = strlen($charset) - 1;
        $result = '';

        for ($i = 0; $i < $length; $i++) {
            $result .= $charset[random_int(0, $maxIndex)];
        }

        return $result;
    }

    /**
     * Periksa apakah sebuah string memenuhi format kode tiket yang valid.
     */
    public static function isValid(?string $code, ?string $prefix = null): bool
    {
        if ($code === null || trim($code) === '') {
            return false;
        }

        $code = strtoupper(trim($code));
        $prefix = strtoupper(trim($prefix ?: (string) config('temukampus.ticket_code_prefix', self::DEFAULT_PREFIX)));
        $quotedPrefix = preg_quote($prefix, '/');
        $charset = self::CHARSET;

        return (bool) preg_match("/^{$quotedPrefix}-[{$charset}]{6}$/", $code);
    }

    /**
     * Normalisasi string kode tiket (trim dan huruf kapital).
     */
    public static function normalize(?string $code): string
    {
        if ($code === null) {
            return '';
        }

        return strtoupper(trim($code));
    }

    /**
     * Ambil charset aman yang digunakan generator.
     */
    public static function charset(): string
    {
        return self::CHARSET;
    }
}
