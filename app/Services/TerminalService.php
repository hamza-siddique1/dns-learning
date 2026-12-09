<?php

namespace App\Services;

use App\Models\CommandHistory;
use App\Models\LabInstance;
use App\Simulation\Commands\CommandContext;
use App\Simulation\Commands\CommandRegistry;

class TerminalService
{
    public function __construct(
        private readonly LabStateRepository $states,
        private readonly CommandRegistry $registry = new CommandRegistry,
    ) {}

    public function run(LabInstance $instance, string $line): CommandHistory
    {
        $context = new CommandContext($this->states->snapshot($instance), $instance->virtual_time, $this->states->cache($instance));
        $result = $this->registry->execute($line, $context);
        $this->states->saveCache($instance, $context->cache);

        return $instance->commands()->create([
            'command' => $line,
            'output' => $result->output,
            'exit_code' => $result->exitCode,
            'virtual_time' => $instance->virtual_time,
        ]);
    }
}
