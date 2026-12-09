<?php

namespace App\Simulation\Stages;

use App\Enums\StageKey;
use App\Simulation\PipelineContext;
use App\Simulation\StageResult;

class VirtualHostStage extends BaseStage
{
    public function key(): StageKey
    {
        return StageKey::VirtualHost;
    }

    public function checks(): string
    {
        return 'Does the web server have a virtual host matching the requested hostname?';
    }

    public function run(PipelineContext $context): StageResult
    {
        $server = $context->server;
        $type = $context->service->type;
        $host = $context->request->host;

        $list = [];
        foreach ($server->virtualHosts as $vhost) {
            if ($vhost->webServer === $type) {
                $list[] = 'server_name '.implode(' ', $vhost->names()).';  root '.$vhost->documentRoot.($vhost->isDefault ? '  # default_server' : '');
            }
        }
        $found = "$ sudo {$type->value} -T | grep -E 'server_name|root'\n".($list === [] ? '(no virtual hosts configured)' : implode("\n", $list));

        if ($vhost = $server->virtualHostFor($host, $type)) {
            $context->virtualHost = $vhost;

            return $this->pass(
                $found."\n\nHost: {$host} -> {$vhost->documentRoot}",
                "A virtual host answers for {$host}.",
            );
        }

        $default = $server->defaultVirtualHost($type);

        return $this->fail(
            $found."\n\nHost: {$host} -> ".($default ? "no match, serving default ({$default->serverName})" : 'no match, "Welcome to '.$type->value.'!" page'),
            $default
                ? "{$type->value} has no virtual host for {$host}, so it falls back to the default one and serves the {$default->serverName} site instead."
                : "{$type->value} has no virtual host for {$host}, so visitors only see its default welcome page.",
            [
                'The server answered, but is it answering as your site?',
                "Compare the server names in the virtual hosts with the hostname {$host}.",
                "In the Web panel, add {$host} as the server name or an alias of the right virtual host.",
            ],
        );
    }
}
