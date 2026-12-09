<?php

namespace Database\Seeders\Labs;

class WrongNameserversLab extends LabDefinition
{
    protected string $domain = 'photo.test';

    public function slug(): string
    {
        return 'wrong-nameservers';
    }

    public function title(): string
    {
        return 'Talking to the wrong provider';
    }

    public function story(): string
    {
        return 'A photographer moved DNS to CloudDNS and closed the old hosting account. The records look perfect, yet nobody can open the site.';
    }

    public function goal(): string
    {
        return 'Get photo.test and www.photo.test loading again.';
    }

    public function startingState(): array
    {
        $state = $this->healthy();
        $state['domains'][0]['nameservers'] = ['ns1.oldhost.test', 'ns2.oldhost.test'];

        return $state;
    }

    public function faults(): array
    {
        return [['stage' => 'nameservers', 'description' => 'The registrar still delegates to the old provider.']];
    }

    public function hints(): array
    {
        return ['nameservers' => [
            'Editing records only helps if the internet asks the place where you edit them.',
            'Run whois photo.test. Whose nameservers are listed, and who holds your zone?',
            'In the Registrar panel set ns1.clouddns.test and ns2.clouddns.test, then advance the clock by 1 hour for propagation.',
        ]];
    }

    public function explanation(): string
    {
        return 'The nameservers set at the registrar decide which DNS provider answers for a domain. Records at any other provider are ignored. '
            .'Changing the delegation takes time to propagate, because resolvers keep using the old nameservers for a while.';
    }
}
