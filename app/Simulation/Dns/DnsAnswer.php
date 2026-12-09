<?php

namespace App\Simulation\Dns;

final readonly class DnsAnswer
{
    public const NOERROR = 'NOERROR';

    public const NXDOMAIN = 'NXDOMAIN';

    public const SERVFAIL = 'SERVFAIL';

    public const REFUSED = 'REFUSED';

    /**
     * @param  list<array{name: string, type: string, value: string, ttl: int, priority?: ?int}>  $records
     * @param  ?string  $nameserver  the authoritative server the data came from
     */
    public function __construct(
        public string $status,
        public array $records = [],
        public bool $authoritative = false,
        public bool $fromCache = false,
        public ?string $nameserver = null,
        public ?int $expiresIn = null,
    ) {}

    /** @return list<string> */
    public function values(string $type): array
    {
        return array_values(array_map(
            fn (array $r) => $r['value'],
            array_filter($this->records, fn (array $r) => $r['type'] === $type),
        ));
    }

    /** @return list<string> */
    public function addresses(): array
    {
        return [...$this->values('A'), ...$this->values('AAAA')];
    }

    public function minTtl(int $fallback): int
    {
        return $this->records === [] ? $fallback : min(array_column($this->records, 'ttl'));
    }

    public function describe(): string
    {
        if ($this->records === []) {
            return $this->status === self::NOERROR ? 'NOERROR with no records (NODATA)' : $this->status;
        }

        return implode("\n", array_map(
            fn (array $r) => sprintf('%s.  %d  IN  %s  %s', $r['name'], $r['ttl'], $r['type'], $r['value']),
            $this->records,
        ));
    }
}
