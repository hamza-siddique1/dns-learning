<?php

namespace Database\Seeders\Labs;

class WrongARecordLab extends LabDefinition
{
    protected string $domain = 'florist.test';

    public function slug(): string
    {
        return 'wrong-a-record';
    }

    public function title(): string
    {
        return 'The wrong address';
    }

    public function story(): string
    {
        return 'Client says: “Our flower shop is down since a colleague tidied up the DNS yesterday.”';
    }

    public function goal(): string
    {
        return 'Make both florist.test and www.florist.test load from web-01.';
    }

    public function startingState(): array
    {
        $state = $this->healthy();
        $state['domains'][0]['records'][0]['value'] = '198.51.100.23';
        $state['domains'][0]['records'][1]['value'] = '198.51.100.23';

        return $state;
    }

    public function faults(): array
    {
        return [['stage' => 'resolution', 'description' => 'Both A records point to 198.51.100.23 instead of the web server.']];
    }

    public function hints(): array
    {
        return ['resolution' => [
            'The name does resolve. Check where it sends visitors.',
            'Compare the A records with the address of web-01. If you already fixed them, compare the TTL with the lab clock.',
            'Set the A records for @ and www to 203.0.113.10. If the resolver still returns the old address, advance the clock by 1 hour.',
        ]];
    }

    public function explanation(): string
    {
        return 'An A record maps a name to an IPv4 address. Pointing it at the wrong machine sends every visitor there, however healthy your server is. '
            .'Resolvers remember answers for the record\'s TTL, so a fix may not be visible until the old answer expires.';
    }
}
