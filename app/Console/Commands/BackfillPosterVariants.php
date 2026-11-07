<?php

namespace App\Console\Commands;

use App\Enums\PosterVariant;
use App\Models\Event;
use App\Services\PosterProcessor;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Backfill varian poster untuk acara lama.
 *
 * Poster yang diunggah sebelum varian 600/240 ada hanya punya `_800` dan
 * `_1200`, sehingga aplikasi mobile tidak punya ukuran ringan untuk grid dan
 * thumbnail. Perintah ini menurunkan varian yang belum ada **tanpa mengubah**
 * `poster_path`, jadi web tetap berjalan seperti biasa.
 */
class BackfillPosterVariants extends Command
{
    /**
     * @var string
     */
    protected $signature = 'posters:variants
                            {--force : Tulis ulang semua varian, termasuk yang sudah ada}
                            {--chunk=100 : Jumlah acara per batch}
                            {--dry-run : Hitung saja tanpa menulis berkas}';

    /**
     * @var string
     */
    protected $description = 'Membuat varian poster 1200/800/600/240 untuk acara yang sudah ada (backfill aplikasi mobile)';

    public function handle(PosterProcessor $processor): int
    {
        $disk = Storage::disk('public');
        $force = (bool) $this->option('force');
        $isDryRun = (bool) $this->option('dry-run');
        $chunk = (int) $this->option('chunk');

        if ($chunk < 1) {
            $this->error('Ukuran batch harus berupa angka bulat positif (>= 1).');

            return self::FAILURE;
        }

        $created = 0;
        $skipped = 0;
        $failed = 0;

        Event::query()
            ->whereNotNull('poster_path')
            ->where('poster_path', '!=', '')
            ->orderBy('id')
            ->chunkById($chunk, function ($events) use ($processor, $disk, $force, $isDryRun, &$created, &$skipped, &$failed): void {
                foreach ($events as $event) {
                    $path = (string) $event->poster_path;
                    $needsWork = $force;

                    if (! $needsWork) {
                        foreach (PosterVariant::widths() as $width) {
                            $variantPath = preg_replace('/\.webp$/i', "_{$width}.webp", $path);

                            if (is_string($variantPath) && ! $disk->exists($variantPath)) {
                                $needsWork = true;
                                break;
                            }
                        }
                    }

                    if (! $needsWork) {
                        $skipped++;

                        continue;
                    }

                    if ($isDryRun) {
                        $created++;

                        continue;
                    }

                    $processor->generateVariantsFor($path) ? $created++ : $failed++;
                }
            });

        $label = $isDryRun ? '[DRY RUN] ' : '';

        $this->info(sprintf(
            '%sVarian poster: %d diproses, %d dilewati, %d gagal.',
            $label,
            $created,
            $skipped,
            $failed,
        ));

        if ($isDryRun) {
            $this->line('[DRY RUN] Tidak ada berkas yang ditulis.');
        }

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
