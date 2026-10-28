<?php

namespace Database\Factories;

use App\Models\ModerationLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ModerationLog>
 */
class ModerationLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'actor_id' => User::factory()->superadmin(),
            'action' => 'event.hide',
            'target_type' => 'event',
            'target_id' => fake()->numberBetween(1, 50),
            'reason' => fake()->sentence(),
            'meta' => null,
        ];
    }

    public function hideEvent(int $eventId): static
    {
        return $this->state([
            'action' => 'event.hide',
            'target_type' => 'event',
            'target_id' => $eventId,
        ]);
    }

    public function suspendUser(int $userId): static
    {
        return $this->state([
            'action' => 'user.suspend',
            'target_type' => 'user',
            'target_id' => $userId,
        ]);
    }
}
