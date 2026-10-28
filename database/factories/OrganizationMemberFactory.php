<?php

namespace Database\Factories;

use App\Enums\OrganizationRole;
use App\Models\Organization;
use App\Models\OrganizationMember;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrganizationMember>
 */
class OrganizationMemberFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'user_id' => User::factory(),
            'role' => OrganizationRole::Staff->value,
        ];
    }

    public function owner(): static
    {
        return $this->state(['role' => OrganizationRole::Owner->value]);
    }

    public function staff(): static
    {
        return $this->state(['role' => OrganizationRole::Staff->value]);
    }
}
