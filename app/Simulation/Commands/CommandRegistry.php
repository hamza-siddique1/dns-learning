<?php

namespace App\Simulation\Commands;

class CommandRegistry
{
    /** Register new terminal commands here. */
    public const COMMANDS = [
        DigCommand::class,
        NslookupCommand::class,
        WhoisCommand::class,
        PingCommand::class,
        CurlCommand::class,
        TracerouteCommand::class,
    ];

    /** @var array<string, Command> */
    private array $commands = [];

    /** @param ?list<Command> $commands */
    public function __construct(?array $commands = null)
    {
        foreach ($commands ?? array_map(fn (string $class) => new $class, self::COMMANDS) as $command) {
            $this->register($command);
        }
    }

    public function register(Command $command): void
    {
        $this->commands[$command->name()] = $command;
    }

    /** @return array<string, Command> */
    public function all(): array
    {
        return $this->commands;
    }

    public function execute(string $line, CommandContext $context): CommandResult
    {
        $args = preg_split('/\s+/', trim($line), -1, PREG_SPLIT_NO_EMPTY);
        $name = array_shift($args);

        if ($name === null) {
            return new CommandResult('');
        }

        if ($name === 'help') {
            return new CommandResult("Available commands:\n".implode("\n", array_map(
                fn (Command $c) => sprintf('  %-44s %s', $c->usage(), $c->description()),
                $this->commands,
            )));
        }

        if (! isset($this->commands[$name])) {
            return new CommandResult("bash: {$name}: command not found\nType \"help\" to see what this terminal supports.", 127);
        }

        return $this->commands[$name]->run($args, $context);
    }
}
