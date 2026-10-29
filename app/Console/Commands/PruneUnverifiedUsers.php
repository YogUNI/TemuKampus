<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PruneUnverifiedUsers extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'users:prune-unverified
                            {--days= : Jumlah hari belum verifikasi (default dari config temukampus.unverified_prune_days)}
                            {--dry-run : Menjalankan simulasi pembersihan tanpa menghapus baris dari database}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Menghapus akun yang belum memverifikasi email lebih dari 7 hari dan belum memiliki event atau pendaftaran (BR-29, F-35)';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $daysOption = $this->option('days');
        $days = $daysOption !== null ? (int) $daysOption : (int) config('temukampus.unverified_prune_days', 7);

        if ($days < 1) {
            $this->error('Jumlah hari harus berupa angka bulat positif (>= 1).');

            return self::FAILURE;
        }

        $cutoff = Carbon::now()->subDays($days);
        $isDryRun = (bool) $this->option('dry-run');

        $query = User::query()
            ->whereNull('email_verified_at')
            ->where('created_at', '<=', $cutoff)
            ->where('role', Role::User)
            ->doesntHave('registrations')
            ->doesntHave('createdEvents')
            ->doesntHave('memberships')
            ->doesntHave('organizerApplications');

        $totalFound = (clone $query)->count();

        if ($totalFound === 0) {
            $this->info("Tidak ada akun belum terverifikasi yang memenuhi kriteria pembersihan (> {$days} hari, dibuat sebelum {$cutoff->toDateTimeString()}).");

            return self::SUCCESS;
        }

        if ($isDryRun) {
            $this->warn("[DRY RUN] Ditemukan {$totalFound} akun belum terverifikasi (> {$days} hari) yang memenuhi syarat untuk dihapus:");

            $sampleUsers = (clone $query)->limit(20)->get(['id', 'name', 'email', 'nim', 'created_at']);
            $this->table(
                ['ID', 'Nama', 'Email', 'NIM', 'Dibuat Pada'],
                $sampleUsers->map(fn (User $u) => [
                    $u->id,
                    $u->name,
                    $u->email,
                    $u->nim ?? '-',
                    $u->created_at?->toDateTimeString() ?? '-',
                ])
            );

            if ($totalFound > 20) {
                $this->line('... dan '.($totalFound - 20).' akun lainnya.');
            }

            $this->info('[DRY RUN] Tidak ada data yang dihapus dari database.');

            return self::SUCCESS;
        }

        $deletedCount = 0;

        $query->chunkById(100, function ($users) use (&$deletedCount) {
            foreach ($users as $user) {
                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $user->getAuthIdentifier())->delete();
                }

                if (Schema::hasTable('password_reset_tokens')) {
                    DB::table('password_reset_tokens')->where('email', $user->email)->delete();
                }

                $user->delete();
                $deletedCount++;
            }
        });

        Log::info("users:prune-unverified: berhasil membersihkan {$deletedCount} akun belum terverifikasi (> {$days} hari).");
        $this->info("Berhasil membersihkan {$deletedCount} akun belum terverifikasi (> {$days} hari).");

        return self::SUCCESS;
    }
}

