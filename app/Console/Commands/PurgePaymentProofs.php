<?php

namespace App\Console\Commands;

use App\Models\Event;
use App\Models\Registration;
use App\Services\ProofStorage;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * Retensi bukti pembayaran (BR-27, docs/02-ARCHITECTURE.md §16.3).
 *
 * Berkas bukti transfer dihapus `proof_retention_days` hari setelah acara
 * berakhir. Baris pendaftaran tetap ada — yang dikosongkan hanya kolom
 * `payment_proof_path`, sehingga riwayat dan laporan acara tidak hilang.
 *
 * Hash berkas sengaja tidak dikosongkan: nilainya hanya dipakai untuk mendeteksi
 * unggahan ganda saat pendaftaran, dan tidak bisa dipakai membuka isi berkas.
 */
class PurgePaymentProofs extends Command
{
    /**
     * @var string
     */
    protected $signature = 'proofs:purge
                            {--days= : Umur retensi dalam hari (default dari config temukampus.proof_retention_days)}
                            {--dry-run : Tampilkan calon berkas yang dihapus tanpa menyentuh apa pun}
                            {--chunk=200 : Jumlah baris per batch}';

    /**
     * @var string
     */
    protected $description = 'Menghapus berkas bukti pembayaran acara yang sudah berakhir melewati masa retensi (BR-27)';

    public function handle(ProofStorage $storage): int
    {
        $daysOption = $this->option('days');
        $days = $daysOption !== null ? (int) $daysOption : (int) config('temukampus.proof_retention_days', 90);

        if ($days < 1) {
            $this->error('Umur retensi harus berupa angka bulat positif (>= 1 hari).');

            return self::FAILURE;
        }

        $chunk = (int) $this->option('chunk');

        if ($chunk < 1) {
            $this->error('Ukuran batch harus berupa angka bulat positif (>= 1).');

            return self::FAILURE;
        }

        $cutoff = Carbon::now()->subDays($days);
        $isDryRun = (bool) $this->option('dry-run');

        $query = $this->purgeableQuery($cutoff);
        $total = (clone $query)->count();

        if ($total === 0) {
            $this->info("Tidak ada bukti pembayaran yang melewati masa retensi {$days} hari (acara berakhir sebelum {$cutoff->toDateTimeString()}).");

            return self::SUCCESS;
        }

        if ($isDryRun) {
            $this->warn("[DRY RUN] {$total} bukti pembayaran melewati masa retensi {$days} hari (acara berakhir sebelum {$cutoff->toDateTimeString()}):");

            $sample = (clone $query)
                ->with('event:id,title,end_at')
                ->limit(20)
                ->get(['id', 'event_id', 'ticket_code', 'payment_proof_path']);

            $this->table(
                ['ID', 'Kode Tiket', 'Acara', 'Berakhir', 'Berkas'],
                $sample->map(fn (Registration $registration): array => [
                    $registration->id,
                    $registration->ticket_code,
                    $registration->event->title,
                    $registration->event->end_at?->toDateTimeString() ?? '-',
                    $registration->payment_proof_path,
                ])->all()
            );

            if ($total > $sample->count()) {
                $this->line('... dan '.($total - $sample->count()).' pendaftaran lainnya.');
            }

            $this->info('[DRY RUN] Tidak ada berkas maupun baris database yang diubah.');

            return self::SUCCESS;
        }

        $purged = 0;
        $missing = 0;

        $query->chunkById($chunk, function ($registrations) use ($storage, &$purged, &$missing): void {
            foreach ($registrations as $registration) {
                $path = $registration->payment_proof_path;

                if ($path === null || $path === '') {
                    continue;
                }

                if (! $storage->exists($path)) {
                    $missing++;
                } elseif ($storage->delete($path)) {
                    $purged++;
                }

                // Path tetap dikosongkan walau berkasnya sudah tidak ada, supaya
                // baris tidak terus muncul di antrean purge berikutnya.
                $registration->forceFill(['payment_proof_path' => null])->saveQuietly();
            }
        });

        $summary = "proofs:purge: {$purged} berkas dihapus, {$missing} path tanpa berkas, retensi {$days} hari (batas {$cutoff->toDateTimeString()}).";

        Log::info($summary);
        $this->info($summary);

        return self::SUCCESS;
    }

    /**
     * Pendaftaran yang acaranya sudah berakhir melewati batas retensi dan masih
     * menyimpan path bukti. Acara yang di-soft-delete tetap ikut dibersihkan.
     *
     * @return Builder<Registration>
     */
    private function purgeableQuery(Carbon $cutoff): Builder
    {
        return Registration::query()
            ->whereNotNull('payment_proof_path')
            ->where('payment_proof_path', '!=', '')
            ->whereHas('event', function (Builder $query) use ($cutoff): void {
                /** @var Builder<Event> $query */
                $query->withTrashed()->whereNotNull('end_at')->where('end_at', '<=', $cutoff);
            });
    }
}
