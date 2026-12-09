<?php

namespace App\Simulation\Stages;

use App\Enums\StageKey;
use App\Simulation\Net;
use App\Simulation\PipelineContext;
use App\Simulation\StageResult;

class ReachabilityStage extends BaseStage
{
    public function key(): StageKey
    {
        return StageKey::Reachability;
    }

    public function checks(): string
    {
        return 'Is the IP address public, up, and routable?';
    }

    public function run(PipelineContext $context): StageResult
    {
        $ip = $context->ip;
        $ping = "$ ping -c 3 {$ip}\n";
        $lost = $ping."--- {$ip} ping statistics ---\n3 packets transmitted, 0 received, 100% packet loss";
        $target = $context->snapshot->targetServer();

        if (Net::isPrivate($ip)) {
            return $this->fail(
                $lost,
                "{$ip} is a private address. It only works inside a local network, so visitors on the internet can never reach it.",
                [
                    'Look closely at the address. Is it one the whole internet can use?',
                    'Ranges such as 10.x, 172.16-31.x and 192.168.x are private.',
                    'Give the server its public IP and point the DNS record at that address.',
                ],
            );
        }

        $server = $context->snapshot->serverByIp($ip);

        if ($server === null) {
            return $this->fail(
                $lost,
                "No machine answers at {$ip}. The connection times out.",
                [
                    'Is there anything at that address?',
                    'Compare the address with your server\'s IP.',
                    "Point the record at {$target?->ipv4}.",
                ],
            );
        }

        if (! $server->networkReachable) {
            return $this->fail(
                $ping."From 198.51.100.1 icmp_seq=1 Destination Host Unreachable\n3 packets transmitted, 0 received, +3 errors, 100% packet loss",
                "{$server->name} exists, but the network cannot route traffic to it.",
                [
                    'The address is right but packets do not arrive.',
                    'Check the server\'s network link in the Server panel.',
                    "Reconnect the network of {$server->name}.",
                ],
            );
        }

        if (! $server->isRunning()) {
            return $this->fail(
                $lost,
                "{$server->name} is powered off, so nothing answers at {$ip}.",
                [
                    'Is anyone home at that address?',
                    'Check the status of the server in the Server panel.',
                    "Start {$server->name}.",
                ],
            );
        }

        $context->server = $server;

        return $this->pass(
            $ping."64 bytes from {$ip}: icmp_seq=1 ttl=54 time=18.4 ms\n3 packets transmitted, 3 received, 0% packet loss",
            "{$server->name} is up and reachable at {$ip}.",
        );
    }
}
