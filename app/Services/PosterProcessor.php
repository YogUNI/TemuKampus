<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PosterProcessor
{
    /**
     * Lebar maksimum varian utama / 1200 piksel.
     */
    public const MAX_WIDTH = 1200;

    /**
     * Lebar varian sekunder 800 piksel.
     */
    public const VARIANT_WIDTH_800 = 800;

    /**
     * Kualitas kompresi WebP (0-100).
     */
    public const WEBP_QUALITY = 85;

    /**
     * Disk penyimpanan poster publik.
     */
    public const DISK = 'public';

    /**
     * Proses unggahan poster event (F-11, ARCHITECTURE §12):
     * - Hapus EXIF (termasuk geolokasi)
     * - Perbaiki orientasi dari EXIF
     * - Konversi ke format WebP
     * - Buat varian lebar 800px dan 1200px (aspek rasio proporsional)
     * - Simpan di `posters/{yyyy}/{random}.webp` beserta `_800.webp` dan `_1200.webp`
     *
     * @throws ValidationException
     */
    public function process(UploadedFile $file): string
    {
        $realPath = $file->getRealPath();

        if (! $realPath || ! file_exists($realPath)) {
            throw ValidationException::withMessages([
                'poster' => 'Gambar tidak bisa diproses. Coba file lain.',
            ]);
        }

        try {
            $imageInfo = @getimagesize($realPath);
            if (! $imageInfo) {
                throw new \InvalidArgumentException('Format gambar tidak dikenali.');
            }

            $mime = (string) $imageInfo['mime'];
            $source = match ($mime) {
                'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($realPath),
                'image/png' => @imagecreatefrompng($realPath),
                'image/webp' => @imagecreatefromwebp($realPath),
                default => null,
            };

            if (! $source instanceof GdImage) {
                throw new \InvalidArgumentException('Gagal membaca resource gambar GD.');
            }

            // Perbaiki orientasi rotasi berdasarkan EXIF sebelum EXIF dibuang
            $source = $this->fixOrientation($source, $realPath, $mime);

            $origWidth = imagesx($source);
            $origHeight = imagesy($source);

            // Hitung dimensi varian 1200px (utama)
            if ($origWidth > self::MAX_WIDTH) {
                $w1200 = self::MAX_WIDTH;
                $h1200 = (int) max(1, round($origHeight * (self::MAX_WIDTH / $origWidth)));
            } else {
                $w1200 = $origWidth;
                $h1200 = $origHeight;
            }

            // Hitung dimensi varian 800px
            if ($origWidth > self::VARIANT_WIDTH_800) {
                $w800 = self::VARIANT_WIDTH_800;
                $h800 = (int) max(1, round($origHeight * (self::VARIANT_WIDTH_800 / $origWidth)));
            } else {
                $w800 = $origWidth;
                $h800 = $origHeight;
            }

            // Buat canvas varian 1200px
            $target1200 = $this->createResampledCanvas($source, $w1200, $h1200, $origWidth, $origHeight);
            $webp1200Data = $this->encodeToWebp($target1200);
            imagedestroy($target1200);

            // Buat canvas varian 800px
            $target800 = $this->createResampledCanvas($source, $w800, $h800, $origWidth, $origHeight);
            $webp800Data = $this->encodeToWebp($target800);
            imagedestroy($target800);

            imagedestroy($source);

            // Path penyimpanan
            $year = date('Y');
            $random = Str::random(40);
            $dir = "posters/{$year}";

            $mainPath = "{$dir}/{$random}.webp";
            $path1200 = "{$dir}/{$random}_1200.webp";
            $path800 = "{$dir}/{$random}_800.webp";

            $disk = Storage::disk(self::DISK);
            $disk->put($mainPath, $webp1200Data);
            $disk->put($path1200, $webp1200Data);
            $disk->put($path800, $webp800Data);

            return $mainPath;
        } catch (Throwable $e) {
            Log::warning('PosterProcessor: Gagal memproses gambar: '.$e->getMessage(), [
                'exception' => $e,
                'file' => $file->getClientOriginalName(),
            ]);

            throw ValidationException::withMessages([
                'poster' => 'Gambar tidak bisa diproses. Coba file lain.',
            ]);
        }
    }

    /**
     * Hapus berkas poster beserta seluruh variannya dari disk publik.
     */
    public function deleteVariants(?string $path): void
    {
        if (! $path) {
            return;
        }

        $disk = Storage::disk(self::DISK);

        $path800 = preg_replace('/\.webp$/i', '_800.webp', $path);
        $path1200 = preg_replace('/\.webp$/i', '_1200.webp', $path);

        $toDelete = array_filter([$path, $path800, $path1200]);

        foreach ($toDelete as $filePath) {
            if ($disk->exists($filePath)) {
                $disk->delete($filePath);
            }
        }
    }

    /**
     * Buat canvas baru dengan ukuran target dan resample dari source.
     */
    protected function createResampledCanvas(GdImage $source, int $targetWidth, int $targetHeight, int $origWidth, int $origHeight): GdImage
    {
        $target = imagecreatetruecolor($targetWidth, $targetHeight);

        if (! $target instanceof GdImage) {
            throw new \RuntimeException('Gagal membuat canvas gambar GD.');
        }

        // Pertahankan transparansi (PNG / WebP)
        imagealphablending($target, false);
        imagesavealpha($target, true);
        $transparent = imagecolorallocatealpha($target, 255, 255, 255, 127);
        imagefilledrectangle($target, 0, 0, $targetWidth, $targetHeight, (int) $transparent);

        imagecopyresampled(
            $target,
            $source,
            0,
            0,
            0,
            0,
            $targetWidth,
            $targetHeight,
            $origWidth,
            $origHeight
        );

        return $target;
    }

    /**
     * Konversi canvas GD ke string biner WebP.
     */
    protected function encodeToWebp(GdImage $image): string
    {
        ob_start();
        $success = imagewebp($image, null, self::WEBP_QUALITY);
        $data = (string) ob_get_clean();

        if (! $success || $data === '') {
            throw new \RuntimeException('Gagal melakukan encoding WebP.');
        }

        return $data;
    }

    /**
     * Perbaiki rotasi/orientasi gambar berdasarkan tag EXIF jika ada.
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
     * Putar gambar dan hancurkan handle source lama.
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
