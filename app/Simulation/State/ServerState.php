<?php

namespace App\Simulation\State;

use App\Enums\FirewallAction;
use App\Enums\ServerStatus;
use App\Enums\ServiceType;

final readonly class ServerState
{
    /**
     * @param  list<ServiceState>  $services
     * @param  list<FirewallRuleState>  $firewall
     * @param  array<string, CertificateState>  $certificates
     * @param  list<VirtualHostState>  $virtualHosts
     */
    public function __construct(
        public string $key,
        public string $name,
        public string $ipv4,
        public ?string $ipv6,
        public ServerStatus $status,
        public bool $networkReachable,
        public bool $isTarget,
        public array $services,
        public array $firewall,
        public array $certificates,
        public array $virtualHosts,
    ) {}

    public static function fromArray(array $data, int $now): self
    {
        $certificates = [];

        foreach ($data['certificates'] ?? [] as $certificate) {
            $certificates[(string) $certificate['key']] = CertificateState::fromArray($certificate, $now);
        }

        return new self(
            $data['key'],
            $data['name'],
            $data['ipv4'],
            $data['ipv6'] ?? null,
            ServerStatus::from($data['status'] ?? 'running'),
            (bool) ($data['network_reachable'] ?? true),
            (bool) ($data['is_target'] ?? false),
            array_map(ServiceState::fromArray(...), array_values($data['services'] ?? [])),
            array_map(FirewallRuleState::fromArray(...), array_values($data['firewall'] ?? [])),
            $certificates,
            array_map(
                fn (array $vhost) => VirtualHostState::fromArray($vhost, $certificates),
                array_values($data['virtual_hosts'] ?? []),
            ),
        );
    }

    public function isRunning(): bool
    {
        return $this->status === ServerStatus::Running;
    }

    public function isOnline(): bool
    {
        return $this->isRunning() && $this->networkReachable;
    }

    public function ruleFor(int $port): ?FirewallRuleState
    {
        foreach ($this->firewall as $rule) {
            if ($rule->port === $port) {
                return $rule;
            }
        }

        return null;
    }

    /** Default policy is deny: a port is open only with an explicit allow rule. */
    public function allows(int $port): bool
    {
        return $this->ruleFor($port)?->action === FirewallAction::Allow;
    }

    public function service(ServiceType $type): ?ServiceState
    {
        foreach ($this->services as $service) {
            if ($service->type === $type) {
                return $service;
            }
        }

        return null;
    }

    public function webServerListeningOn(int $port): ?ServiceState
    {
        foreach ($this->services as $service) {
            if ($service->type->isWebServer() && $service->isRunning() && in_array($port, $service->ports, true)) {
                return $service;
            }
        }

        return null;
    }

    /** The vhost for a hostname; exact names win over wildcards. */
    public function virtualHostFor(string $host, ServiceType $webServer): ?VirtualHostState
    {
        $candidates = array_filter($this->virtualHosts, fn (VirtualHostState $v) => $v->webServer === $webServer);

        foreach ($candidates as $vhost) {
            if (in_array(strtolower($host), array_map(strtolower(...), $vhost->names()), true)) {
                return $vhost;
            }
        }

        foreach ($candidates as $vhost) {
            if ($vhost->matches($host)) {
                return $vhost;
            }
        }

        return null;
    }

    /** What the web server serves when no server_name matches. */
    public function defaultVirtualHost(ServiceType $webServer): ?VirtualHostState
    {
        $candidates = array_values(array_filter($this->virtualHosts, fn (VirtualHostState $v) => $v->webServer === $webServer));

        foreach ($candidates as $vhost) {
            if ($vhost->isDefault) {
                return $vhost;
            }
        }

        return $candidates[0] ?? null;
    }
}
