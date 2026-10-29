<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

class LogoProcessor
{
    /**
     * Ukuran logo target dalam piksel (persegi 256x256).
     */
    public const TARGET_SIZE = 256;

    /**
     * Kualitas kompresi WebP (0-100).
     */
    public const WEBP_QUALITY = 90;

    /**
     * Proses unggahan logo:
     * - Potong bagian tengah menjadi persegi (1:1 center crop)
     * - Ubah ukuran ke 256x256 piksel
     * - Hapus metadata EXIF
     * - Konversi ke format WebP
     * - Simpan di disk publik pada direktori `logos/`
     * - Hapus berkas logo lama jika ada
     *
     * @return string Path relatif pada disk public (misal: 'logos/abc123xyz.webp')
     */
    public function process(UploadedFile $file, ?string $oldPath = null): string
    {
        $realPath = $file->getRealPath();

        if (! $realPath || ! file_exists($realPath)) {
            throw new InvalidArgumentException('Berkas logo tidak ditemukan.');
        }

        $imageInfo = @getimagesize($realPath);
        if (! $imageInfo) {
            throw new InvalidArgumentException('Format berkas gambar tidak valid.');
        }

        $mime = $imageInfo['mime'];
        $source = match ($mime) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($realPath),
            'image/png' => @imagecreatefrompng($realPath),
            'image/webp' => @imagecreatefromwebp($realPath),
            default => null,
        };

        if (! $source instanceof \GdImage) {
            throw new InvalidArgumentException('Gagal membaca data gambar logo.');
        }

        $origWidth = imagesx($source);
        $origHeight = imagesy($source);

        // Center crop persegi
        $cropSize = min($origWidth, $origHeight);
        $srcX = (int) max(0, ($origWidth - $cropSize) / 2);
        $srcY = (int) max(0, ($origHeight - $cropSize) / 2);

        $target = imagecreatetruecolor(self::TARGET_SIZE, self::TARGET_SIZE);

        if (! $target instanceof \GdImage) {
            imagedestroy($source);
            throw new InvalidArgumentException('Gagal membuat canvas gambar.');
        }

        // Pertahankan transparansi untuk PNG dan WebP
        imagealphablending($target, false);
        imagesavealpha($target, true);
        $transparent = imagecolorallocatealpha($target, 255, 255, 255, 127);
        imagefilledrectangle($target, 0, 0, self::TARGET_SIZE, self::TARGET_SIZE, (int) $transparent);

        imagecopyresampled(
            $target,
            $source,
            0,
            0,
            $srcX,
            $srcY,
            self::TARGET_SIZE,
            self::TARGET_SIZE,
            $cropSize,
            $cropSize
        );

        ob_start();
        imagewebp($target, null, self::WEBP_QUALITY);
        $webpData = (string) ob_get_clean();

        imagedestroy($source);
        imagedestroy($target);

        $filename = 'logos/'.Str::random(40).'.webp';
        Storage::disk('public')->put($filename, $webpData);

        // Hapus logo lama jika ada dan file-nya tersimpan
        if ($oldPath !== null && Storage::disk('public')->exists($oldPath)) {
            Storage::disk('public')->delete($oldPath);
        }

        return $filename;
    }
}
