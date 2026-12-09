<?php

namespace Database\Factories;

use App\Enums\AppState;
use App\Enums\ServiceType;
use App\Models\Server;
use App\Models\VirtualHost;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<VirtualHost>
 */
class VirtualHostFactory extends Factory
{
    public function definition(): array
    {
        return [
            'server_id' => Server::factory(),
            'web_server' => ServiceType::Nginx,
            'server_name' => 'example.test',
            'aliases' => ['www.example.test'],
            'document_root' => '/var/www/example',
            'app_state' => AppState::Healthy,
            'uses_php' => false,
            'is_default' => false,
        ];
    }
}
