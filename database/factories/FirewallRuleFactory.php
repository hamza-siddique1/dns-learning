<?php

namespace Database\Factories;

use App\Enums\FirewallAction;
use App\Models\FirewallRule;
use App\Models\Server;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FirewallRule>
 */
class FirewallRuleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'server_id' => Server::factory(),
            'port' => fake()->unique()->numberBetween(1, 65535),
            'action' => FirewallAction::Allow,
        ];
    }
}
