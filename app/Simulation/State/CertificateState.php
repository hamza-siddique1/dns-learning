<?php

namespace App\Simulation\State;

use App\Enums\CertificateIssuer;
use App\Simulation\Net;

final readonly class CertificateState
{
    /** @param list<string> $sans */
    public function __construct(
        public string $key,
        public string $commonName,
        public array $sans,
        public CertificateIssuer $issuer,
        public int $issuedAt,
        public int $expiresAt,
    ) {}

    public static function fromArray(array $data, int $now): self
    {
        $expiresAt = (int) ($data['expires_at'] ?? $now + ($data['expires_in_days'] ?? 90) * 86400);

        return new self(
            (string) $data['key'],
            $data['common_name'],
            array_values($data['sans'] ?? [$data['common_name']]),
            CertificateIssuer::from($data['issuer']),
            (int) ($data['issued_at'] ?? min($now, $expiresAt) - 90 * 86400),
            $expiresAt,
        );
    }

    /** Browsers match against the SAN list; the CN is only used when there is none. */
    public function covers(string $host): bool
    {
        foreach ($this->sans ?: [$this->commonName] as $name) {
            if (Net::hostMatches($name, $host)) {
                return true;
            }
        }

        return false;
    }
}
