<?php

namespace Database\Seeders\Labs;

class MissingRootRecordLab extends LabDefinition
{
    protected string $domain = 'gym.test';

    public function slug(): string
    {
        return 'missing-root-record';
    }

    public function title(): string
    {
        return 'www works, the root does not';
    }

    public function story(): string
    {
        return '“www.gym.test is fine, but members who type just gym.test get an error.”';
    }

    public function goal(): string
    {
        return 'Make the root domain load as well as www.';
    }

    public function startingState(): array
    {
        $state = $this->healthy();
        array_splice($state['domains'][0]['records'], 0, 1);

        return $state;
    }

    public function faults(): array
    {
        return [['stage' => 'zone', 'description' => 'There is no A record for the root (@).']];
    }

    public function hints(): array
    {
        return ['zone' => [
            'www and the bare domain are two different names.',
            'Look at the zone: which names have an A record?',
            'Add an A record with name @ and value 203.0.113.10.',
        ]];
    }

    public function explanation(): string
    {
        return 'The root domain (@) and www are separate DNS names, and each needs its own record. A CNAME is not allowed at the root, '
            .'so the root normally gets an A record.';
    }
}
