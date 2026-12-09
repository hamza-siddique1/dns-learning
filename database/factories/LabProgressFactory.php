<?php

namespace Database\Factories;

use App\Enums\ProgressStatus;
use App\Models\Lab;
use App\Models\LabProgress;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LabProgress>
 */
class LabProgressFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'lab_id' => Lab::factory(),
            'status' => ProgressStatus::InProgress,
            'visits' => 1,
        ];
    }
}
