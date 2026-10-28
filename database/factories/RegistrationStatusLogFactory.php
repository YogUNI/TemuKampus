<?php

namespace Database\Factories;

use App\Enums\RegistrationStatus;
use App\Models\Registration;
use App\Models\RegistrationStatusLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RegistrationStatusLog>
 */
class RegistrationStatusLogFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'registration_id' => Registration::factory(),
            'from_status' => RegistrationStatus::PendingVerification->value,
            'to_status' => RegistrationStatus::Confirmed->value,
            'actor_id' => User::factory(),
            'note' => null,
        ];
    }

    public function forRegistration(Registration $registration): static
    {
        return $this->state(['registration_id' => $registration->id]);
    }

    public function transition(RegistrationStatus $from, RegistrationStatus $to, ?User $actor = null): static
    {
        return $this->state([
            'from_status' => $from->value,
            'to_status' => $to->value,
            'actor_id' => $actor?->id,
        ]);
    }
}
