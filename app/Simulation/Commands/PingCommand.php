<?php

namespace App\Simulation\Commands;

class PingCommand implements Command
{
    public function name(): string
    {
        return 'ping';
    }

    public function usage(): string
    {
        return 'ping [-c count] host';
    }

    public function description(): string
    {
        return 'Check whether a host answers';
    }

    public function run(array $args, CommandContext $context): CommandResult
    {
        $count = 4;

        if (($i = array_search('-c', $args, true)) !== false) {
            $count = max(1, min(10, (int) ($args[$i + 1] ?? 4)));
            array_splice($args, $i, 2);
        }

        if (count($args) !== 1 || str_starts_with($args[0], '-')) {
            return new CommandResult("Usage: {$this->usage()}", 2);
        }

        $host = strtolower(rtrim($args[0], '.'));

        if (($ip = $context->lookupAddress($host)) === null) {
            return new CommandResult("ping: {$host}: Name or service not known", 2);
        }

        $lines = ["PING {$host} ({$ip}) 56(84) bytes of data."];
        $online = $context->isOnline($ip);
        $times = [];

        for ($n = 1; $online && $n <= $count; $n++) {
            $times[] = $time = 12 + (crc32($ip.$n) % 90) / 10;
            $lines[] = sprintf('64 bytes from %s: icmp_seq=%d ttl=54 time=%.1f ms', $ip, $n, $time);
        }

        $received = count($times);
        $lines[] = '';
        $lines[] = "--- {$host} ping statistics ---";
        $lines[] = sprintf('%d packets transmitted, %d received, %d%% packet loss, time %dms', $count, $received, $online ? 0 : 100, ($count - 1) * 1001);

        if ($online) {
            $avg = array_sum($times) / $received;
            $lines[] = sprintf('rtt min/avg/max/mdev = %.3f/%.3f/%.3f/%.3f ms', min($times), $avg, max($times), (max($times) - min($times)) / 2);
        }

        return new CommandResult(implode("\n", $lines), $online ? 0 : 1);
    }
}
