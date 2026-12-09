<?php

namespace Database\Factories;

use App\Enums\StageKey;
use App\Models\HintUsed;
use App\Models\LabInstance;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<HintUsed>
 */
class HintUsedFactory extends Factory
{
    public function definition(): array
    {
        return [
            'lab_instance_id' => LabInstance::factory(),
            'stage' => StageKey::Zone,
            'level' => 1,
        ];
    }
}
