<?php

namespace Database\Seeders\Labs;

class DnsPropagationLab extends LabDefinition
{
    private const OLD_IP = '198.51.100.77';

    protected string $domain = 'cafe.test';

    public function slug(): string
    {
        return 'dns-propagation';
    }

    public function title(): string
    {
        return 'Changed, but not everywhere';
    }

    public function difficulty(): string
    {
        return 'Intermediate';
    }

    public function story(): string
    {
        return 'This morning the café moved to a new server, updated DNS and switched the old machine off. The owner is panicking: “It is still broken!”';
    }

    public function goal(): string
    {
        return 'Find out whether anything is actually misconfigured, and show that both addresses load. Compare a public lookup with one sent straight to the nameserver.';
    }

    public function startingState(): array
    {
        $state = $this->healthy();

        foreach ([0, 1] as $i) {
            $state['domains'][0]['records'][$i]['ttl'] = 14400;
        }

        $state['servers'][] = [
            'key' => 'old',
            'name' => 'old-web (retired)',
            'ipv4' => self::OLD_IP,
            'status' => 'stopped',
            'is_target' => false,
        ];

        foreach (['cafe.test', 'www.cafe.test'] as $name) {
            $state['dns_cache'][] = [
                'name' => $name,
                'type' => 'A',
                'records' => [['name' => $name, 'type' => 'A', 'value' => self::OLD_IP, 'ttl' => 14400]],
                'expires_in' => 14400,
                'nameserver' => 'ns1.clouddns.test',
            ];
        }

        return $state;
    }

    public function faults(): array
    {
        return [['stage' => 'resolution', 'description' => 'The public resolver cached the old address for four more hours.']];
    }

    public function hints(): array
    {
        return ['resolution' => [
            'Ask two different servers the same question.',
            'Run dig cafe.test, then dig @ns1.clouddns.test cafe.test. Watch the TTL in the first answer.',
            'The zone is already correct. Advance the lab clock by at least 4 hours (or 1 day), then visit again.',
        ]];
    }

    public function explanation(): string
    {
        return 'Resolvers cache answers for the TTL. After a change, some visitors keep getting the old address until their cached copy expires. '
            .'Before a planned move, lower the TTL well in advance and keep the old server running until it has passed.';
    }
}
