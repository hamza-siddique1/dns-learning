<?php

namespace Database\Seeders\Labs;

class MultiFaultLab extends LabDefinition
{
    protected string $domain = 'travel.test';

    public function slug(): string
    {
        return 'multi-fault';
    }

    public function title(): string
    {
        return 'One fix is not enough';
    }

    public function difficulty(): string
    {
        return 'Advanced';
    }

    public function xp(): int
    {
        return 200;
    }

    public function story(): string
    {
        return 'A travel agency\'s previous admin left in a hurry. The site is down and the client wants it back today.';
    }

    public function goal(): string
    {
        return 'Get both addresses loading securely. Fix what the pipeline shows, then test again.';
    }

    public function startingState(): array
    {
        $state = $this->healthy();
        $state['servers'][0]['services'][0]['status'] = 'stopped';
        $state['servers'][0]['certificates'][0]['issuer'] = 'self_signed';

        return $state;
    }

    public function faults(): array
    {
        return [
            ['stage' => 'service', 'description' => 'nginx is stopped.'],
            ['stage' => 'ssl', 'description' => 'The certificate is self-signed.'],
        ];
    }

    public function hints(): array
    {
        return [
            'service' => [
                'The request stops on the server itself.',
                'Check which services are running.',
                'Start nginx in the Server panel.',
            ],
            'ssl' => [
                'One problem fixed, another revealed. Look at the certificate.',
                'Compare the issuer with the subject.',
                'Issue a Let\'s Encrypt certificate for travel.test and www.travel.test and assign it to the virtual host.',
            ],
        ];
    }

    public function explanation(): string
    {
        return 'A pipeline only shows the first failure, because the request never gets further. After each fix, test again: '
            .'the next problem may have been hiding behind the first one.';
    }
}
