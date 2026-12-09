<?php

namespace Database\Factories;

use App\Models\Domain;
use App\Models\LabInstance;
use App\Simulation\VirtualClock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Domain>
 */
class DomainFactory extends Factory
{
    public function definition(): array
    {
        return [
            'lab_instance_id' => LabInstance::factory(),
            'name' => fake()->unique()->domainWord().'.test',
            'registered' => true,
            'expires_at' => VirtualClock::START + 31536000,
            'nameservers' => ['ns1.clouddns.test', 'ns2.clouddns.test'],
            'dns_provider' => 'CloudDNS',
            'provider_nameservers' => ['ns1.clouddns.test', 'ns2.clouddns.test'],
            'has_zone' => true,
        ];
    }
}
