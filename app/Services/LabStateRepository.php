<?php

namespace App\Services;

use App\Models\LabInstance;
use App\Simulation\Dns\DnsCache;
use App\Simulation\State\LabStateSnapshot;
use App\Simulation\VirtualClock;
use Illuminate\Support\Facades\DB;

/** The only bridge between database rows and the pure simulation. */
class LabStateRepository
{
    /** Write the lab's starting snapshot into the instance, replacing whatever was there. */
    public function provision(LabInstance $instance): void
    {
        $definition = $instance->lab->starting_state;
        $start = VirtualClock::START;
        $snapshot = LabStateSnapshot::fromArray($definition, $start);

        DB::transaction(function () use ($instance, $definition, $snapshot, $start) {
            $instance->domains()->delete();
            $instance->servers()->delete();

            foreach ($snapshot->domains as $domain) {
                $model = $instance->domains()->create([
                    'name' => $domain->name,
                    'registered' => $domain->registered,
                    'expires_at' => $domain->expiresAt,
                    'nameservers' => $domain->nameservers,
                    'previous_nameservers' => $domain->previousNameservers,
                    'nameservers_changed_at' => $domain->nameserversChangedAt,
                    'dns_provider' => $domain->dnsProvider,
                    'provider_nameservers' => $domain->providerNameservers,
                    'has_zone' => $domain->hasZone,
                ]);

                foreach ($domain->records as $record) {
                    $model->records()->create([
                        'name' => $record->name,
                        'type' => $record->type,
                        'value' => $record->value,
                        'ttl' => $record->ttl,
                        'priority' => $record->priority,
                    ]);
                }
            }

            foreach ($snapshot->servers as $server) {
                $model = $instance->servers()->create([
                    'key' => $server->key,
                    'name' => $server->name,
                    'ipv4' => $server->ipv4,
                    'ipv6' => $server->ipv6,
                    'status' => $server->status,
                    'network_reachable' => $server->networkReachable,
                    'is_target' => $server->isTarget,
                ]);

                foreach ($server->services as $service) {
                    $model->services()->create(['type' => $service->type, 'status' => $service->status, 'ports' => $service->ports]);
                }

                foreach ($server->firewall as $rule) {
                    $model->rules()->create(['port' => $rule->port, 'action' => $rule->action]);
                }

                $certificateIds = [];

                foreach ($server->certificates as $key => $certificate) {
                    $certificateIds[$key] = $model->certificates()->create([
                        'common_name' => $certificate->commonName,
                        'sans' => $certificate->sans,
                        'issuer' => $certificate->issuer,
                        'issued_at' => $certificate->issuedAt,
                        'expires_at' => $certificate->expiresAt,
                    ])->id;
                }

                foreach ($server->virtualHosts as $vhost) {
                    $model->virtualHosts()->create([
                        'certificate_id' => $vhost->certificate ? $certificateIds[$vhost->certificate->key] : null,
                        'web_server' => $vhost->webServer,
                        'server_name' => $vhost->serverName,
                        'aliases' => $vhost->aliases,
                        'document_root' => $vhost->documentRoot,
                        'app_state' => $vhost->appState,
                        'uses_php' => $vhost->usesPhp,
                        'is_default' => $vhost->isDefault,
                    ]);
                }
            }

            $cache = new DnsCache;

            foreach ($definition['dns_cache'] ?? [] as $entry) {
                $cache->put($entry['name'], $entry['type'], $entry['status'] ?? 'NOERROR', $entry['records'], $start + $entry['expires_in'], $entry['nameserver'] ?? null);
            }

            $instance->update([
                'virtual_time' => $start,
                'propagation_seconds' => $snapshot->propagationSeconds,
                'dns_cache' => $cache->toArray(),
                'last_report' => null,
                'state_version' => $instance->state_version + 1,
            ]);
        });
    }

    /** The current state in the same array shape as a lab's starting snapshot, plus row ids. */
    public function toArray(LabInstance $instance): array
    {
        $instance->load(['domains.records', 'servers.services', 'servers.rules', 'servers.certificates', 'servers.virtualHosts']);

        return [
            'propagation_seconds' => $instance->propagation_seconds,
            'domains' => $instance->domains->map(fn ($domain) => [
                ...$domain->only(['id', 'name', 'registered', 'expires_at', 'nameservers', 'previous_nameservers', 'nameservers_changed_at', 'dns_provider', 'provider_nameservers', 'has_zone']),
                'records' => $domain->records->sortBy([['name', 'asc'], ['id', 'asc']])->values()->map(fn ($r) => [
                    'id' => $r->id, 'name' => $r->name, 'type' => $r->type->value, 'value' => $r->value, 'ttl' => $r->ttl, 'priority' => $r->priority,
                ])->all(),
            ])->all(),
            'servers' => $instance->servers->map(fn ($server) => [
                ...$server->only(['id', 'key', 'name', 'ipv4', 'ipv6', 'network_reachable', 'is_target']),
                'status' => $server->status->value,
                'services' => $server->services->map(fn ($s) => [
                    'id' => $s->id, 'type' => $s->type->value, 'status' => $s->status->value, 'ports' => $s->ports,
                ])->all(),
                'firewall' => $server->rules->sortBy('port')->values()->map(fn ($r) => [
                    'id' => $r->id, 'port' => $r->port, 'action' => $r->action->value,
                ])->all(),
                'certificates' => $server->certificates->map(fn ($c) => [
                    'id' => $c->id, 'key' => (string) $c->id, 'common_name' => $c->common_name, 'sans' => $c->sans,
                    'issuer' => $c->issuer->value, 'issued_at' => $c->issued_at, 'expires_at' => $c->expires_at,
                ])->all(),
                'virtual_hosts' => $server->virtualHosts->map(fn ($v) => [
                    'id' => $v->id, 'web_server' => $v->web_server->value, 'server_name' => $v->server_name, 'aliases' => $v->aliases,
                    'document_root' => $v->document_root, 'app_state' => $v->app_state->value, 'uses_php' => $v->uses_php,
                    'is_default' => $v->is_default, 'certificate' => $v->certificate_id ? (string) $v->certificate_id : null,
                    'certificate_id' => $v->certificate_id,
                ])->all(),
            ])->all(),
        ];
    }

    public function snapshot(LabInstance $instance): LabStateSnapshot
    {
        return LabStateSnapshot::fromArray($this->toArray($instance), $instance->virtual_time);
    }

    public function cache(LabInstance $instance): DnsCache
    {
        return new DnsCache($instance->dns_cache ?? []);
    }

    public function saveCache(LabInstance $instance, DnsCache $cache): void
    {
        $instance->update(['dns_cache' => $cache->prune($instance->virtual_time)->toArray()]);
    }
}
