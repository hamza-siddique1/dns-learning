<?php

namespace App\Simulation\State;

use App\Enums\ServiceStatus;
use App\Enums\ServiceType;

final readonly class ServiceState
{
    /** @param list<int> $ports */
    public function __construct(
        public ServiceType $type,
        public ServiceStatus $status,
        public array $ports,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            ServiceType::from($data['type']),
            ServiceStatus::from($data['status']),
            array_map(intval(...), array_values($data['ports'] ?? [])),
        );
    }

    public function isRunning(): bool
    {
        return $this->status === ServiceStatus::Running;
    }
}
