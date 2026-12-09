<?php

namespace App\Simulation\State;

use App\Enums\AppState;
use App\Enums\ServiceType;
use App\Simulation\Net;

final readonly class VirtualHostState
{
    /** @param list<string> $aliases */
    public function __construct(
        public ServiceType $webServer,
        public string $serverName,
        public array $aliases,
        public string $documentRoot,
        public AppState $appState,
        public bool $usesPhp,
        public bool $isDefault,
        public ?CertificateState $certificate,
    ) {}

    /** @param array<string, CertificateState> $certificates */
    public static function fromArray(array $data, array $certificates): self
    {
        return new self(
            ServiceType::from($data['web_server'] ?? 'nginx'),
            $data['server_name'],
            array_values($data['aliases'] ?? []),
            $data['document_root'],
            AppState::from($data['app_state'] ?? 'healthy'),
            (bool) ($data['uses_php'] ?? false),
            (bool) ($data['is_default'] ?? false),
            isset($data['certificate']) ? ($certificates[$data['certificate']] ?? null) : null,
        );
    }

    /** @return list<string> */
    public function names(): array
    {
        return [$this->serverName, ...$this->aliases];
    }

    public function matches(string $host): bool
    {
        foreach ($this->names() as $name) {
            if (Net::hostMatches($name, $host)) {
                return true;
            }
        }

        return false;
    }
}
