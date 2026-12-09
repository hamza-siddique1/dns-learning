<?php

namespace Database\Factories;

use App\Models\Lab;
use App\Models\LabInstance;
use App\Models\User;
use App\Simulation\VirtualClock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LabInstance>
 */
class LabInstanceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'lab_id' => Lab::factory(),
            'virtual_time' => VirtualClock::START,
            'propagation_seconds' => 3600,
            'dns_cache' => [],
        ];
    }
}
