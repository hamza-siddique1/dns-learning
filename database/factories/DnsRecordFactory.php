<?php

namespace Database\Factories;

use App\Enums\RecordType;
use App\Models\DnsRecord;
use App\Models\Domain;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DnsRecord>
 */
class DnsRecordFactory extends Factory
{
    public function definition(): array
    {
        return [
            'domain_id' => Domain::factory(),
            'name' => '@',
            'type' => RecordType::A,
            'value' => '203.0.113.10',
            'ttl' => 3600,
        ];
    }
}
