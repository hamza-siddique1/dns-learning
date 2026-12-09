<?php

namespace App\Simulation\State;

use App\Enums\FirewallAction;

final readonly class FirewallRuleState
{
    public function __construct(public int $port, public FirewallAction $action) {}

    public static function fromArray(array $data): self
    {
        return new self((int) $data['port'], FirewallAction::from($data['action']));
    }
}
