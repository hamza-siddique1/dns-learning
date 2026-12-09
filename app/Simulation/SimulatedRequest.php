<?php

namespace App\Simulation;

final readonly class SimulatedRequest
{
    public function __construct(
        public string $scheme,
        public string $host,
        public string $path = '/',
    ) {}

    /** Accepts "example.test", "http://www.example.test/page" and so on. */
    public static function fromUrl(string $url, string $defaultScheme = 'https'): self
    {
        $url = trim($url);

        if (! preg_match('#^(?:(https?)://)?([a-z0-9](?:[a-z0-9.-]{0,251}[a-z0-9])?)\.?(/[^\s]*)?$#i', $url, $m)) {
            throw new \InvalidArgumentException("Malformed URL: {$url}");
        }

        return new self(
            strtolower($m[1] ?: $defaultScheme),
            strtolower($m[2]),
            ($m[3] ?? '') ?: '/',
        );
    }

    public function port(): int
    {
        return $this->scheme === 'https' ? 443 : 80;
    }

    public function isSecure(): bool
    {
        return $this->scheme === 'https';
    }

    public function url(): string
    {
        return $this->scheme.'://'.$this->host.$this->path;
    }
}
