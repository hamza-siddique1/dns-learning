<?php

namespace App\Simulation;

use App\Simulation\State\DomainState;
use App\Simulation\State\LabStateSnapshot;
use App\Simulation\State\ServerState;
use App\Simulation\State\ServiceState;
use App\Simulation\State\VirtualHostState;

/** Carries what earlier stages learned to the later ones, like a real request. */
final class PipelineContext
{
    public ?DomainState $domain = null;

    public ?string $ip = null;

    public ?ServerState $server = null;

    public ?ServiceState $service = null;

    public ?VirtualHostState $virtualHost = null;

    public ?int $httpStatus = null;

    public function __construct(
        public readonly LabStateSnapshot $snapshot,
        public readonly SimulatedRequest $request,
        public readonly DnsResolver $resolver,
        public readonly int $now,
    ) {
        $this->domain = $snapshot->domainFor($request->host);
    }
}
