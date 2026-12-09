<?php

namespace App\Services;

use App\Models\Domain;
use App\Models\LabInstance;
use App\Simulation\DnsResolver;

class RegistrarService
{
    public function __construct(
        private readonly LabStateRepository $states,
        private readonly LabInstanceService $instances,
    ) {}

    public function update(LabInstance $instance, Domain $domain, array $data): void
    {
        $changes = [];

        if (isset($data['nameservers']) && $data['nameservers'] !== $domain->nameservers) {
            $changes = $this->delegationChange($instance, $domain, $data['nameservers']);
            $this->instances->changed($instance, "Nameservers of {$domain->name} set to ".implode(', ', $data['nameservers']));
        }

        if (isset($data['expires_on'])) {
            $expiresAt = strtotime($data['expires_on'].' 23:59:59 UTC');

            if (gmdate('Y-m-d', $domain->expires_at) !== $data['expires_on']) {
                $changes['expires_at'] = $expiresAt;
                $this->instances->changed($instance, "Expiry of {$domain->name} set to {$data['expires_on']}");
            }
        }

        if (isset($data['registered']) && (bool) $data['registered'] !== $domain->registered) {
            $changes['registered'] = (bool) $data['registered'];
            $this->instances->changed($instance, ($data['registered'] ? 'Registered ' : 'Released ').$domain->name);
        }

        $domain->update($changes);
    }

    public function renew(LabInstance $instance, Domain $domain): void
    {
        $domain->update([
            'registered' => true,
            'expires_at' => max($domain->expires_at, $instance->virtual_time) + 365 * 86400,
        ]);
        $this->instances->changed($instance, "Renewed {$domain->name}");
    }

    public function createZone(LabInstance $instance, Domain $domain): void
    {
        if (! $domain->has_zone) {
            $domain->update(['has_zone' => true]);
            $this->instances->changed($instance, "Created the DNS zone for {$domain->name}");
        }
    }

    /** A new delegation takes time: resolvers keep using the previous one for a while. */
    private function delegationChange(LabInstance $instance, Domain $domain, array $nameservers): array
    {
        $snapshot = $this->states->snapshot($instance);
        $current = collect($snapshot->domains)->firstWhere('name', $domain->name);
        $visible = (new DnsResolver($snapshot, $this->states->cache($instance), $instance->virtual_time))->effectiveNameservers($current);
        $wanted = array_map(strtolower(...), $nameservers);

        // Switching back to what the world still sees needs no waiting.
        $unchanged = array_diff($visible, $wanted) === [] && array_diff($wanted, $visible) === [];

        return [
            'nameservers' => $nameservers,
            'previous_nameservers' => $unchanged ? null : $visible,
            'nameservers_changed_at' => $unchanged ? null : $instance->virtual_time,
        ];
    }
}
