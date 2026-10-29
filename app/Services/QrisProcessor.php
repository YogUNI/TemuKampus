<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class QrisProcessor
{
    /**
     * Kualitas kompresi WebP (0-100).
     */
    public const WEBP_QUALITY = 90;

    /**
     * Disk penyimpanan berkas publik.
     */
    public const DISK = 'public';

    /**
     * Proses unggahan QRIS event (F-13, ARCHITECTURE §12):
     * - Hapus metadata EXIF
     * - Perbaiki orientasi dari EXIF
     * - Konversi ke format WebP
     * - Simpan di `qris/{random}.webp` pada disk public
     *
     * @throws ValidationException
     */
    public function process(UploadedFile $file): string
    {
        $realPath = $file->getRealPath();

        if (! $realPath || ! file_exists($realPath)) {
            throw ValidationException::withMessages([
                'payment_qris' => 'Berkas QRIS tidak ditemukan atau tidak dapat dibaca.',
            ]);
        }

        try {
            $imageInfo = @getimagesize($realPath);
            if (! $imageInfo) {
                throw new \InvalidArgumentException('Format gambar QRIS tidak valid.');
            }

            $mime = (string) $imageInfo['mime'];
            $source = match ($mime) {
                'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($realPath),
                'image/png' => @imagecreatefrompng($realPath),
                'image/webp' => @imagecreatefromwebp($realPath),
                default => null,
            };

            if (! $source instanceof GdImage) {
                throw new \InvalidArgumentException('Gagal membaca data gambar QRIS.');
            }

            // Perbaiki orientasi EXIF
            $source = $this->fixOrientation($source, $realPath, $mime);

            ob_start();
            $success = imagewebp($source, null, self::WEBP_QUALITY);
            $webpData = (string) ob_get_clean();

            imagedestroy($source);

            if (! $success || $webpData === '') {
                throw new \RuntimeException('Gagal melakukan encoding WebP untuk QRIS.');
            }

            $filename = 'qris/'.Str::random(40).'.webp';
            Storage::disk(self::DISK)->put($filename, $webpData);

            return $filename;
        } catch (Throwable $e) {
            Log::warning('QrisProcessor: Gagal memproses gambar QRIS: '.$e->getMessage(), [
                'exception' => $e,
                'file' => $file->getClientOriginalName(),
            ]);

            throw ValidationException::withMessages([
                'payment_qris' => 'Gambar QRIS tidak bisa diproses. Coba file lain.',
            ]);
        }
    }

    /**
     * Hapus berkas QRIS dari disk publik jika ada.
     */
    public function delete(?string $path): void
    {
        if (! $path) {
            return;
        }

        $disk = Storage::disk(self::DISK);
        if ($disk->exists($path)) {
            $disk->delete($path);
        }
    }

    /**
     * Perbaiki orientasi gambar berdasarkan metadata EXIF jika ada.
     */
    protected function fixOrientation(GdImage $source, string $filePath, string $mime): GdImage
    {
        if (! in_array($mime, ['image/jpeg', 'image/jpg'], true) || ! function_exists('exif_read_data')) {
            return $source;
        }

        try {
            $exif = @exif_read_data($filePath);
        } catch (Throwable) {
            return $source;
        }

        if (! is_array($exif) || empty($exif['Orientation'])) {
            return $source;
        }

        $orientation = (int) $exif['Orientation'];

        return match ($orientation) {
            3 => $this->rotate($source, 180),
            6 => $this->rotate($source, -90),
            8 => $this->rotate($source, 90),
            default => $source,
        };
    }

    /**
     * Putar canvas GD dan buang handle lama.
     */
    protected function rotate(GdImage $source, int $degrees): GdImage
    {
        $rotated = imagerotate($source, $degrees, 0);

        if ($rotated instanceof GdImage) {
            imagedestroy($source);

            return $rotated;
        }

        return $source;
    }
}
