<?php

namespace Database\Factories;

use App\Enums\ApplicationStatus;
use App\Enums\OrganizationType;
use App\Models\OrganizerApplication;
use App\Models\User;
use Database\Factories\Concerns\FillsProtectedColumns;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganizerApplication>
 */
class OrganizerApplicationFactory extends Factory
{
    use FillsProtectedColumns;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'proposed_org_name' => 'UKM '.fake()->unique()->words(2, true),
            'proposed_org_type' => OrganizationType::Ukm->value,
            'reason' => fake()->paragraph(),
        ];
    }

    /**
     * `status` & `reviewed_*` hanya diubah aksi Superadmin.
     */
    public function configure(): static
    {
        return $this->withProtected(['status' => ApplicationStatus::Pending->value]);
    }

    public function approved(): static
    {
        return $this->withProtected([
            'status' => ApplicationStatus::Approved->value,
            'reviewed_at' => now(),
        ])->afterMaking(function (OrganizerApplication $application): void {
            $application->reviewed_by = User::factory()->superadmin()->create()->getKey();
        });
    }

    public function rejected(): static
    {
        return $this->withProtected([
            'status' => ApplicationStatus::Rejected->value,
            'reviewed_at' => now(),
            'review_note' => 'Dokumen pendirian organisasi belum lengkap.',
        ])->afterMaking(function (OrganizerApplication $application): void {
            $application->reviewed_by = User::factory()->superadmin()->create()->getKey();
        });
    }
}
