<?php

namespace App\Enums;

/**
 * Varian ukuran poster acara.
 *
 * Satu berkas master 4:5 (1080×1350 dari cropper panitia) diturunkan menjadi
 * beberapa lebar piksel — **tanpa memotong** — supaya setiap permukaan (web dan
 * aplikasi mobile) mengambil ukuran terdekat dan tidak ada poster yang berbeda
 * antar platform.
 *
 * | Varian | Lebar | Dipakai oleh                                    |
 * |--------|-------|-------------------------------------------------|
 * | Hero   | 1200  | halaman detail web, hero aplikasi, og:image     |
 * | Medium | 800   | kartu katalog web (srcset)                      |
 * | Card   | 600   | grid & list aplikasi (kanvas 169–350dp @2–3x)   |
 * | Thumb  | 240   | thumbnail kecil, tiket, ringkasan pendaftaran   |
 */
enum PosterVariant: int
{
    case Hero = 1200;
    case Medium = 800;
    case Card = 600;
    case Thumb = 240;

    /**
     * Lebar piksel varian, urut dari besar ke kecil.
     *
     * @return array<int, int>
     */
    public static function widths(): array
    {
        return array_map(static fn (self $variant): int => $variant->value, self::cases());
    }

    /**
     * Akhiran nama berkas varian, mis. `_600`.
     */
    public function suffix(): string
    {
        return '_'.$this->value;
    }
}
