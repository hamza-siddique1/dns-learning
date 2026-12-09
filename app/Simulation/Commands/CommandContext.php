<?php

namespace App\Simulation\Commands;

use App\Simulation\Dns\DnsAnswer;
use App\Simulation\Dns\DnsCache;
use App\Simulation\DnsResolver;
use App\Simulation\Net;
use App\Simulation\State\LabStateSnapshot;

final readonly class CommandContext
{
    public DnsResolver $resolver;

    public function __construct(
        public LabStateSnapshot $snapshot,
        public int $now,
        public DnsCache $cache = new DnsCache,
    ) {
        $this->resolver = new DnsResolver($snapshot, $cache, $now);
    }

    /** A, falling back to AAAA, like the system resolver. */
    public function lookupAddress(string $host): ?string
    {
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return $host;
        }

        foreach (['A', 'AAAA'] as $type) {
            $answer = $this->resolver->resolve($host, $type);

            if ($answer->status === DnsAnswer::NOERROR && $answer->values($type) !== []) {
                return $answer->values($type)[0];
            }
        }

        return null;
    }

    /** Whether packets to this address get a reply. */
    public function isOnline(string $ip): bool
    {
        if (Net::isPrivate($ip)) {
            return false;
        }

        return $ip === DnsResolver::PARKING_IP || (bool) $this->snapshot->serverByIp($ip)?->isOnline();
    }
}
