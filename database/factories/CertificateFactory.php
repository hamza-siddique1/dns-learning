<?php

namespace Database\Factories;

use App\Enums\CertificateIssuer;
use App\Models\Certificate;
use App\Models\Server;
use App\Simulation\VirtualClock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Certificate>
 */
class CertificateFactory extends Factory
{
    public function definition(): array
    {
        return [
            'server_id' => Server::factory(),
            'common_name' => 'example.test',
            'sans' => ['example.test', 'www.example.test'],
            'issuer' => CertificateIssuer::LetsEncrypt,
            'issued_at' => VirtualClock::START - 86400,
            'expires_at' => VirtualClock::START + 7776000,
        ];
    }
}
