<?php

namespace App\Support;

/**
 * Format uang rupiah (docs/02-ARCHITECTURE.md §4.2 aturan 7).
 * Nilai selalu integer rupiah; tidak ada desimal.
 */
final class Rupiah
{
    public static function format(int $amount): string
    {
        return 'Rp '.number_format($amount, 0, ',', '.');
    }

    /**
     * Harga untuk badge: 0 dianggap gratis.
     */
    public static function label(int $amount): string
    {
        return $amount === 0 ? 'Gratis' : self::format($amount);
    }
}
