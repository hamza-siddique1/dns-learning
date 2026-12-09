<?php

namespace App\Simulation\Stages;

use App\Enums\StageKey;
use App\Simulation\PipelineContext;
use App\Simulation\StageResult;
use App\Simulation\VirtualClock;

class NameserverStage extends BaseStage
{
    public function key(): StageKey
    {
        return StageKey::Nameservers;
    }

    public function checks(): string
    {
        return 'Does the registrar point the domain at the DNS provider that actually holds the zone?';
    }

    public function run(PipelineContext $context): StageResult
    {
        $domain = $context->domain;
        $normalize = fn (array $list) => array_map(fn (string $n) => strtolower(rtrim($n, '.')), $list);
        $set = $normalize($domain->nameservers);
        $expected = $normalize($domain->providerNameservers);
        $wrong = array_values(array_diff($set, $expected));

        $found = "$ whois {$domain->name} | grep 'Name Server'\n"
            .($set === [] ? '(no name servers set)' : implode("\n", array_map(fn ($n) => 'Name Server: '.strtoupper($n), $set)))
            ."\n\nYour DNS zone is hosted at {$domain->dnsProvider}: ".implode(', ', $expected);

        if ($set === [] || $wrong !== []) {
            return $this->fail(
                $found,
                $set === []
                    ? "No nameservers are set for {$domain->name}, so the internet does not know who to ask about it."
                    : 'The registrar sends visitors to '.implode(', ', $wrong).", which is not where your records live ({$domain->dnsProvider}). Whatever you edit in your zone is never consulted.",
                [
                    'Who does the internet ask for this domain\'s records? Is that where you edit them?',
                    "Compare the nameservers at the registrar with the ones {$domain->dnsProvider} gives you.",
                    'In the Registrar panel set the nameservers to '.implode(' and ', $expected).'.',
                ],
            );
        }

        if (($remaining = $context->resolver->propagationRemaining($domain)) > 0) {
            return $this->warn(
                $found,
                'The registrar is now correct, but the change is still propagating. Resolvers may use the old nameservers for another '.VirtualClock::duration($remaining).'.',
                ['The setting is right.', 'Nameserver changes take time to spread.', 'Advance the virtual clock by '.VirtualClock::duration($remaining).' or more.'],
            );
        }

        if (count($set) < 2) {
            return $this->warn(
                $found,
                'Only one nameserver is set. It works, but if that server fails the whole domain goes dark.',
                ['Think about redundancy.', 'Providers give you at least two.', 'Add '.implode(' and ', $expected).'.'],
            );
        }

        return $this->pass($found, "The registrar delegates {$domain->name} to {$domain->dnsProvider}, which holds the zone.");
    }
}
