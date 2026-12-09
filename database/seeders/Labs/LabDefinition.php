<?php

namespace Database\Seeders\Labs;

/**
 * One lab. To add a lab: extend this class and list it in LabSeeder::LABS.
 */
abstract class LabDefinition
{
    protected string $domain;

    abstract public function slug(): string;

    abstract public function title(): string;

    abstract public function story(): string;

    abstract public function goal(): string;

    /** Shown after completion: why the fix works. */
    abstract public function explanation(): string;

    /** The healthy site with this lab's faults applied. */
    abstract public function startingState(): array;

    public function difficulty(): string
    {
        return 'Beginner';
    }

    public function xp(): int
    {
        return 100;
    }

    public function guided(): bool
    {
        return false;
    }

    public function requiredUrls(): array
    {
        return ["https://{$this->domain}/", "https://www.{$this->domain}/"];
    }

    /** @return list<array{stage: string, description: string}> */
    public function faults(): array
    {
        return [];
    }

    /** Facts that must be true at the end, besides every required URL loading. */
    public function expectedState(): array
    {
        return [
            ['path' => 'servers.web.ipv4', 'equals' => BaseState::IP, 'message' => 'web-01 keeps its assigned address '.BaseState::IP],
        ];
    }

    /** @return array<string, array{string, string, string}> stage => [nudge, stronger, answer] */
    public function hints(): array
    {
        return [];
    }

    protected function healthy(): array
    {
        return BaseState::healthy($this->domain);
    }

    public function attributes(int $position): array
    {
        return [
            'title' => $this->title(),
            'difficulty' => $this->difficulty(),
            'position' => $position,
            'xp' => $this->xp(),
            'guided' => $this->guided(),
            'story' => $this->story(),
            'goal' => $this->goal(),
            'explanation' => $this->explanation(),
            'required_urls' => $this->requiredUrls(),
            'starting_state' => $this->startingState(),
            'faults' => $this->faults(),
            'expected_state' => $this->expectedState(),
            'hints' => $this->hints(),
        ];
    }
}
