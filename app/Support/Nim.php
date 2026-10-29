<?php

namespace App\Support;

use App\Models\StudyProgram;
use InvalidArgumentException;

/**
 * Parser NIM Universitas Mercu Buana (docs/02-ARCHITECTURE.md §7.1).
 *
 * Format: 11 digit angka
 * - Digit 1..3: Kode program studi (BR-02)
 * - Digit 4..5: Dua digit terakhir tahun angkatan (20 + YY) (BR-03)
 * - Digit 6..11: Nomor urut mahasiswa
 *
 * Aturan bisnis:
 * - BR-01: Tepat 11 digit numerik.
 * - BR-02: 3 digit awal dicocokkan ke study_programs.code (jika tidak ada -> null).
 * - BR-03: Angkatan harus antara 2000 dan tahun berjalan (now()->year).
 * - E-02: Karakter spasi dan tanda hubung dibersihkan sebelum diurai.
 */
final class Nim
{
    private function __construct(
        public readonly string $value,
        public readonly string $programCode,
        public readonly int $cohortYear,
    ) {}

    /**
     * Bersihkan input dari spasi dan tanda hubung (E-02).
     */
    public static function sanitize(string $input): string
    {
        return (string) preg_replace('/[\s-]+/', '', trim($input));
    }

    /**
     * Coba urai string NIM. Mengembalikan instance Nim bila valid, atau null bila tidak (BR-01, BR-03).
     */
    public static function tryParse(?string $input, bool $sanitize = true): ?self
    {
        if ($input === null) {
            return null;
        }

        $clean = $sanitize ? self::sanitize($input) : $input;

        if (! preg_match('/^\d{11}$/', $clean)) {
            return null; // BR-01
        }

        $year = 2000 + (int) substr($clean, 3, 2); // BR-03
        $currentYear = (int) now()->year;

        if ($year < 2000 || $year > $currentYear) {
            return null;
        }

        return new self($clean, substr($clean, 0, 3), $year); // BR-02
    }

    /**
     * Urai NIM atau lempar InvalidArgumentException bila tidak valid.
     *
     * @throws InvalidArgumentException
     */
    public static function parse(string $input, bool $sanitize = true): self
    {
        return self::tryParse($input, $sanitize)
            ?? throw new InvalidArgumentException("NIM tidak valid: {$input}");
    }

    /**
     * Cek apakah string input merupakan format NIM yang sah.
     */
    public static function isValid(?string $input, bool $sanitize = true): bool
    {
        return self::tryParse($input, $sanitize) !== null;
    }

    /**
     * Ambil model Program Studi yang sesuai dari basis data (BR-02).
     * Mengembalikan null bila kode prodi belum terdaftar di sistem (E-01).
     */
    public function studyProgram(): ?StudyProgram
    {
        return StudyProgram::query()->where('code', $this->programCode)->first();
    }

    /**
     * Cek apakah kode program studi dikenali di tabel referensi study_programs.
     */
    public function isKnownProgram(): bool
    {
        return $this->studyProgram() !== null;
    }

    /**
     * Ambil nomor urut 6 digit terakhir NIM.
     */
    public function sequenceNumber(): string
    {
        return substr($this->value, 5, 6);
    }

    /**
     * Representasi string mengembalikan nilai NIM murni 11 digit.
     */
    public function __toString(): string
    {
        return $this->value;
    }
}
