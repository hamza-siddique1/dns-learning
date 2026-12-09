<?php

namespace Database\Seeders\Labs;

class NginxStoppedLab extends LabDefinition
{
    protected string $domain = 'museum.test';

    public function slug(): string
    {
        return 'nginx-stopped';
    }

    public function title(): string
    {
        return 'Connection refused';
    }

    public function story(): string
    {
        return 'The museum server rebooted overnight for updates. Ticket sales have stopped.';
    }

    public function goal(): string
    {
        return 'Bring the website back.';
    }

    public function startingState(): array
    {
        $state = $this->healthy();
        $state['servers'][0]['services'][0]['status'] = 'stopped';

        return $state;
    }

    public function faults(): array
    {
        return [['stage' => 'service', 'description' => 'nginx did not start after the reboot.']];
    }

    public function hints(): array
    {
        return ['service' => [
            '“Refused” is different from “timed out”. What does it tell you?',
            'The machine is up and the port is allowed. Is any program listening?',
            'In the Server panel, start nginx.',
        ]];
    }

    public function explanation(): string
    {
        return '“Connection refused” means the server received the request but nothing was listening on that port. '
            .'Starting the web service fixes it. On real servers, also enable the service so it starts at boot.';
    }
}
