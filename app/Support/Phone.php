<?php

namespace App\Support;

/**
 * Utilitas normalisasi dan validasi nomor telepon/WhatsApp (docs/05-FEATURE-SPECS-A.md §F-01).
 * Mengubah format 08xx / 628xx ke format standar E.164 (+628...).
 */
final class Phone
{
    /**
     * Normalisasi nomor telepon/WhatsApp ke format E.164 (+628...).
     * Mengembalikan null bila input kosong.
     */
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        // Bersihkan spasi, strip, dan karakter non-digit selain tanda plus
        $clean = preg_replace('/[^\d+]/', '', trim($phone));
        if ($clean === null || $clean === '') {
            return null;
        }

        // 08xx -> +628xx
        if (str_starts_with($clean, '08')) {
            return '+62'.substr($clean, 1);
        }

        // 628xx -> +628xx
        if (str_starts_with($clean, '628')) {
            return '+'.$clean;
        }

        // +628xx -> tetap
        if (str_starts_with($clean, '+628')) {
            return $clean;
        }

        return $clean;
    }

    /**
     * Cek apakah nomor merupakan nomor seluler/WhatsApp Indonesia yang sah (08xx / +628xx).
     * Rentang panjang 9 sampai 14 digit angka.
     */
    public static function isValid(?string $phone): bool
    {
        if ($phone === null || trim($phone) === '') {
            return false;
        }

        $normalized = self::normalize($phone);
        if ($normalized === null) {
            return false;
        }

        // Format E.164 Indonesia: +628 dilanjutkan 7 s.d. 12 digit numerik
        return (bool) preg_match('/^\+628[1-9][0-9]{6,11}$/', $normalized);
    }

    /**
     * Bentuk tautan WhatsApp (https://wa.me/<nomor> tanpa tanda plus) (docs/05-FEATURE-SPECS-B.md §F-25).
     * Mengembalikan null bila nomor telepon kosong.
     */
    public static function waUrl(?string $phone): ?string
    {
        $normalized = self::normalize($phone);
        if ($normalized === null) {
            return null;
        }

        $digits = ltrim($normalized, '+');

        return 'https://wa.me/'.$digits;
    }
}
