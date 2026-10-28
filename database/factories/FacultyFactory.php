<?php

namespace Database\Factories;

use App\Models\Faculty;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Faculty>
 */
class FacultyFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = 'Fakultas '.fake()->unique()->words(2, true);

        return [
            'code' => fake()->unique()->bothify('F##'),
            'name' => Str::title($name),
        ];
    }
}
