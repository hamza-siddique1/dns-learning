<?php

namespace App\Simulation\Stages;

use App\Enums\StageKey;
use App\Simulation\PipelineContext;
use App\Simulation\StageResult;

class ServiceStage extends BaseStage
{
    public function key(): StageKey
    {
        return StageKey::Service;
    }

    public function checks(): string
    {
        return 'Is the server running, with a web service (nginx or Apache) started and listening on the port?';
    }

    public function run(PipelineContext $context): StageResult
    {
        $server = $context->server;
        $port = $context->request->port();

        if (! $server->isRunning()) {
            return $this->fail(
                "$ ssh admin@{$server->ipv4}\nssh: connect to host {$server->ipv4} port 22: Connection timed out",
                "{$server->name} is powered off.",
                ['Check the machine itself.', 'Look at the server status.', "Start {$server->name}."],
            );
        }

        $webServers = array_values(array_filter($server->services, fn ($s) => $s->type->isWebServer()));

        if ($service = $server->webServerListeningOn($port)) {
            $context->service = $service;
            $name = $service->type->value;

            return $this->pass(
                "$ systemctl is-active {$name}\nactive\n$ ss -ltn 'sport = :{$port}'\nLISTEN 0 511 0.0.0.0:{$port}",
                "{$name} is running and listening on port {$port}.",
            );
        }

        $found = $webServers === []
            ? "$ systemctl list-units 'nginx*' 'apache2*'\n0 loaded units listed."
            : implode("\n", array_map(
                fn ($s) => "$ systemctl is-active {$s->type->value}\n".($s->isRunning() ? 'active' : 'inactive (dead)'),
                $webServers,
            ));
        $found .= "\n$ curl {$context->ip}:{$port}\ncurl: (7) Failed to connect to {$context->ip} port {$port}: Connection refused";

        $running = array_values(array_filter($webServers, fn ($s) => $s->isRunning()));
        $name = $webServers[0]->type->value ?? 'nginx';

        $explanation = match (true) {
            $webServers === [] => 'No web server is installed, so nothing can answer web requests.',
            $running !== [] => "{$running[0]->type->value} is running but is not listening on port {$port}.",
            default => "The firewall lets the request in, but {$name} is stopped. Nothing is listening on port {$port}, so the connection is refused.",
        };

        return $this->fail($found, $explanation, [
            '"Connection refused" means the machine answered, but no program took the call.',
            'Check the services on the server.',
            $webServers === [] ? 'Install and start nginx in the Server panel.' : "Start {$name} in the Server panel.",
        ]);
    }
}
