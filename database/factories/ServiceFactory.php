<?php

namespace Database\Factories;

use App\Enums\ServiceStatus;
use App\Enums\ServiceType;
use App\Models\Server;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Service>
 */
class ServiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'server_id' => Server::factory(),
            'type' => ServiceType::Nginx,
            'status' => ServiceStatus::Running,
            'ports' => [80, 443],
        ];
    }
}
