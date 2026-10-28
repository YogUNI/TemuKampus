<?php

namespace Database\Factories;

use App\Enums\FormFieldType;
use App\Models\Event;
use App\Models\EventFormField;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<EventFormField>
 */
class EventFormFieldFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'event_id' => Event::factory(),
            'key' => 'field_'.fake()->unique()->word(),
            'label' => Str::title(fake()->words(2, true)),
            'type' => FormFieldType::Text->value,
            'is_required' => false,
            'sort_order' => 0,
        ];
    }

    /**
     * @param  array<int, string>  $options
     */
    public function select(array $options = ['Pilihan A', 'Pilihan B']): static
    {
        return $this->state([
            'type' => FormFieldType::Select->value,
            'options' => $options,
        ]);
    }

    public function required(): static
    {
        return $this->state(['is_required' => true]);
    }

    public function ordered(int $position): static
    {
        return $this->state(['sort_order' => $position]);
    }
}
