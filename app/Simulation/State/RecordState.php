<?php

namespace App\Simulation\State;

use App\Enums\RecordType;

final readonly class RecordState
{
    public function __construct(
        public string $name,
        public RecordType $type,
        public string $value,
        public int $ttl = 3600,
        public ?int $priority = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            strtolower($data['name']),
            RecordType::from($data['type']),
            $data['value'],
            (int) ($data['ttl'] ?? 3600),
            isset($data['priority']) ? (int) $data['priority'] : null,
        );
    }
}
