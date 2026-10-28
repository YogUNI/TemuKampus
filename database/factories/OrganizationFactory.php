<?php

namespace Database\Factories;

use App\Enums\OrganizationStatus;
use App\Enums\OrganizationType;
use App\Models\Faculty;
use App\Models\Organization;
use App\Models\StudyProgram;
use Database\Factories\Concerns\FillsProtectedColumns;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Organization>
 */
class OrganizationFactory extends Factory
{
    use FillsProtectedColumns;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = fake()->unique()->company();

        return [
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::lower(Str::random(5)),
            'type' => OrganizationType::Hima->value,
            'description' => fake()->paragraph(),
            'instagram' => '@'.Str::lower(preg_replace('/[^a-z0-9]/i', '', $name)),
            'contact_email' => fake()->unique()->safeEmail(),
        ];
    }

    /**
     * `status` dikendalikan Superadmin, bukan mass assignment.
     */
    public function configure(): static
    {
        return $this->withProtected(['status' => OrganizationStatus::Active->value]);
    }

    public function ofType(OrganizationType $type): static
    {
        return $this->state(['type' => $type->value]);
    }

    public function suspended(): static
    {
        return $this->withProtected(['status' => OrganizationStatus::Suspended->value]);
    }

    public function forFaculty(Faculty $faculty): static
    {
        return $this->state(['faculty_id' => $faculty->id]);
    }

    public function forStudyProgram(StudyProgram $studyProgram): static
    {
        return $this->state([
            'study_program_id' => $studyProgram->id,
            'faculty_id' => $studyProgram->faculty_id,
        ]);
    }
}
