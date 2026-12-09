<?php

namespace App\Simulation\Commands;

use App\Simulation\Net;

class TracerouteCommand implements Command
{
    public function name(): string
    {
        return 'traceroute';
    }

    public function usage(): string
    {
        return 'traceroute host';
    }

    public function description(): string
    {
        return 'Show the network path to a host';
    }

    public function run(array $args, CommandContext $context): CommandResult
    {
        if (count($args) !== 1 || str_starts_with($args[0], '-')) {
            return new CommandResult("Usage: {$this->usage()}", 2);
        }

        $host = strtolower(rtrim($args[0], '.'));

        if (($ip = $context->lookupAddress($host)) === null) {
            return new CommandResult("{$host}: Name or service not known\nCannot handle \"host\" cmdline arg `{$host}'", 2);
        }

        $hops = [
            ['_gateway', '192.168.1.1', 1.1],
            ['edge1.isp.test', '198.51.100.1', 8.4],
        ];

        if (! Net::isPrivate($ip)) {
            $hops[] = ['core1.backbone.test', '198.51.100.9', 11.7];
            $hops[] = ['border.hosting.test', '198.51.100.17', 15.2];
        }

        $online = $context->isOnline($ip);

        if ($online) {
            $hops[] = [$host, $ip, 18.6];
        }

        $lines = ["traceroute to {$host} ({$ip}), 30 hops max, 60 byte packets"];

        foreach ($hops as $i => [$name, $address, $base]) {
            $times = array_map(fn (int $n) => sprintf('%.3f ms', $base + (crc32($address.$n) % 900) / 1000), [1, 2, 3]);
            $lines[] = sprintf('%2d  %s (%s)  %s', $i + 1, $name, $address, implode('  ', $times));
        }

        if (! $online) {
            for ($i = count($hops) + 1; $i <= count($hops) + 3; $i++) {
                $lines[] = sprintf('%2d  * * *', $i);
            }
            $lines[] = '(stopped: no further replies)';
        }

        return new CommandResult(implode("\n", $lines), $online ? 0 : 1);
    }
}
