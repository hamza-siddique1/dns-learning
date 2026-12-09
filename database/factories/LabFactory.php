<?php

namespace Database\Factories;

use App\Models\Lab;
use Database\Seeders\Labs\BaseState;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lab>
 */
class LabFactory extends Factory
{
    public function definition(): array
    {
        return [
            'slug' => fake()->unique()->slug(3),
            'title' => fake()->sentence(3),
            'difficulty' => 'Beginner',
            'position' => fake()->numberBetween(1, 100),
            'xp' => 100,
            'guided' => false,
            'story' => fake()->paragraph(),
            'goal' => fake()->sentence(),
            'explanation' => fake()->paragraph(),
            'required_urls' => ['https://example.test/'],
            'starting_state' => BaseState::healthy('example.test'),
            'faults' => [],
            'expected_state' => [],
            'hints' => [],
        ];
    }
}
