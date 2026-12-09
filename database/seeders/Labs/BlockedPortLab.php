<?php

namespace Database\Seeders\Labs;

class BlockedPortLab extends LabDefinition
{
    protected string $domain = 'library.test';

    public function slug(): string
    {
        return 'blocked-https';
    }

    public function title(): string
    {
        return 'Port 443 is closed';
    }

    public function story(): string
    {
        return 'After a “security hardening” session, the library catalogue just spins and times out.';
    }

    public function goal(): string
    {
        return 'Make the site load over HTTPS.';
    }

    public function startingState(): array
    {
        $state = $this->healthy();
        $state['servers'][0]['firewall'][2]['action'] = 'deny';

        return $state;
    }

    public function faults(): array
    {
        return [['stage' => 'firewall', 'description' => 'The firewall denies port 443.']];
    }

    public function hints(): array
    {
        return ['firewall' => [
            'The server answers ping. So why does the page time out?',
            'Which port does HTTPS use? Check the firewall rules.',
            'In the Server panel, change the rule for port 443 to Allow.',
        ]];
    }

    public function explanation(): string
    {
        return 'HTTPS uses TCP port 443. A firewall that drops it causes a timeout, even though the machine itself is reachable and ping succeeds.';
    }
}
