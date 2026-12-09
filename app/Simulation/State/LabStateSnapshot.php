<?php

namespace App\Simulation\State;

use App\Simulation\Net;

/**
 * A read-only picture of a student's simulated infrastructure.
 * It is the only input the engine reads (together with the clock and the DNS cache).
 */
final readonly class LabStateSnapshot
{
    /**
     * @param  list<DomainState>  $domains
     * @param  list<ServerState>  $servers
     */
    public function __construct(
        public array $domains,
        public array $servers,
        public int $propagationSeconds = 3600,
    ) {}

    /** Relative keys such as "expires_in_days" are resolved against $now. */
    public static function fromArray(array $data, int $now): self
    {
        return new self(
            array_map(fn (array $d) => DomainState::fromArray($d, $now), array_values($data['domains'] ?? [])),
            array_map(fn (array $s) => ServerState::fromArray($s, $now), array_values($data['servers'] ?? [])),
            (int) ($data['propagation_seconds'] ?? 3600),
        );
    }

    /** The most specific domain that owns a hostname. */
    public function domainFor(string $host): ?DomainState
    {
        $host = strtolower(rtrim($host, '.'));
        $match = null;

        foreach ($this->domains as $domain) {
            if (($host === $domain->name || str_ends_with($host, '.'.$domain->name))
                && ($match === null || strlen($domain->name) > strlen($match->name))) {
                $match = $domain;
            }
        }

        return $match;
    }

    /** The server the website is supposed to live on. */
    public function targetServer(): ?ServerState
    {
        foreach ($this->servers as $server) {
            if ($server->isTarget) {
                return $server;
            }
        }

        return $this->servers[0] ?? null;
    }

    public function serverByIp(string $ip): ?ServerState
    {
        $matches = array_values(array_filter(
            $this->servers,
            fn (ServerState $s) => Net::sameIp($s->ipv4, $ip) || Net::sameIp($s->ipv6, $ip),
        ));

        foreach ($matches as $server) {
            if ($server->isTarget) {
                return $server;
            }
        }

        return $matches[0] ?? null;
    }
}
