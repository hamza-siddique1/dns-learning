<?php

namespace App\Simulation;

use App\Enums\StageKey;
use App\Enums\StageStatus;

final readonly class PipelineReport
{
    /** @param list<StageResult> $results */
    public function __construct(
        public SimulatedRequest $request,
        public array $results,
        public ?string $ip = null,
        public ?int $httpStatus = null,
    ) {}

    public function firstFailure(): ?StageResult
    {
        foreach ($this->results as $result) {
            if ($result->failed()) {
                return $result;
            }
        }

        return null;
    }

    public function passed(): bool
    {
        return $this->firstFailure() === null;
    }

    public function result(StageKey $stage): ?StageResult
    {
        foreach ($this->results as $result) {
            if ($result->stage === $stage) {
                return $result;
            }
        }

        return null;
    }

    public function status(StageKey $stage): ?StageStatus
    {
        return $this->result($stage)?->status;
    }

    public function toArray(): array
    {
        return [
            'url' => $this->request->url(),
            'passed' => $this->passed(),
            'failed_stage' => $this->firstFailure()?->stage->value,
            'ip' => $this->ip,
            'http_status' => $this->httpStatus,
            'stages' => array_map(fn (StageResult $r) => $r->toArray(), $this->results),
        ];
    }
}
