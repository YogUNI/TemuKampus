<?php

namespace App\Services;

use App\Enums\PosterVariant;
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
     * Rasio master poster: 4:5, sama dengan cropper panitia (1080x1350) dan
     * kanvas web aspect-[4/5]. Upload yang rasionya menyimpang (mis. lewat API
     * langsung tanpa cropper) dinormalisasi dengan center-crop agar semua
     * permukaan tetap menerima poster 4:5.
     */
    public const MASTER_RATIO = 0.8;

    /**
     * Toleransi selisih rasio sebelum gambar dianggap bukan 4:5.
     */
    public const RATIO_TOLERANCE = 0.01;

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

            // Normalisasi ke rasio master 4:5 sebelum menurunkan varian.
            $source = $this->normalizeMasterRatio($source);

            $origWidth = imagesx($source);
            $origHeight = imagesy($source);

            // Turunkan semua varian sekaligus (1200/800/600/240) secara
            // proporsional - tidak ada crop per varian, jadi poster tetap utuh.
            $encoded = [];

            foreach (PosterVariant::widths() as $width) {
                [$targetWidth, $targetHeight] = $this->targetDimensions($origWidth, $origHeight, $width);

                $canvas = $this->createResampledCanvas($source, $targetWidth, $targetHeight, $origWidth, $origHeight);
                $encoded[$width] = $this->encodeToWebp($canvas);
                imagedestroy($canvas);
            }

            imagedestroy($source);

            // Path penyimpanan
            $year = date('Y');
            $random = Str::random(40);
            $dir = "posters/{$year}";

            $mainPath = "{$dir}/{$random}.webp";

            $disk = Storage::disk(self::DISK);
            $disk->put($mainPath, $encoded[self::MAX_WIDTH]);

            foreach (PosterVariant::widths() as $width) {
                $disk->put("{$dir}/{$random}_{$width}.webp", $encoded[$width]);
            }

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
     * (Re)generate semua varian untuk poster yang SUDAH ada di disk, memakai
     * nama berkas yang sama sehingga `events.poster_path` tetap valid.
     *
     * Dipakai perintah `posters:variants` untuk membackfill poster lama yang
     * dibuat sebelum varian 600/240 dipakai aplikasi mobile.
     *
     * @return bool false bila berkas master tidak ada atau tidak bisa dibaca.
     */
    public function generateVariantsFor(string $storedPath): bool
    {
        $disk = Storage::disk(self::DISK);

        if (! $disk->exists($storedPath)) {
            return false;
        }

        $source = @imagecreatefromstring((string) $disk->get($storedPath));

        if (! $source instanceof GdImage) {
            return false;
        }

        $ratioBefore = imagesx($source) / max(1, imagesy($source));
        $source = $this->normalizeMasterRatio($source);

        $origWidth = imagesx($source);
        $origHeight = imagesy($source);

        $encoded = [];

        foreach (PosterVariant::widths() as $width) {
            [$targetWidth, $targetHeight] = $this->targetDimensions($origWidth, $origHeight, $width);

            $canvas = $this->createResampledCanvas($source, $targetWidth, $targetHeight, $origWidth, $origHeight);
            $encoded[$width] = $this->encodeToWebp($canvas);
            imagedestroy($canvas);
        }

        imagedestroy($source);

        foreach (PosterVariant::widths() as $width) {
            $variantPath = preg_replace('/\.webp$/i', "_{$width}.webp", $storedPath);

            if (is_string($variantPath)) {
                $disk->put($variantPath, $encoded[$width]);
            }
        }

        // Master yang bukan 4:5 ditulis ulang dalam rasio master supaya web dan
        // aplikasi menampilkan potongan poster yang identik.
        if (abs($ratioBefore - self::MASTER_RATIO) > self::RATIO_TOLERANCE) {
            $disk->put($storedPath, $encoded[self::MAX_WIDTH]);
        }

        return true;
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

        $toDelete = [$path];

        foreach (PosterVariant::widths() as $width) {
            $variantPath = preg_replace('/\.webp$/i', "_{$width}.webp", $path);

            if (is_string($variantPath)) {
                $toDelete[] = $variantPath;
            }
        }

        foreach ($toDelete as $filePath) {
            if ($disk->exists($filePath)) {
                $disk->delete($filePath);
            }
        }
    }

    /**
     * Hitung dimensi varian tanpa memperbesar gambar di atas resolusi aslinya.
     *
     * @return array{0: int, 1: int}
     */
    protected function targetDimensions(int $origWidth, int $origHeight, int $targetWidth): array
    {
        if ($origWidth <= $targetWidth) {
            return [$origWidth, $origHeight];
        }

        $targetHeight = (int) max(1, round($origHeight * ($targetWidth / $origWidth)));

        return [$targetWidth, $targetHeight];
    }

    /**
     * Paksa gambar ke rasio master 4:5 dengan center-crop.
     *
     * Poster yang masuk lewat cropper panitia sudah 4:5 sehingga fungsi ini
     * tidak melakukan apa pun. Jaring pengamannya untuk unggahan yang melewati
     * cropper (mis. API mobile): tanpa normalisasi, satu poster 16:9 akan
     * terpotong berbeda di tiap permukaan.
     */
    protected function normalizeMasterRatio(GdImage $source): GdImage
    {
        $width = imagesx($source);
        $height = imagesy($source);

        if ($width < 1 || $height < 1) {
            return $source;
        }

        $ratio = $width / $height;

        if (abs($ratio - self::MASTER_RATIO) <= self::RATIO_TOLERANCE) {
            return $source;
        }

        if ($ratio > self::MASTER_RATIO) {
            // Terlalu lebar: potong sisi kiri/kanan secara simetris.
            $cropWidth = (int) max(1, round($height * self::MASTER_RATIO));
            $sourceX = (int) floor(($width - $cropWidth) / 2);
            $sourceY = 0;
            $sourceW = $cropWidth;
            $sourceH = $height;
        } else {
            // Terlalu tinggi: potong atas/bawah secara simetris.
            $cropHeight = (int) max(1, round($width / self::MASTER_RATIO));
            $sourceX = 0;
            $sourceY = (int) floor(($height - $cropHeight) / 2);
            $sourceW = $width;
            $sourceH = $cropHeight;
        }

        $cropped = imagecreatetruecolor($sourceW, $sourceH);

        if (! $cropped instanceof GdImage) {
            throw new \RuntimeException('Gagal membuat canvas normalisasi rasio poster.');
        }

        imagealphablending($cropped, false);
        imagesavealpha($cropped, true);
        imagecopy($cropped, $source, 0, 0, $sourceX, $sourceY, $sourceW, $sourceH);
        imagedestroy($source);

        return $cropped;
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
