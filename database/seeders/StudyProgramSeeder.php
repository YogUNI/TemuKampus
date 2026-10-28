<?php

namespace Database\Seeders;

use App\Models\Faculty;
use App\Models\StudyProgram;
use Database\Seeders\Concerns\ReadsCsv;
use Illuminate\Database\Seeder;

class StudyProgramSeeder extends Seeder
{
    use ReadsCsv;

    public function run(): void
    {
        $faculties = Faculty::query()->pluck('id', 'code');

        $created = 0;
        $skipped = [];

        foreach ($this->readCsv('study_programs.csv') as $row) {
            if ($row['code'] === '') {
                continue;
            }

            $facultyId = $faculties[$row['faculty_code']] ?? null;

            if (! $this->isVerified($row) || $facultyId === null) {
                $skipped[] = $row['code'].' ('.($row['faculty_code'] ?: 'fakultas kosong').')';

                continue;
            }

            StudyProgram::updateOrCreate(
                ['code' => $row['code']],
                [
                    'faculty_id' => $facultyId,
                    'name' => $row['name'],
                    'degree_level' => $row['degree_level'] !== '' ? $row['degree_level'] : null,
                    'is_active' => true,
                ],
            );

            $created++;
        }

        $this->command?->info("StudyProgramSeeder: {$created} program studi.");

        if ($skipped !== []) {
            $this->command?->warn('Dilewati (verified=no / fakultas tidak ada): '.implode(', ', $skipped));
        }
    }
}
