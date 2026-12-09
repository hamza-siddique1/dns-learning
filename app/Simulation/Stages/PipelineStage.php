<?php

namespace App\Simulation\Stages;

use App\Enums\StageKey;
use App\Simulation\PipelineContext;
use App\Simulation\StageResult;

interface PipelineStage
{
    public function key(): StageKey;

    /** One sentence describing what this stage looks at. */
    public function checks(): string;

    public function run(PipelineContext $context): StageResult;
}
