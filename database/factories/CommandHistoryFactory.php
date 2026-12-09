<?php

namespace Database\Factories;

use App\Models\CommandHistory;
use App\Models\LabInstance;
use App\Simulation\VirtualClock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CommandHistory>
 */
class CommandHistoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'lab_instance_id' => LabInstance::factory(),
            'command' => 'dig example.test',
            'output' => 'output',
            'exit_code' => 0,
            'virtual_time' => VirtualClock::START,
        ];
    }
}
