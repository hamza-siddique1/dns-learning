<?php

namespace Database\Factories;

use App\Models\LabInstance;
use App\Models\SimulationEvent;
use App\Simulation\VirtualClock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SimulationEvent>
 */
class SimulationEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'lab_instance_id' => LabInstance::factory(),
            'type' => 'visit',
            'message' => fake()->sentence(),
            'virtual_time' => VirtualClock::START,
        ];
    }
}
