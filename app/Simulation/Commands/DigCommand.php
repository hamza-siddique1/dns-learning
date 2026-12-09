<?php

namespace App\Simulation\Commands;

use App\Enums\RecordType;
use App\Simulation\Dns\DnsAnswer;
use App\Simulation\DnsResolver;

class DigCommand implements Command
{
    private const PUBLIC_RESOLVERS = [DnsResolver::RESOLVER_IP, '8.8.8.8', '8.8.4.4', '1.1.1.1'];

    public function name(): string
    {
        return 'dig';
    }

    public function usage(): string
    {
        return 'dig [@server] name [type] [+short]';
    }

    public function description(): string
    {
        return 'Query DNS (use @nameserver to skip caches)';
    }

    public function run(array $args, CommandContext $context): CommandResult
    {
        $name = $server = null;
        $type = 'A';
        $short = false;

        foreach ($args as $arg) {
            if (str_starts_with($arg, '@')) {
                $server = strtolower(rtrim(substr($arg, 1), '.'));
            } elseif ($arg === '+short') {
                $short = true;
            } elseif (RecordType::tryFrom(strtoupper($arg)) !== null) {
                $type = strtoupper($arg);
            } elseif ($name === null && ! str_starts_with($arg, '+') && ! str_starts_with($arg, '-')) {
                $name = strtolower(rtrim($arg, '.'));
            } else {
                return new CommandResult("dig: unsupported argument '{$arg}'\nUsage: {$this->usage()}", 1);
            }
        }

        if ($name === null) {
            return new CommandResult("Usage: {$this->usage()}", 1);
        }

        $recursive = $server === null || in_array($server, self::PUBLIC_RESOLVERS, true);

        if (! $recursive && ! $this->isKnownNameserver($server, $context)) {
            return new CommandResult("dig: couldn't get address for '{$server}': not found", 9);
        }

        $answer = $recursive
            ? $context->resolver->resolve($name, $type)
            : $context->resolver->queryNameserver($server, $name, $type);

        if ($short) {
            return new CommandResult(implode("\n", array_map($this->value(...), $answer->records)));
        }

        return new CommandResult($this->format($name, $type, $server, $recursive, $answer, $context));
    }

    private function isKnownNameserver(string $server, CommandContext $context): bool
    {
        $known = DnsResolver::PARKING_NAMESERVERS;

        foreach ($context->snapshot->domains as $domain) {
            $known = [...$known, ...$domain->nameservers, ...$domain->providerNameservers, ...($domain->previousNameservers ?? [])];
        }

        return in_array($server, array_map(strtolower(...), $known), true);
    }

    private function value(array $record): string
    {
        return match ($record['type']) {
            'MX' => ($record['priority'] ?? 10).' '.$record['value'].'.',
            'TXT' => '"'.$record['value'].'"',
            'CNAME', 'NS' => $record['value'].'.',
            default => $record['value'],
        };
    }

    private function format(string $name, string $type, ?string $server, bool $recursive, DnsAnswer $answer, CommandContext $context): string
    {
        $flags = $answer->authoritative && ! $recursive ? 'qr aa rd' : 'qr rd ra';
        $count = count($answer->records);
        $domain = $context->snapshot->domainFor($name);
        $showSoa = $count === 0 && $domain !== null && in_array($answer->status, [DnsAnswer::NOERROR, DnsAnswer::NXDOMAIN], true);

        $lines = [
            '',
            '; <<>> DiG 9.18.28 <<>> '.($server ? "@{$server} " : '')."{$name} {$type}",
            ';; global options: +cmd',
            ';; Got answer:',
            ';; ->>HEADER<<- opcode: QUERY, status: '.$answer->status.', id: '.(crc32($name.$type.$context->now) % 65536),
            ";; flags: {$flags}; QUERY: 1, ANSWER: {$count}, AUTHORITY: ".($showSoa ? 1 : 0).', ADDITIONAL: 1',
            '',
            ';; QUESTION SECTION:',
            sprintf(';%-31s IN      %s', $name.'.', $type),
        ];

        if ($count > 0) {
            $lines[] = '';
            $lines[] = ';; ANSWER SECTION:';

            foreach ($answer->records as $record) {
                $lines[] = sprintf('%-24s %-7d IN      %-7s %s', $record['name'].'.', $record['ttl'], $record['type'], $this->value($record));
            }
        }

        if ($showSoa) {
            $primary = $answer->nameserver ?? $domain->providerNameservers[0];
            $lines[] = '';
            $lines[] = ';; AUTHORITY SECTION:';
            $lines[] = sprintf('%-24s %-7d IN      SOA     %s. hostmaster.%s. 2026030201 7200 3600 1209600 %d', $domain->name.'.', $answer->expiresIn ?? DnsResolver::NEGATIVE_TTL, $primary, $domain->name, DnsResolver::NEGATIVE_TTL);
        }

        $address = $recursive ? ($server ?? DnsResolver::RESOLVER_IP) : $server;

        return implode("\n", [
            ...$lines,
            '',
            ';; Query time: '.($answer->fromCache ? 1 : 24).' msec',
            ";; SERVER: {$address}#53({$address}) (UDP)",
            ';; WHEN: '.gmdate('D M d H:i:s \U\T\C Y', $context->now),
            ';; MSG SIZE  rcvd: '.(41 + strlen($name) + $count * 16),
        ]);
    }
}
