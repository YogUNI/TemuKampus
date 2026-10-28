<?php

namespace Database\Seeders\Concerns;

use RuntimeException;

trait ReadsCsv
{
    /**
     * Baca CSV di database/seeders/data/ menjadi array asosiatif.
     * Baris kosong dilewati; BOM UTF-8 dibuang dari header.
     *
     * @return array<int, array<string, string>>
     */
    protected function readCsv(string $file): array
    {
        $path = database_path('seeders/data/'.$file);

        if (! is_file($path)) {
            throw new RuntimeException("Berkas CSV tidak ditemukan: {$path}");
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new RuntimeException("Berkas CSV tidak bisa dibuka: {$path}");
        }

        $header = fgetcsv($handle);

        if ($header === false) {
            fclose($handle);

            return [];
        }

        $header = array_map(
            fn (mixed $column): string => trim(str_replace("\u{FEFF}", '', (string) $column)),
            $header,
        );

        $rows = [];

        while (($line = fgetcsv($handle)) !== false) {
            if ($line === [null]) {
                continue;
            }

            $line = array_pad($line, count($header), null);
            $row = [];

            foreach ($header as $index => $column) {
                $row[$column] = trim((string) ($line[$index] ?? ''));
            }

            if (implode('', $row) === '') {
                continue;
            }

            $rows[] = $row;
        }

        fclose($handle);

        return $rows;
    }

    /**
     * Kolom `verified` (opsional) menandai data yang belum dipastikan tim.
     * Baris seperti itu tidak di-seed agar katalog tidak memuat data keliru.
     *
     * @param  array<string, string>  $row
     */
    protected function isVerified(array $row): bool
    {
        return strtolower($row['verified'] ?? 'yes') !== 'no';
    }
}
