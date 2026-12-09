<?php

namespace Database\Factories;

use App\Enums\ServerStatus;
use App\Models\LabInstance;
use App\Models\Server;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Server>
 */
class ServerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'lab_instance_id' => LabInstance::factory(),
            'key' => fake()->unique()->slug(2),
            'name' => 'web-01',
            'ipv4' => '203.0.113.'.fake()->numberBetween(1, 254),
            'status' => ServerStatus::Running,
            'network_reachable' => true,
            'is_target' => true,
        ];
    }
}
