<?php

namespace App\Services;

use App\Models\Event;
use finfo;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Service penyimpanan dan pengelolaan berkas bukti pembayaran (BR-08, BR-27, ARCHITECTURE §12, F-19).
 *
 * Menggunakan disk privat 'proofs' (storage/app/private/proofs).
 * Berkas tidak pernah diekspos langsung ke web, hanya dapat diakses melalui controller
 * dengan otorisasi Policy dan header keamanan ketat (nosniff, private cache).
 */
class ProofStorage
{
    /**
     * Nama disk filesystem privat untuk bukti transfer.
     */
    public const DISK = 'proofs';

    /**
     * Ukuran maksimal berkas dalam kilobyte (4 MB = 4096 KB).
     */
    public const MAX_KB = 4096;

    /**
     * Ukuran maksimal berkas dalam byte (4.194.304 byte).
     */
    public const MAX_BYTES = 4096 * 1024;

    /**
     * Lebar minimum gambar dalam piksel (F-19).
     */
    public const MIN_WIDTH = 300;

    /**
     * Tinggi minimum gambar dalam piksel (F-19).
     */
    public const MIN_HEIGHT = 300;

    /**
     * MIME types yang diizinkan (hanya format citra raster umum).
     */
    public const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
    ];

    /**
     * Pemetaan MIME ke ekstensi standar berkas.
     */
    protected const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Validasi dan simpan berkas bukti transfer ke disk privat (F-19, ARCHITECTURE §7.4 & §12).
     *
     * Berkas disimpan pada path: `{event_id}/{random_40}.{ext}`.
     * Mengembalikan array informasi berkas termasuk path dan checksum SHA-256.
     *
     * @param  UploadedFile  $file  Berkas yang diunggah dari form pendaftaran
     * @param  Event|int  $event  Model Event atau ID event bersangkutan
     * @return array{path: string, hash: string, mime: string, size: int}
     *
     * @throws ValidationException
     */
    public function store(UploadedFile $file, Event|int $event): array
    {
        $eventId = $event instanceof Event ? $event->id : (int) $event;

        $this->validateFile($file);

        $realPath = $file->getRealPath();
        if (! $realPath || ! file_exists($realPath)) {
            throw ValidationException::withMessages([
                'payment_proof' => 'Berkas bukti bayar tidak dapat dibaca dari server.',
            ]);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $realMime = (string) $finfo->file($realPath);

        $extension = self::MIME_EXTENSIONS[$realMime] ?? 'jpg';
        $randomName = Str::random(40).'.'.$extension;
        $relativePath = "{$eventId}/{$randomName}";

        // Hitung SHA-256 hash dari konten berkas untuk integritas dan deteksi duplikasi
        $hash = hash_file('sha256', $realPath);

        if (! is_string($hash)) {
            throw ValidationException::withMessages([
                'payment_proof' => 'Gagal menghitung checksum integritas berkas bukti bayar.',
            ]);
        }

        $size = (int) $file->getSize();

        // Simpan ke disk privat proofs
        $this->disk()->putFileAs((string) $eventId, $file, $randomName);

        return [
            'path' => $relativePath,
            'hash' => $hash,
            'mime' => $realMime,
            'size' => $size,
        ];
    }

    /**
     * Validasi berkas bukti bayar sesuai spesifikasi F-19 & ARCHITECTURE §12.
     *
     * @throws ValidationException
     */
    public function validateFile(UploadedFile $file): void
    {
        if (! $file->isValid()) {
            throw ValidationException::withMessages([
                'payment_proof' => 'Berkas bukti bayar gagal diunggah atau rusak.',
            ]);
        }

        $realPath = $file->getRealPath();
        if (! $realPath || ! file_exists($realPath)) {
            throw ValidationException::withMessages([
                'payment_proof' => 'Berkas bukti bayar tidak ditemukan pada server.',
            ]);
        }

        // 1. Cek ukuran berkas (maksimal 4 MB / 4096 KB)
        $fileSize = $file->getSize();
        if ($fileSize > self::MAX_BYTES || $fileSize <= 0) {
            throw ValidationException::withMessages([
                'payment_proof' => 'Ukuran berkas bukti bayar maksimal 4 MB.',
            ]);
        }

        // 2. Validasi MIME asli berkas (bukan hanya ekstensi kiriman pengguna)
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $realMime = (string) $finfo->file($realPath);

        if (! in_array($realMime, self::ALLOWED_MIMES, true)) {
            throw ValidationException::withMessages([
                'payment_proof' => 'Format berkas bukti bayar harus berupa JPG, PNG, atau WebP. Format SVG atau dokumen lain tidak diizinkan.',
            ]);
        }

        // 3. Validasi dimensi gambar (minimal 300x300 piksel)
        $imageInfo = @getimagesize($realPath);
        if (! $imageInfo || $imageInfo[0] < self::MIN_WIDTH || $imageInfo[1] < self::MIN_HEIGHT) {
            throw ValidationException::withMessages([
                'payment_proof' => 'Dimensi gambar bukti bayar minimal 300×300 piksel.',
            ]);
        }
    }

    /**
     * Hapus berkas bukti transfer dari disk privat.
     * Dipanggil saat pembatalan transaksi pendaftaran (rollback), penolakan, atau pembersihan rutin (BR-27).
     */
    public function delete(?string $path): bool
    {
        if ($path === null || trim($path) === '') {
            return false;
        }

        if ($this->disk()->exists($path)) {
            return $this->disk()->delete($path);
        }

        return false;
    }

    /**
     * Periksa apakah berkas bukti transfer ada di disk privat.
     */
    public function exists(?string $path): bool
    {
        if ($path === null || trim($path) === '') {
            return false;
        }

        return $this->disk()->exists($path);
    }

    /**
     * Ambil konten biner berkas bukti transfer.
     */
    public function get(?string $path): ?string
    {
        if ($path === null || ! $this->exists($path)) {
            return null;
        }

        return $this->disk()->get($path);
    }

    /**
     * Ambil ukuran berkas dalam byte.
     */
    public function size(?string $path): ?int
    {
        if ($path === null || ! $this->exists($path)) {
            return null;
        }

        return $this->disk()->size($path);
    }

    /**
     * Ambil tipe MIME berkas bukti transfer dari disk.
     */
    public function mime(?string $path): ?string
    {
        if ($path === null || ! $this->exists($path)) {
            return null;
        }

        return $this->disk()->mimeType($path) ?: null;
    }

    /**
     * Ambil full path pada filesystem lokal disk proofs.
     */
    public function fullPath(string $path): string
    {
        return $this->disk()->path($path);
    }

    /**
     * Hasilkan StreamedResponse aman untuk menampilkan atau mengunduh bukti transfer (ARCHITECTURE §12).
     *
     * Hanya boleh dipanggil setelah otorisasi Policy berhasil di controller.
     */
    public function response(string $path, ?string $downloadName = null): StreamedResponse
    {
        if (! $this->exists($path)) {
            abort(404, 'Berkas bukti bayar tidak ditemukan.');
        }

        $headers = [
            'Content-Disposition' => $downloadName ? "attachment; filename=\"{$downloadName}\"" : 'inline',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-transform, max-age=86400',
        ];

        return $this->disk()->response($path, $downloadName, $headers);
    }

    /**
     * Ambil instance disk filesystem privat.
     */
    public function disk(): Filesystem
    {
        return Storage::disk(self::DISK);
    }
}
