<?php

namespace App\Simulation\Stages;

use App\Enums\StageKey;
use App\Simulation\Dns\DnsAnswer;
use App\Simulation\PipelineContext;
use App\Simulation\StageResult;

class DnsZoneStage extends BaseStage
{
    public function key(): StageKey
    {
        return StageKey::Zone;
    }

    public function checks(): string
    {
        return 'Does the zone exist and hold an A, AAAA or CNAME record for this hostname?';
    }

    public function run(PipelineContext $context): StageResult
    {
        $domain = $context->domain;
        $host = $context->request->host;
        $relative = $domain->relativeName($host);
        $server = $context->snapshot->targetServer();
        $query = "$ dig @{$domain->providerNameservers[0]} {$host}\n";

        if (! $domain->hasZone) {
            return $this->fail(
                $query.';; ->>HEADER<<- status: REFUSED',
                "There is no zone for {$domain->name} at {$domain->dnsProvider}. The provider refuses to answer for a domain it does not hold.",
                [
                    'Before there can be records, there has to be somewhere to put them.',
                    'Look at the DNS panel: does a zone exist?',
                    "Create the zone for {$domain->name}, then add an A record for \"{$relative}\" pointing to {$server?->ipv4}.",
                ],
            );
        }

        $a = $context->resolver->authoritative($host, 'A');
        $aaaa = $context->resolver->authoritative($host, 'AAAA');

        if ($a->addresses() !== [] || $aaaa->addresses() !== []) {
            $records = array_unique(array_filter([$a->describe(), $aaaa->addresses() !== [] ? $aaaa->describe() : null]));

            return $this->pass(
                $query.";; status: NOERROR, flags: qr aa\n".implode("\n", $records),
                "The zone has a record that leads {$host} to an address.",
            );
        }

        $cnames = $a->values('CNAME');

        if ($cnames !== []) {
            return $this->fail(
                $query.";; status: {$a->status}\n".$a->describe(),
                "{$host} is an alias (CNAME) for ".end($cnames).', but that target has no address record, so the chain leads nowhere.',
                [
                    'Follow the alias. Where does it end up?',
                    'A CNAME is only as good as the name it points to.',
                    "Point the CNAME at {$domain->name}, or replace it with an A record to {$server?->ipv4}.",
                ],
            );
        }

        return $this->fail(
            $query.";; status: {$a->status}\n".($a->status === DnsAnswer::NXDOMAIN ? ";; {$host} does not exist in the zone" : ';; ANSWER: 0'),
            "The zone for {$domain->name} has no A, AAAA or CNAME record for \"{$relative}\" ({$host}). Each hostname needs its own record: a record for one does not cover the other.",
            [
                'Check the zone record by record. Is every hostname visitors use listed?',
                "There is nothing for the name \"{$relative}\".",
                "Add an A record: name \"{$relative}\", value {$server?->ipv4}.",
            ],
        );
    }
}
