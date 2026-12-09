<?php

namespace App\Simulation\Stages;

use App\Enums\StageKey;
use App\Simulation\Dns\DnsAnswer;
use App\Simulation\DnsResolver;
use App\Simulation\Net;
use App\Simulation\PipelineContext;
use App\Simulation\StageResult;
use App\Simulation\VirtualClock;

class DnsResolutionStage extends BaseStage
{
    public function key(): StageKey
    {
        return StageKey::Resolution;
    }

    public function checks(): string
    {
        return 'What does a public resolver answer right now (cache, TTL, propagation), and is it your server?';
    }

    public function run(PipelineContext $context): StageResult
    {
        $resolver = $context->resolver;
        $domain = $context->domain;
        $host = $context->request->host;
        $target = $context->snapshot->targetServer();

        $type = 'A';
        $answer = $resolver->resolve($host, 'A');

        if ($answer->values('A') === []) {
            $v6 = $resolver->resolve($host, 'AAAA');

            if ($v6->values('AAAA') !== []) {
                [$type, $answer] = ['AAAA', $v6];
            }
        }

        $ips = $answer->values($type);
        $expected = $type === 'A' ? $target?->ipv4 : $target?->ipv6;
        $found = "$ dig {$host} {$type}\n;; status: {$answer->status}\n{$answer->describe()}\n;; SERVER: ".DnsResolver::RESOLVER_IP
            .($answer->fromCache ? "\n;; answered from cache, expires in ".VirtualClock::duration($answer->expiresIn) : '');

        $authoritative = $resolver->authoritative($host, $type)->values($type);
        $stale = $answer->fromCache && ! $this->sameSet($ips, $authoritative);
        $propagation = $resolver->propagationRemaining($domain);

        $good = $ips !== [] && array_filter($ips, fn ($ip) => ! Net::sameIp($ip, $expected)) === [];

        if (! $good) {
            if ($ips !== [] && array_filter($ips, fn ($ip) => ! Net::isPrivate($ip)) === []) {
                $context->ip = $ips[0];

                return $this->warn(
                    $found,
                    "The name resolves to {$ips[0]}, a private address. The next stage shows why that cannot work from the internet.",
                );
            }

            return $this->explainFailure($context, $found, $answer, $ips, $expected, $stale, $propagation);
        }

        $context->ip = $ips[0];

        if (! $this->sameSet($ips, $authoritative)) {
            return $this->warn(
                $found,
                'Visitors still get the right address from cache, but your zone now says something different. The site will break when the cached answer expires.',
                ['Compare the cached answer with the zone.', "Ask the nameserver directly with dig @{$domain->providerNameservers[0]} {$host}.", "Set the record back to {$expected}."],
            );
        }

        $v6 = $type === 'A' ? $resolver->authoritative($host, 'AAAA')->values('AAAA') : [];

        if (array_filter($v6, fn ($ip) => ! Net::sameIp($ip, $target?->ipv6)) !== []) {
            return $this->warn(
                $found,
                'The IPv4 address is right, but there is also an AAAA record pointing somewhere else. Visitors on IPv6 would reach the wrong place.',
                ['There is more than one kind of address record.', 'Check the AAAA records.', 'Delete the wrong AAAA record.'],
            );
        }

        return $this->pass($found, "{$host} resolves to {$ips[0]}, which is your web server.");
    }

    private function explainFailure(PipelineContext $context, string $found, DnsAnswer $answer, array $ips, ?string $expected, bool $stale, int $propagation): StageResult
    {
        $domain = $context->domain;
        $host = $context->request->host;
        $relative = $domain->relativeName($host);

        if ($propagation > 0) {
            $wait = VirtualClock::duration($propagation);

            return $this->fail(
                $found,
                "The nameserver change has not propagated yet. For another {$wait} resolvers still ask the old nameservers (".implode(', ', $context->resolver->effectiveNameservers($domain)).').',
                [
                    'You may have fixed it already. Has the rest of the internet heard?',
                    'Delegation changes are cached too. Check how long is left.',
                    "Advance the virtual clock by at least {$wait}.",
                ],
            );
        }

        if ($stale) {
            $wait = VirtualClock::duration($answer->expiresIn);
            $old = $ips === [] ? 'a "no such record" answer' : 'the old address '.implode(', ', $ips);

            return $this->fail(
                $found,
                "Your nameserver now gives a different answer, but the public resolver cached {$old} and will keep serving it until the TTL runs out in {$wait}.",
                [
                    'Is the resolver telling you the same thing as your nameserver?',
                    "Compare dig {$host} with dig @{$domain->providerNameservers[0]} {$host}. Note the TTL.",
                    "Nothing is wrong with the zone. Advance the virtual clock past {$wait}.",
                ],
            );
        }

        if ($ips === []) {
            return $this->fail(
                $found,
                "The public resolver cannot get an address for {$host} ({$answer->status}).",
                [
                    'The resolver came back empty-handed.',
                    'Check the nameservers and the record for this hostname.',
                    "Make sure the registrar uses {$domain->providerNameservers[0]} and that \"{$relative}\" has an A record to {$expected}.",
                ],
            );
        }

        return $this->fail(
            $found,
            "{$host} resolves to ".implode(', ', $ips).', but your web server is at '.($expected ?? 'a different address').'. Visitors are sent to the wrong machine.',
            [
                'The name resolves. But to whose address?',
                'Compare the address in the answer with the IP shown in the Server panel.',
                "Change the record for \"{$relative}\" to {$expected}, then allow for the TTL.",
            ],
        );
    }

    private function sameSet(array $a, array $b): bool
    {
        sort($a);
        sort($b);

        return $a === $b;
    }
}
