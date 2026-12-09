<?php

namespace App\Simulation\Dns;

/** The recursive resolver's memory. Serialisable so it can be stored per lab instance. */
final class DnsCache
{
    /** @param array<string, array{status: string, records: array, expires_at: int, nameserver: ?string}> $entries */
    public function __construct(private array $entries = []) {}

    public function get(string $name, string $type, int $now): ?array
    {
        $entry = $this->entries[$this->key($name, $type)] ?? null;

        return $entry !== null && $entry['expires_at'] > $now ? $entry : null;
    }

    public function put(string $name, string $type, string $status, array $records, int $expiresAt, ?string $nameserver = null): void
    {
        $this->entries[$this->key($name, $type)] = [
            'status' => $status,
            'records' => $records,
            'expires_at' => $expiresAt,
            'nameserver' => $nameserver,
        ];
    }

    public function prune(int $now): self
    {
        $this->entries = array_filter($this->entries, fn (array $e) => $e['expires_at'] > $now);

        return $this;
    }

    public function toArray(): array
    {
        return $this->entries;
    }

    private function key(string $name, string $type): string
    {
        return strtolower(rtrim($name, '.')).'|'.strtoupper($type);
    }
}
