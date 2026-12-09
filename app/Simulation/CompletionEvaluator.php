<?php

namespace App\Simulation;

use App\Simulation\Dns\DnsCache;
use App\Simulation\State\LabStateSnapshot;

/**
 * Decides whether a lab is solved by looking only at the resulting state.
 * A lab is complete when every required URL passes both as a visitor sees it now
 * (with caches and propagation) and with an empty cache, and the expected final state holds.
 */
class CompletionEvaluator
{
    public function __construct(private readonly PipelineRunner $runner = new PipelineRunner) {}

    /**
     * @param  list<string>  $requiredUrls
     * @param  list<array{path: string, equals: mixed, message: string}>  $expected
     * @return array{complete: bool, checks: list<array{label: string, passed: bool, stage: ?string}>}
     */
    public function evaluate(LabStateSnapshot $snapshot, array $requiredUrls, array $expected, int $now, ?DnsCache $cache = null): array
    {
        $checks = [];

        foreach ($requiredUrls as $url) {
            $request = SimulatedRequest::fromUrl($url);
            // Evaluate on a copy so checking never changes what the student's resolver remembers.
            $live = $this->runner->run($snapshot, $request, $now, new DnsCache($cache?->toArray() ?? []));
            $settled = $this->runner->run($this->settled($snapshot), $request, $now, new DnsCache);

            $checks[] = [
                'label' => "{$url} loads for visitors",
                'passed' => $live->passed(),
                'stage' => $live->firstFailure()?->stage->value,
            ];

            if ($live->passed() && ! $settled->passed()) {
                $checks[] = [
                    'label' => "{$url} keeps working after caches expire",
                    'passed' => false,
                    'stage' => $settled->firstFailure()->stage->value,
                ];
            }
        }

        foreach ($expected as $rule) {
            $checks[] = [
                'label' => $rule['message'],
                'passed' => $this->valueAt($snapshot, $rule['path']) === $rule['equals'],
                'stage' => null,
            ];
        }

        return [
            'complete' => array_filter($checks, fn ($c) => ! $c['passed']) === [],
            'checks' => $checks,
        ];
    }

    /** The same infrastructure once every nameserver change has propagated. */
    private function settled(LabStateSnapshot $snapshot): LabStateSnapshot
    {
        return new LabStateSnapshot($snapshot->domains, $snapshot->servers, 0);
    }

    /** Supports "servers.{key}.{property}" and "domains.{name with _ for dots}.{property}". */
    private function valueAt(LabStateSnapshot $snapshot, string $path): mixed
    {
        [$collection, $key, $property] = explode('.', $path, 3);

        $items = match ($collection) {
            'servers' => array_column(array_map(fn ($s) => [$s->key, $s], $snapshot->servers), 1, 0),
            'domains' => array_column(array_map(fn ($d) => [str_replace('.', '_', $d->name), $d], $snapshot->domains), 1, 0),
            default => [],
        };

        $value = isset($items[$key]) ? ($items[$key]->{$property} ?? null) : null;

        return $value instanceof \BackedEnum ? $value->value : $value;
    }
}
