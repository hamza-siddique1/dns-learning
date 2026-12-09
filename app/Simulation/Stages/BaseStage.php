<?php

namespace App\Simulation\Stages;

use App\Enums\StageStatus;
use App\Simulation\StageResult;

abstract class BaseStage implements PipelineStage
{
    protected function pass(string $found, string $explanation): StageResult
    {
        return new StageResult($this->key(), StageStatus::Pass, $this->checks(), $found, $explanation);
    }

    /** @param list<string> $hints */
    protected function warn(string $found, string $explanation, array $hints = []): StageResult
    {
        return new StageResult($this->key(), StageStatus::Warn, $this->checks(), $found, $explanation, $hints);
    }

    /** @param array{string, string, string} $hints nudge, stronger, answer */
    protected function fail(string $found, string $explanation, array $hints): StageResult
    {
        return new StageResult($this->key(), StageStatus::Fail, $this->checks(), $found, $explanation, $hints);
    }
}
