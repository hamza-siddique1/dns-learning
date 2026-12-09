<?php

namespace App\Simulation;

final class Net
{
    /**
     * Addresses that cannot be reached over the public internet. The 203.0.113.0/24 and
     * 198.51.100.0/24 documentation ranges are deliberately treated as public: the labs use them.
     */
    private const PRIVATE_V4 = [
        '0.0.0.0/8', '10.0.0.0/8', '100.64.0.0/10', '127.0.0.0/8',
        '169.254.0.0/16', '172.16.0.0/12', '192.168.0.0/16',
    ];

    public static function isPrivate(string $ip): bool
    {
        if (str_contains($ip, ':')) {
            $ip = strtolower($ip);

            return $ip === '::1' || str_starts_with($ip, 'fe80') || str_starts_with($ip, 'fc') || str_starts_with($ip, 'fd');
        }

        $long = ip2long($ip);

        if ($long === false) {
            return false;
        }

        foreach (self::PRIVATE_V4 as $cidr) {
            [$base, $bits] = explode('/', $cidr);
            $mask = -1 << (32 - (int) $bits);

            if (($long & $mask) === (ip2long($base) & $mask)) {
                return true;
            }
        }

        return false;
    }

    public static function sameIp(?string $a, ?string $b): bool
    {
        if ($a === null || $b === null) {
            return false;
        }

        $packedA = @inet_pton($a);

        return $packedA !== false && $packedA === @inet_pton($b);
    }

    /** Wildcards cover exactly one label: *.a.test matches www.a.test, not a.test. */
    public static function hostMatches(string $pattern, string $host): bool
    {
        $pattern = strtolower(rtrim($pattern, '.'));
        $host = strtolower(rtrim($host, '.'));

        if ($pattern === $host) {
            return true;
        }

        if (! str_starts_with($pattern, '*.')) {
            return false;
        }

        $dot = strpos($host, '.');

        return $dot !== false && substr($host, $dot) === substr($pattern, 1);
    }
}
