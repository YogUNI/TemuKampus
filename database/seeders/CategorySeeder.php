<?php

namespace Database\Seeders;

use App\Models\Category;
use Database\Seeders\Concerns\ReadsCsv;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    use ReadsCsv;

    public function run(): void
    {
        $created = 0;

        foreach ($this->readCsv('categories.csv') as $row) {
            if ($row['slug'] === '') {
                continue;
            }

            Category::updateOrCreate(
                ['slug' => $row['slug']],
                [
                    'name' => $row['name'],
                    'sort_order' => (int) ($row['sort_order'] ?: 0),
                ],
            );

            $created++;
        }

        $this->command?->info("CategorySeeder: {$created} kategori.");
    }
}
