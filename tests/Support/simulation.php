<?php

use App\Enums\StageKey;
use App\Simulation\Commands\CommandContext;
use App\Simulation\Commands\CommandRegistry;
use App\Simulation\Commands\CommandResult;
use App\Simulation\Dns\DnsCache;
use App\Simulation\PipelineReport;
use App\Simulation\PipelineRunner;
use App\Simulation\SimulatedRequest;
use App\Simulation\State\LabStateSnapshot;
use App\Simulation\VirtualClock;
use Database\Seeders\Labs\BaseState;

/**
 * A healthy example.test site, changed with dot-notation overrides,
 * e.g. ['servers.0.status' => 'stopped'].
 */
function state(array $overrides = []): array
{
    $state = BaseState::healthy('example.test');

    foreach ($overrides as $path => $value) {
        data_set($state, $path, $value);
    }

    return $state;
}

function snapshot(array $overrides = [], int $now = VirtualClock::START): LabStateSnapshot
{
    return LabStateSnapshot::fromArray(state($overrides), VirtualClock::START);
}

function simulate(array $overrides = [], string $url = 'https://example.test/', int $now = VirtualClock::START, ?DnsCache $cache = null): PipelineReport
{
    return (new PipelineRunner)->run(snapshot($overrides), SimulatedRequest::fromUrl($url), $now, $cache);
}

function terminal(string $line, array $overrides = [], ?DnsCache $cache = null, int $now = VirtualClock::START): CommandResult
{
    return (new CommandRegistry)->execute($line, new CommandContext(snapshot($overrides), $now, $cache ?? new DnsCache));
}

function expectFailureAt(PipelineReport $report, StageKey $stage, string $explanationContains = ''): void
{
    expect($report->firstFailure()?->stage)->toBe($stage)
        ->and($report->firstFailure()->explanation)->toContain($explanationContains)
        ->and($report->firstFailure()->hints)->toHaveCount(3);
}
