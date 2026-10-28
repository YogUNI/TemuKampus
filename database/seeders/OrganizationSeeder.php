<?php

namespace Database\Seeders;

use App\Enums\OrganizationType;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\StudyProgram;
use Database\Seeders\Concerns\ReadsCsv;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class OrganizationSeeder extends Seeder
{
    use ReadsCsv;

    public function run(): void
    {
        $faculties = Faculty::query()->pluck('id', 'code');
        $studyPrograms = StudyProgram::query()->pluck('id', 'code');

        $created = 0;
        $skipped = [];

        foreach ($this->readCsv('organizations.csv') as $row) {
            $name = $row['name'];
            $type = OrganizationType::tryFrom($row['type']);

            if ($name === '' || $type === null) {
                $skipped[] = ($name ?: 'tanpa nama').' (tipe "'.$row['type'].'")';

                continue;
            }

            if (! $this->isVerified($row)) {
                $skipped[] = $name.' (verified=no)';

                continue;
            }

            Organization::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'type' => $type->value,
                    'faculty_id' => $faculties[$row['faculty_code']] ?? null,
                    'study_program_id' => $studyPrograms[$row['study_program_code']] ?? null,
                    'instagram' => $this->handle($row['instagram'] ?? ''),
                    'description' => $row['description'] !== '' ? $row['description'] : null,
                    'contact_email' => $row['contact_email'] !== '' ? $row['contact_email'] : null,
                    // `status` sengaja tidak diisi: default kolom `active`, dan
                    // penangguhan organisasi adalah keputusan Superadmin.
                ],
            );

            $created++;
        }

        $this->command?->info("OrganizationSeeder: {$created} organisasi (tanpa anggota).");

        if ($skipped !== []) {
            $this->command?->warn('Dilewati: '.implode(', ', $skipped));
        }
    }

    /**
     * Simpan handle tanpa `@` (format kolom `instagram`).
     */
    protected function handle(string $value): ?string
    {
        $value = ltrim(trim($value), '@');

        return $value !== '' ? $value : null;
    }
}
