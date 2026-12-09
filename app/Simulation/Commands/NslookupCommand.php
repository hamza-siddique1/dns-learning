<?php

namespace App\Simulation\Commands;

use App\Enums\RecordType;
use App\Simulation\Dns\DnsAnswer;
use App\Simulation\DnsResolver;

class NslookupCommand implements Command
{
    public function name(): string
    {
        return 'nslookup';
    }

    public function usage(): string
    {
        return 'nslookup [-type=TYPE] name [server]';
    }

    public function description(): string
    {
        return 'Look up a name';
    }

    public function run(array $args, CommandContext $context): CommandResult
    {
        $type = 'A';
        $names = [];

        foreach ($args as $arg) {
            if (preg_match('/^-(?:type|query|q)=(\w+)$/i', $arg, $m)) {
                $type = strtoupper($m[1]);
            } else {
                $names[] = strtolower(rtrim($arg, '.'));
            }
        }

        if ($names === [] || count($names) > 2 || RecordType::tryFrom($type) === null) {
            return new CommandResult("Usage: {$this->usage()}", 1);
        }

        [$name, $server] = [$names[0], $names[1] ?? null];
        $recursive = $server === null || in_array($server, [DnsResolver::RESOLVER_IP, '8.8.8.8', '1.1.1.1'], true);
        $answer = $recursive
            ? $context->resolver->resolve($name, $type)
            : $context->resolver->queryNameserver($server, $name, $type);

        $address = $server ?? DnsResolver::RESOLVER_IP;
        $output = "Server:\t\t{$address}\nAddress:\t{$address}#53\n\n";

        if ($answer->status !== DnsAnswer::NOERROR) {
            return new CommandResult($output."** server can't find {$name}: {$answer->status}", 1);
        }

        if ($answer->records === []) {
            return new CommandResult($output."*** Can't find {$name}: No answer", 1);
        }

        $output .= $answer->authoritative && ! $recursive ? '' : "Non-authoritative answer:\n";

        foreach ($answer->records as $record) {
            $output .= match ($record['type']) {
                'A', 'AAAA' => "Name:\t{$record['name']}\nAddress: {$record['value']}\n",
                'CNAME' => "{$record['name']}\tcanonical name = {$record['value']}.\n",
                'MX' => "{$record['name']}\tmail exchanger = ".($record['priority'] ?? 10)." {$record['value']}.\n",
                'TXT' => "{$record['name']}\ttext = \"{$record['value']}\"\n",
                default => "{$record['name']}\tnameserver = {$record['value']}.\n",
            };
        }

        return new CommandResult(rtrim($output));
    }
}
