<?php

namespace Database\Seeders;

use App\Models\Faculty;
use Database\Seeders\Concerns\ReadsCsv;
use Illuminate\Database\Seeder;

class FacultySeeder extends Seeder
{
    use ReadsCsv;

    public function run(): void
    {
        $created = 0;
        $skipped = [];

        foreach ($this->readCsv('faculties.csv') as $row) {
            if ($row['code'] === '') {
                continue;
            }

            if (! $this->isVerified($row)) {
                $skipped[] = $row['code'];

                continue;
            }

            Faculty::updateOrCreate(
                ['code' => $row['code']],
                ['name' => $row['name']],
            );

            $created++;
        }

        $this->command?->info("FacultySeeder: {$created} fakultas.");

        if ($skipped !== []) {
            $this->command?->warn('Dilewati (verified=no): '.implode(', ', $skipped));
        }
    }
}
