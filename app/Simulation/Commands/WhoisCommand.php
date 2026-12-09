<?php

namespace App\Simulation\Commands;

class WhoisCommand implements Command
{
    public function name(): string
    {
        return 'whois';
    }

    public function usage(): string
    {
        return 'whois domain';
    }

    public function description(): string
    {
        return 'Show registration, expiry and nameservers';
    }

    public function run(array $args, CommandContext $context): CommandResult
    {
        if (count($args) !== 1) {
            return new CommandResult("Usage: {$this->usage()}", 1);
        }

        $query = strtolower(rtrim($args[0], '.'));
        $domain = $context->snapshot->domainFor($query);

        if ($domain === null || ! $domain->registered) {
            return new CommandResult('No match for domain "'.strtoupper($domain?->name ?? $query).'".', 1);
        }

        $date = fn (int $time) => gmdate('Y-m-d\TH:i:s\Z', $time);
        $expired = $domain->expiresAt <= $context->now;

        $lines = [
            '   Domain Name: '.strtoupper($domain->name),
            '   Registrar: NetLab Registrar, Inc.',
            '   Creation Date: '.$date(strtotime('2023-01-10 00:00:00 UTC')),
            '   Registry Expiry Date: '.$date($domain->expiresAt),
            '   Domain Status: '.($expired ? 'redemptionPeriod' : 'clientTransferProhibited'),
        ];

        foreach ($domain->nameservers as $nameserver) {
            $lines[] = '   Name Server: '.strtoupper($nameserver);
        }

        $lines[] = '   DNSSEC: unsigned';
        $lines[] = '>>> Last update of whois database: '.$date($context->now).' <<<';

        return new CommandResult(implode("\n", $lines));
    }
}
