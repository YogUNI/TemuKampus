<?php

namespace Database\Factories;

use App\Enums\Audience;
use App\Enums\EventFormat;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\Registration;
use App\Models\StudyProgram;
use App\Models\User;
use Database\Factories\Concerns\FillsProtectedColumns;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @extends Factory<Event>
 */
class EventFactory extends Factory
{
    use FillsProtectedColumns;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $startAt = fake()->dateTimeBetween('+3 days', '+2 months');
        $title = 'Seminar '.fake()->unique()->words(3, true);

        return [
            'organization_id' => Organization::factory(),
            'created_by' => User::factory(),
            'title' => Str::title($title),
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(6)),
            'summary' => fake()->sentence(14),
            'description' => fake()->paragraphs(3, true),
            'format' => EventFormat::Offline->value,
            'location_name' => 'Gedung '.fake()->randomElement(['A', 'B', 'C', 'D'])
                .' Ruang '.fake()->numberBetween(101, 405),
            'location_address' => 'Kampus Meruya, Jl. Meruya Selatan No. 1, Jakarta Barat',
            'start_at' => $startAt,
            'end_at' => (clone $startAt)->modify('+3 hours'),
            'quota' => 50,
            'is_paid' => false,
            'price' => 0,
            'use_unique_code' => false,
            'skp_points' => null,
            'certificate_provided' => false,
            'audience' => Audience::UmbOnly->value,
        ];
    }

    /**
     * `status`, `published_at`, dan `hidden_*` hanya diubah Action/Moderasi.
     */
    public function configure(): static
    {
        return $this->withProtected(['status' => EventStatus::Draft->value]);
    }

    public function draft(): static
    {
        return $this->withProtected([
            'status' => EventStatus::Draft->value,
            'published_at' => null,
        ]);
    }

    public function published(): static
    {
        return $this->withProtected([
            'status' => EventStatus::Published->value,
            'published_at' => now()->subDay(),
        ]);
    }

    public function cancelled(): static
    {
        return $this->withProtected([
            'status' => EventStatus::Cancelled->value,
            'cancelled_at' => now()->subDay(),
            'cancellation_reason' => 'Acara dibatalkan karena kendala teknis dan logistik tempat.',
        ]);
    }

    /**
     * Disembunyikan Superadmin: tetap `published`, tapi hilang dari katalog.
     */
    public function hidden(): static
    {
        return $this->published()->withProtected([
            'hidden_at' => now(),
            'hidden_reason' => 'Dilaporkan karena judul menyesatkan.',
        ]);
    }

    public function paid(int $price = 25_000, bool $uniqueCode = true): static
    {
        return $this->state([
            'is_paid' => true,
            'price' => $price,
            'use_unique_code' => $uniqueCode,
            'payment_bank_name' => 'BCA',
            'payment_account_number' => fake()->numerify('##########'),
            'payment_account_name' => 'Kemahasiswaan UMB',
        ]);
    }

    public function free(): static
    {
        return $this->state([
            'is_paid' => false,
            'price' => 0,
            'use_unique_code' => false,
        ]);
    }

    public function online(): static
    {
        return $this->state([
            'format' => EventFormat::Online->value,
            'location_name' => null,
            'location_address' => null,
            'online_url' => 'https://zoom.us/j/'.fake()->numerify('##########'),
        ]);
    }

    public function hybrid(): static
    {
        return $this->state([
            'format' => EventFormat::Hybrid->value,
            'online_url' => 'https://zoom.us/j/'.fake()->numerify('##########'),
        ]);
    }

    public function ended(): static
    {
        return $this->published()->state([
            'start_at' => now()->subDays(4),
            'end_at' => now()->subDays(4)->addHours(3),
        ]);
    }

    public function ongoing(): static
    {
        return $this->published()->state([
            'start_at' => now()->subHour(),
            'end_at' => now()->addHours(2),
            'registration_close_at' => now()->addDay(),
        ]);
    }

    public function withoutQuota(): static
    {
        return $this->state(['quota' => null]);
    }

    /**
     * Jendela pendaftaran belum dibuka.
     */
    public function windowNotOpen(): static
    {
        return $this->published()->state(['registration_open_at' => now()->addDays(3)]);
    }

    /**
     * Jendela pendaftaran sudah ditutup, acara belum mulai.
     */
    public function windowClosed(): static
    {
        return $this->published()->state(['registration_close_at' => now()->subDay()]);
    }

    /**
     * Audience `restricted`: fakultas/prodi (OR) lalu rentang angkatan (AND).
     *
     * @param  array<int, Faculty|int>  $faculties
     * @param  array<int, StudyProgram|int>  $studyPrograms
     */
    public function restrictedTo(
        array $faculties = [],
        array $studyPrograms = [],
        ?int $cohortMin = null,
        ?int $cohortMax = null,
    ): static {
        return $this->state([
            'audience' => Audience::Restricted->value,
            'cohort_min' => $cohortMin,
            'cohort_max' => $cohortMax,
        ])->afterCreating(function (Event $event) use ($faculties, $studyPrograms): void {
            $event->faculties()->sync($this->ids($faculties));
            $event->studyPrograms()->sync($this->ids($studyPrograms));
        });
    }

    /**
     * Kuota habis: diisi pendaftaran `confirmed` sebanyak kuota.
     */
    public function full(int $seats = 5): static
    {
        return $this->published()
            ->state(['quota' => $seats])
            ->afterCreating(function (Event $event) use ($seats): void {
                Registration::factory()
                    ->count($seats)
                    ->confirmed()
                    ->create(['event_id' => $event->id]);
            });
    }

    /**
     * @param  array<int, Model|int>  $models
     * @return array<int, int>
     */
    protected function ids(array $models): array
    {
        return array_map(
            fn (Model|int $model): int => $model instanceof Model ? $model->getKey() : $model,
            $models,
        );
    }
}
