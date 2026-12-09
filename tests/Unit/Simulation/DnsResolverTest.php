<?php

use App\Simulation\Dns\DnsCache;
use App\Simulation\DnsResolver;
use App\Simulation\Net;
use App\Simulation\VirtualClock;

function resolver(array $overrides = [], ?DnsCache $cache = null, int $after = 0): DnsResolver
{
    return new DnsResolver(snapshot($overrides), $cache ?? new DnsCache, VirtualClock::START + $after);
}

$changed = ['domains.0.records.0.value' => '203.0.113.99'];

test('the first lookup goes to the nameserver, the second comes from cache', function () {
    $cache = new DnsCache;

    expect(resolver(cache: $cache)->resolve('example.test')->fromCache)->toBeFalse()
        ->and(resolver(cache: $cache)->resolve('EXAMPLE.test.')->fromCache)->toBeTrue();
});

test('the TTL counts down while cached', function () {
    $cache = new DnsCache;
    resolver(cache: $cache)->resolve('example.test');
    $answer = resolver(cache: $cache, after: 600)->resolve('example.test');

    expect($answer->records[0]['ttl'])->toBe(3000)->and($answer->expiresIn)->toBe(3000);
});

test('a changed record stays hidden until the TTL expires', function () use ($changed) {
    $cache = new DnsCache;
    resolver(cache: $cache)->resolve('example.test');

    expect(resolver($changed, $cache, 3599)->resolve('example.test')->values('A'))->toBe(['203.0.113.10'])
        ->and(resolver($changed, $cache, 3600)->resolve('example.test')->values('A'))->toBe(['203.0.113.99']);
});

test('the authoritative view changes immediately', function () use ($changed) {
    expect(resolver($changed)->authoritative('example.test')->values('A'))->toBe(['203.0.113.99']);
});

test('NXDOMAIN is cached for the negative TTL', function () {
    $cache = new DnsCache;
    $added = ['domains.0.records.4' => ['name' => 'shop', 'type' => 'A', 'value' => '203.0.113.10']];

    expect(resolver(cache: $cache)->resolve('shop.example.test')->status)->toBe('NXDOMAIN')
        ->and(resolver($added, $cache, 299)->resolve('shop.example.test')->status)->toBe('NXDOMAIN')
        ->and(resolver($added, $cache, 300)->resolve('shop.example.test')->values('A'))->toBe(['203.0.113.10']);
});

test('an existing name without that record type is NOERROR with no data', function () {
    $answer = resolver()->resolve('example.test', 'AAAA');

    expect($answer->status)->toBe('NOERROR')->and($answer->records)->toBe([]);
});

test('old nameservers are used until propagation completes', function () {
    $overrides = [
        'domains.0.nameservers' => ['ns1.clouddns.test'],
        'domains.0.previous_nameservers' => ['ns1.parking.test'],
        'domains.0.nameservers_changed_ago' => 0,
    ];

    expect(resolver($overrides)->resolve('example.test')->values('A'))->toBe([DnsResolver::PARKING_IP])
        ->and(resolver($overrides, after: 3600)->resolve('example.test')->values('A'))->toBe(['203.0.113.10']);
});

test('unknown nameservers give SERVFAIL, which is not cached', function () {
    $cache = new DnsCache;

    expect(resolver(['domains.0.nameservers' => ['ns1.oldhost.test']], $cache)->resolve('example.test')->status)->toBe('SERVFAIL')
        ->and($cache->toArray())->toBe([]);
});

test('an expired domain stops resolving', function () {
    expect(resolver(['domains.0.expires_in_days' => 0])->resolve('example.test')->status)->toBe('NXDOMAIN');
});

test('CNAME chains are returned in order and cached with the shortest TTL', function () {
    $cache = new DnsCache;
    $answer = resolver(['domains.0.records.1' => ['name' => 'www', 'type' => 'CNAME', 'value' => '@', 'ttl' => 60]], $cache)->resolve('www.example.test');

    expect(array_column($answer->records, 'type'))->toBe(['CNAME', 'A'])->and($answer->expiresIn)->toBe(60);
});

test('a CNAME loop ends in SERVFAIL', function () {
    $answer = resolver(['domains.0.records.1' => ['name' => 'www', 'type' => 'CNAME', 'value' => 'www.example.test']])->resolve('www.example.test');

    expect($answer->status)->toBe('SERVFAIL');
});

test('private address ranges are recognised', function (string $ip, bool $private) {
    expect(Net::isPrivate($ip))->toBe($private);
})->with([['10.1.2.3', true], ['172.16.0.1', true], ['172.32.0.1', false], ['192.168.0.1', true], ['127.0.0.1', true], ['203.0.113.10', false], ['fd00::1', true]]);

test('the virtual clock only moves forward', function () {
    $clock = new VirtualClock;

    expect($clock->advance(VirtualClock::DAY)->now)->toBe(VirtualClock::START + 86400)
        ->and($clock->now)->toBe(VirtualClock::START)
        ->and(VirtualClock::duration(90000))->toBe('1d 1h')
        ->and(fn () => $clock->advance(-1))->toThrow(InvalidArgumentException::class);
});
