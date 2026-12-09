<?php

namespace App\Simulation\Stages;

use App\Enums\FirewallAction;
use App\Enums\StageKey;
use App\Simulation\PipelineContext;
use App\Simulation\StageResult;

class FirewallStage extends BaseStage
{
    public function key(): StageKey
    {
        return StageKey::Firewall;
    }

    public function checks(): string
    {
        return 'Does the firewall allow the port this request needs (80 for HTTP, 443 for HTTPS)?';
    }

    public function run(PipelineContext $context): StageResult
    {
        $server = $context->server;
        $port = $context->request->port();
        $rules = $server->firewall;
        usort($rules, fn ($a, $b) => $a->port <=> $b->port);

        $status = "$ sudo ufw status verbose\nStatus: active\nDefault: deny (incoming)\n\nTo          Action\n--          ------\n"
            .implode("\n", array_map(
                fn ($r) => str_pad($r->port.'/tcp', 12).strtoupper($r->action->value),
                $rules,
            ));

        if (! $server->allows($port)) {
            $denied = $server->ruleFor($port)?->action === FirewallAction::Deny;

            return $this->fail(
                $status."\n\nconnect to {$context->ip} port {$port}: Connection timed out",
                $denied
                    ? "A firewall rule denies port {$port}. The server is there, but it drops every {$context->request->scheme} connection."
                    : "No rule allows port {$port}, and the default policy is to deny. The connection is silently dropped.",
                [
                    'The machine is up. Is the door this request knocks on open?',
                    "{$context->request->scheme} uses port {$port}. Check the firewall rules.",
                    "In the Server panel, allow port {$port}.",
                ],
            );
        }

        if ($port === 443 && ! $server->allows(80)) {
            return $this->warn(
                $status,
                'Port 443 is open, but port 80 is not. People who type the address without https:// cannot be redirected.',
                ['HTTPS works. What about plain HTTP?', 'Look at port 80.', 'Allow port 80.'],
            );
        }

        return $this->pass($status, "Port {$port} is allowed.");
    }
}
