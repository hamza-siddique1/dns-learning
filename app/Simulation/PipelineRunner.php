<?php

namespace App\Simulation;

use App\Enums\StageStatus;
use App\Simulation\Dns\DnsCache;
use App\Simulation\Stages\PipelineStage;
use App\Simulation\State\LabStateSnapshot;

class PipelineRunner
{
    /** The order in which a request travels. Add new stages here. */
    public const STAGES = [
        Stages\DomainRegistrationStage::class,
        Stages\NameserverStage::class,
        Stages\DnsZoneStage::class,
        Stages\DnsResolutionStage::class,
        Stages\ReachabilityStage::class,
        Stages\FirewallStage::class,
        Stages\ServiceStage::class,
        Stages\VirtualHostStage::class,
        Stages\SslStage::class,
        Stages\ApplicationStage::class,
    ];

    /** @var list<PipelineStage> */
    private array $stages;

    /** @param ?list<PipelineStage> $stages */
    public function __construct(?array $stages = null)
    {
        $this->stages = $stages ?? array_map(fn (string $class) => new $class, self::STAGES);
    }

    /**
     * Walk the request through every stage, stopping at the first failure.
     * The DNS cache is updated in place, as a real lookup would.
     */
    public function run(LabStateSnapshot $snapshot, SimulatedRequest $request, int $now, ?DnsCache $cache = null): PipelineReport
    {
        $context = new PipelineContext($snapshot, $request, new DnsResolver($snapshot, $cache ?? new DnsCache, $now), $now);
        $results = [];
        $broken = false;

        foreach ($this->stages as $stage) {
            if ($broken) {
                $results[] = new StageResult(
                    $stage->key(),
                    StageStatus::NotReached,
                    $stage->checks(),
                    explanation: 'The request never got this far because an earlier stage failed.',
                );

                continue;
            }

            $results[] = $result = $stage->run($context);
            $broken = $result->failed();
        }

        return new PipelineReport($request, $results, $context->ip, $context->httpStatus);
    }
}
