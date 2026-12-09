<?php

namespace App\Simulation\State;

use App\Enums\RecordType;

final readonly class DomainState
{
    /**
     * @param  list<string>  $nameservers  what is set at the registrar
     * @param  list<string>  $providerNameservers  nameservers of the provider holding the zone
     * @param  list<RecordState>  $records
     */
    public function __construct(
        public string $name,
        public bool $registered,
        public int $expiresAt,
        public array $nameservers,
        public ?array $previousNameservers,
        public ?int $nameserversChangedAt,
        public string $dnsProvider,
        public array $providerNameservers,
        public bool $hasZone,
        public array $records,
    ) {}

    public static function fromArray(array $data, int $now): self
    {
        $changedAt = $data['nameservers_changed_at']
            ?? (isset($data['nameservers_changed_ago']) ? $now - $data['nameservers_changed_ago'] : null);

        return new self(
            strtolower($data['name']),
            (bool) ($data['registered'] ?? true),
            (int) ($data['expires_at'] ?? $now + ($data['expires_in_days'] ?? 365) * 86400),
            array_values($data['nameservers']),
            $data['previous_nameservers'] ?? null,
            $changedAt === null ? null : (int) $changedAt,
            $data['dns_provider'],
            array_values($data['provider_nameservers']),
            (bool) ($data['has_zone'] ?? true),
            array_map(RecordState::fromArray(...), array_values($data['records'] ?? [])),
        );
    }

    /** Fully qualified name -> name relative to this zone ('@' for the root). */
    public function relativeName(string $fqdn): string
    {
        $fqdn = strtolower(rtrim($fqdn, '.'));

        return $fqdn === $this->name ? '@' : substr($fqdn, 0, -strlen($this->name) - 1);
    }

    public function fqdn(string $relative): string
    {
        return $relative === '@' ? $this->name : $relative.'.'.$this->name;
    }

    /** @return list<RecordState> */
    public function recordsFor(string $relative, ?RecordType $type = null): array
    {
        return array_values(array_filter(
            $this->records,
            fn (RecordState $r) => $r->name === $relative && ($type === null || $r->type === $type),
        ));
    }
}
