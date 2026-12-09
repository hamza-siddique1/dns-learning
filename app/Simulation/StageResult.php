<?php

namespace App\Simulation;

use App\Enums\StageKey;
use App\Enums\StageStatus;

final readonly class StageResult
{
    /**
     * @param  string  $checked  what was checked
     * @param  string  $found  tool-style output
     * @param  string  $explanation  plain English
     * @param  list<string>  $hints  progressive: nudge, stronger, answer
     */
    public function __construct(
        public StageKey $stage,
        public StageStatus $status,
        public string $checked,
        public string $found = '',
        public string $explanation = '',
        public array $hints = [],
    ) {}

    public function failed(): bool
    {
        return $this->status === StageStatus::Fail;
    }

    public function toArray(): array
    {
        return [
            'stage' => $this->stage->value,
            'title' => $this->stage->title(),
            'status' => $this->status->value,
            'checked' => $this->checked,
            'found' => $this->found,
            'explanation' => $this->explanation,
            'hints' => $this->hints,
        ];
    }
}
