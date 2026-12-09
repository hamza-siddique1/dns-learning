<?php

namespace Database\Seeders\Labs;

class VirtualHostLab extends LabDefinition
{
    protected string $domain = 'pottery.test';

    public function slug(): string
    {
        return 'wrong-virtual-host';
    }

    public function title(): string
    {
        return 'Someone else\'s website';
    }

    public function difficulty(): string
    {
        return 'Intermediate';
    }

    public function story(): string
    {
        return '“When customers open pottery.test they see an old shop that is not ours!”';
    }

    public function goal(): string
    {
        return 'Make the web server serve /var/www/pottery for pottery.test and www.pottery.test.';
    }

    public function startingState(): array
    {
        $state = $this->healthy();
        $pottery = $state['servers'][0]['virtual_hosts'][0];

        $state['servers'][0]['virtual_hosts'] = [
            [
                'web_server' => 'nginx',
                'server_name' => 'oldshop.test',
                'aliases' => [],
                'document_root' => '/var/www/oldshop',
                'is_default' => true,
                'certificate' => null,
            ],
            // The fault: a typo in both names.
            [...$pottery, 'server_name' => 'pottrey.test', 'aliases' => ['www.pottrey.test'], 'is_default' => false],
        ];

        return $state;
    }

    public function faults(): array
    {
        return [['stage' => 'virtual_host', 'description' => 'The pottery virtual host has a misspelled server name, so the default site is served.']];
    }

    public function hints(): array
    {
        return ['virtual_host' => [
            'The server answers, but which site is it choosing, and why?',
            'Read the server names in the Web panel very carefully.',
            'Change the /var/www/pottery virtual host to server name pottery.test with alias www.pottery.test.',
        ]];
    }

    public function explanation(): string
    {
        return 'One web server hosts many sites and picks one by the Host name in the request. If no server_name matches, '
            .'it silently serves the default virtual host. Even a one-letter typo is enough.';
    }
}
