<?php

namespace Database\Seeders\Labs;

/** A fully working small website. Labs start from this and break something. */
final class BaseState
{
    public const IP = '203.0.113.10';

    public const NAMESERVERS = ['ns1.clouddns.test', 'ns2.clouddns.test'];

    public static function healthy(string $domain, string $ip = self::IP): array
    {
        $root = '/var/www/'.strtok($domain, '.');

        return [
            'propagation_seconds' => 3600,
            'domains' => [[
                'name' => $domain,
                'registered' => true,
                'expires_in_days' => 300,
                'nameservers' => self::NAMESERVERS,
                'dns_provider' => 'CloudDNS',
                'provider_nameservers' => self::NAMESERVERS,
                'has_zone' => true,
                'records' => [
                    ['name' => '@', 'type' => 'A', 'value' => $ip, 'ttl' => 3600],
                    ['name' => 'www', 'type' => 'A', 'value' => $ip, 'ttl' => 3600],
                    ['name' => '@', 'type' => 'MX', 'value' => 'mail.'.$domain, 'ttl' => 3600, 'priority' => 10],
                    ['name' => '@', 'type' => 'TXT', 'value' => 'v=spf1 mx -all', 'ttl' => 3600],
                ],
            ]],
            'servers' => [[
                'key' => 'web',
                'name' => 'web-01',
                'ipv4' => $ip,
                'ipv6' => null,
                'status' => 'running',
                'network_reachable' => true,
                'is_target' => true,
                'services' => [
                    ['type' => 'nginx', 'status' => 'running', 'ports' => [80, 443]],
                ],
                'firewall' => [
                    ['port' => 22, 'action' => 'allow'],
                    ['port' => 80, 'action' => 'allow'],
                    ['port' => 443, 'action' => 'allow'],
                ],
                'certificates' => [[
                    'key' => 'main',
                    'common_name' => $domain,
                    'sans' => [$domain, 'www.'.$domain],
                    'issuer' => 'lets_encrypt',
                    'expires_in_days' => 80,
                ]],
                'virtual_hosts' => [[
                    'web_server' => 'nginx',
                    'server_name' => $domain,
                    'aliases' => ['www.'.$domain],
                    'document_root' => $root,
                    'app_state' => 'healthy',
                    'uses_php' => false,
                    'is_default' => true,
                    'certificate' => 'main',
                ]],
            ]],
            'dns_cache' => [],
        ];
    }
}
