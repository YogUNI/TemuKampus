<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Services\PosterProcessor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Memasang poster demo (4:5, 1080x1350) ke acara published.
 *
 * Kenapa seeder terpisah: `DemoSeeder` membuat 16 acara published tanpa poster,
 * sehingga katalog dan aplikasi mobile hanya menampilkan placeholder. Berkas
 * poster disimpan di `database/seeders/data/posters` (sumber), lalu disalin ke
 * disk `public` saat seeding agar `migrate:fresh --seed` tetap menghasilkan
 * katalog yang berisi.
 */
class DemoPosterSeeder extends Seeder
{
    public function run(): void
    {
        $source = database_path('seeders/data/posters');
        $manifestPath = $source.'/manifest.json';

        if (! File::exists($manifestPath)) {
            $this->command?->warn('Manifest poster demo tidak ditemukan, dilewati.');

            return;
        }

        $manifest = json_decode(File::get($manifestPath), true) ?: [];
        $processor = app(PosterProcessor::class);
        $disk = Storage::disk('public');
        $dipasang = 0;

        foreach ($manifest as $entry) {
            $event = Event::where('slug', $entry['slug'])->first();

            if (! $event) {
                continue;
            }

            $berkas = $source.'/'.$entry['file'];

            if (! File::exists($berkas)) {
                continue;
            }

            // Idempoten: hanya isi acara yang belum punya poster.
            if ($event->poster_path && $disk->exists($event->poster_path)) {
                continue;
            }

            $tujuan = 'posters/demo/'.$entry['file'];
            $disk->put($tujuan, File::get($berkas));

            $event->forceFill(['poster_path' => $tujuan])->save();
            $processor->generateVariantsFor($tujuan);

            $dipasang++;
        }

        $this->command?->info("Poster demo terpasang: {$dipasang}");
    }
}
