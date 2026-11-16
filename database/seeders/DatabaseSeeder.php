<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Data referensi selalu di-seed; data demo hanya di local/staging
     * (docs/06-DB-RULES-AND-EDGE-CASES.md §D).
     */
    public function run(): void
    {
        $this->call([
            FacultySeeder::class,
            StudyProgramSeeder::class,
            OrganizationSeeder::class,
            CategorySeeder::class,
            SuperadminSeeder::class,
        ]);

        if (app()->environment(['local', 'staging'])) {
            $this->call(DemoSeeder::class);
            // Poster demo dipasang setelah acara dibuat (katalog tanpa poster
            // membuat aplikasi mobile hanya menampilkan placeholder).
            $this->call(DemoPosterSeeder::class);
        } else {
            $this->command?->warn('DemoSeeder dilewati: hanya untuk local/staging.');
        }
    }
}
