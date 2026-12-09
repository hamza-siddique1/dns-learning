<?php

namespace App\Simulation;

use App\Enums\RecordType;
use App\Simulation\Dns\DnsAnswer;
use App\Simulation\Dns\DnsCache;
use App\Simulation\State\DomainState;
use App\Simulation\State\LabStateSnapshot;

/**
 * Simulated DNS. Two views of the same world:
 *  - authoritative(): what the zone says right now
 *  - resolve():       what a public recursive resolver answers, with caching, TTLs
 *                     and nameserver propagation delay
 */
class DnsResolver
{
    public const RESOLVER_IP = '198.51.100.53';

    public const PARKING_IP = '198.51.100.200';

    public const PARKING_NAMESERVERS = ['ns1.parking.test', 'ns2.parking.test'];

    public const NEGATIVE_TTL = 300;

    private const MAX_CNAME_DEPTH = 8;

    public function __construct(
        private readonly LabStateSnapshot $snapshot,
        private readonly DnsCache $cache,
        private readonly int $now,
    ) {}

    public function cache(): DnsCache
    {
        return $this->cache;
    }

    public function resolve(string $name, string $type = 'A'): DnsAnswer
    {
        $name = strtolower(rtrim($name, '.'));
        $type = strtoupper($type);

        if ($entry = $this->cache->get($name, $type, $this->now)) {
            $remaining = $entry['expires_at'] - $this->now;

            return new DnsAnswer(
                $entry['status'],
                array_map(fn (array $r) => [...$r, 'ttl' => min($r['ttl'], $remaining)], $entry['records']),
                fromCache: true,
                nameserver: $entry['nameserver'],
                expiresIn: $remaining,
            );
        }

        $answer = $this->lookup($name, $type);

        // Failures to get an answer are not cached, so a fix is visible immediately.
        if (in_array($answer->status, [DnsAnswer::NOERROR, DnsAnswer::NXDOMAIN], true)) {
            $ttl = $answer->minTtl(self::NEGATIVE_TTL);
            $this->cache->put($name, $type, $answer->status, $answer->records, $this->now + $ttl, $answer->nameserver);

            return new DnsAnswer($answer->status, $answer->records, nameserver: $answer->nameserver, expiresIn: $ttl);
        }

        return $answer;
    }

    private function lookup(string $name, string $type): DnsAnswer
    {
        $domain = $this->snapshot->domainFor($name);

        if ($domain === null || ! $this->isActive($domain)) {
            return new DnsAnswer(DnsAnswer::NXDOMAIN);
        }

        foreach ($this->effectiveNameservers($domain) as $nameserver) {
            $answer = $this->queryNameserver($nameserver, $name, $type);

            if ($answer->status !== DnsAnswer::REFUSED) {
                return new DnsAnswer($answer->status, $answer->records, nameserver: $nameserver);
            }
        }

        return new DnsAnswer(DnsAnswer::SERVFAIL, nameserver: $this->effectiveNameservers($domain)[0] ?? null);
    }

    /** Ask one specific authoritative server, bypassing the cache (dig @server). */
    public function queryNameserver(string $nameserver, string $name, string $type = 'A'): DnsAnswer
    {
        $nameserver = strtolower(rtrim($nameserver, '.'));
        $name = strtolower(rtrim($name, '.'));
        $type = strtoupper($type);
        $domain = $this->snapshot->domainFor($name);

        if ($domain !== null && in_array($nameserver, $this->lower($domain->providerNameservers), true)) {
            return $domain->hasZone
                ? $this->authoritative($name, $type, $nameserver)
                : new DnsAnswer(DnsAnswer::REFUSED, nameserver: $nameserver);
        }

        // A parking provider answers every name with its advertising page.
        if ($domain !== null && in_array($nameserver, self::PARKING_NAMESERVERS, true)) {
            $records = $type === 'A'
                ? [['name' => $name, 'type' => 'A', 'value' => self::PARKING_IP, 'ttl' => 3600]]
                : [];

            return new DnsAnswer(DnsAnswer::NOERROR, $records, true, nameserver: $nameserver);
        }

        return new DnsAnswer(DnsAnswer::REFUSED, nameserver: $nameserver);
    }

    /** The zone's current content, as its own provider would answer it. */
    public function authoritative(string $name, string $type = 'A', ?string $nameserver = null, int $depth = 0): DnsAnswer
    {
        $name = strtolower(rtrim($name, '.'));
        $type = strtoupper($type);
        $domain = $this->snapshot->domainFor($name);

        if ($domain === null || ! $domain->hasZone) {
            return new DnsAnswer(DnsAnswer::REFUSED, nameserver: $nameserver);
        }

        $nameserver ??= $domain->providerNameservers[0] ?? null;
        $answer = fn (string $status, array $records = []) => new DnsAnswer($status, $records, true, nameserver: $nameserver);

        if ($depth > self::MAX_CNAME_DEPTH) {
            return $answer(DnsAnswer::SERVFAIL);
        }

        $relative = $domain->relativeName($name);
        $matches = $domain->recordsFor($relative);

        if ($matches === [] && $relative !== '@') {
            $hasChildren = array_filter($domain->records, fn ($r) => str_ends_with($r->name, '.'.$relative));
            $matches = $hasChildren ? [] : $domain->recordsFor('*');

            if ($matches === [] && ! $hasChildren) {
                return $answer(DnsAnswer::NXDOMAIN);
            }
        }

        $toArray = fn ($r) => [
            'name' => $name,
            'type' => $r->type->value,
            'value' => $r->value === '@' ? $domain->name : $r->value,
            'ttl' => $r->ttl,
            'priority' => $r->priority,
        ];

        $cname = array_values(array_filter($matches, fn ($r) => $r->type === RecordType::CNAME))[0] ?? null;

        if ($cname !== null && $type !== 'CNAME') {
            $record = $toArray($cname);

            // A target outside the simulated world has no addresses.
            if ($this->snapshot->domainFor($record['value']) === null) {
                return $answer(DnsAnswer::NOERROR, [$record]);
            }

            $target = $this->authoritative($record['value'], $type, null, $depth + 1);

            if ($target->status === DnsAnswer::REFUSED) {
                return $answer(DnsAnswer::NOERROR, [$record]);
            }

            return $answer($target->status, [$record, ...$target->records]);
        }

        $records = array_values(array_map($toArray, array_filter($matches, fn ($r) => $r->type->value === $type)));

        if ($type === 'NS' && $relative === '@' && $records === []) {
            $records = array_map(
                fn (string $ns) => ['name' => $name, 'type' => 'NS', 'value' => $ns, 'ttl' => 86400],
                $domain->providerNameservers,
            );
        }

        return $answer(DnsAnswer::NOERROR, $records);
    }

    public function isActive(DomainState $domain): bool
    {
        return $domain->registered && $domain->expiresAt > $this->now;
    }

    public function isPropagating(DomainState $domain): bool
    {
        return $this->propagationRemaining($domain) > 0;
    }

    public function propagationRemaining(DomainState $domain): int
    {
        if ($domain->nameserversChangedAt === null || $domain->previousNameservers === null) {
            return 0;
        }

        return max(0, $domain->nameserversChangedAt + $this->snapshot->propagationSeconds - $this->now);
    }

    /** The delegation the rest of the internet currently sees. */
    public function effectiveNameservers(DomainState $domain): array
    {
        return $this->lower($this->isPropagating($domain) ? $domain->previousNameservers : $domain->nameservers);
    }

    private function lower(array $names): array
    {
        return array_map(fn (string $n) => strtolower(rtrim($n, '.')), $names);
    }
}
