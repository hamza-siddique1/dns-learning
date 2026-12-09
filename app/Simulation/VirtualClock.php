<?php

namespace App\Simulation;

/**
 * The lab's own clock. Immutable: advancing returns a new instance.
 * Nothing in the simulation reads the real system time.
 */
final readonly class VirtualClock
{
    /** 2026-03-02 09:00:00 UTC, the moment every lab starts. */
    public const START = 1772442000;

    public const HOUR = 3600;

    public const DAY = 86400;

    public function __construct(public int $now = self::START) {}

    public function advance(int $seconds): self
    {
        if ($seconds < 0) {
            throw new \InvalidArgumentException('The virtual clock only moves forward.');
        }

        return new self($this->now + $seconds);
    }

    public function format(string $format = 'D, d M Y H:i'): string
    {
        return gmdate($format, $this->now).' UTC';
    }

    /** "2d 3h", "59m 10s" - for TTLs and countdowns. */
    public static function duration(int $seconds): string
    {
        $seconds = max(0, $seconds);
        $parts = array_filter([
            'd' => intdiv($seconds, self::DAY),
            'h' => intdiv($seconds % self::DAY, self::HOUR),
            'm' => intdiv($seconds % self::HOUR, 60),
            's' => $seconds % 60,
        ]);
        $parts = array_slice($parts, 0, 2, true);

        return $parts === [] ? '0s' : implode(' ', array_map(fn ($v, $u) => $v.$u, $parts, array_keys($parts)));
    }
}
