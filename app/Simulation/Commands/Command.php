<?php

namespace App\Simulation\Commands;

interface Command
{
    public function name(): string;

    public function usage(): string;

    public function description(): string;

    /** @param list<string> $args */
    public function run(array $args, CommandContext $context): CommandResult;
}
