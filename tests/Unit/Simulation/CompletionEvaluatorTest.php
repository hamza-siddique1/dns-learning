<?php

use App\Simulation\CompletionEvaluator;
use App\Simulation\Dns\DnsCache;
use App\Simulation\VirtualClock;

function evaluate(array $overrides = [], array $expected = [], ?DnsCache $cache = null): array
{
    return (new CompletionEvaluator)->evaluate(snapshot($overrides), ['https://example.test/', 'https://www.example.test/'], $expected, VirtualClock::START, $cache);
}

test('a healthy state is complete', fn () => expect(evaluate()['complete'])->toBeTrue());

test('every required URL must pass', fn () => expect(
    evaluate(['domains.0.records.1.value' => '198.51.100.23'])['complete'])->toBeFalse());

test('expected final state is enforced', function () {
    $rule = [['path' => 'servers.web.ipv4', 'equals' => '203.0.113.10', 'message' => 'Keep the assigned IP']];
    $moved = ['servers.0.ipv4' => '203.0.113.50', 'domains.0.records.0.value' => '203.0.113.50', 'domains.0.records.1.value' => '203.0.113.50'];

    expect(evaluate(expected: $rule)['complete'])->toBeTrue()
        ->and(evaluate($moved, $rule)['complete'])->toBeFalse();
});

test('a site that only works because of the cache is not complete', function () {
    $cache = new DnsCache;
    simulate(cache: $cache);
    simulate(url: 'https://www.example.test/', cache: $cache);
    $result = evaluate(['domains.0.records.0.value' => '198.51.100.23'], cache: $cache);

    expect($result['complete'])->toBeFalse()
        ->and(collect($result['checks'])->firstWhere('passed', false)['label'])->toContain('after caches expire');
});

test('evaluating does not change the resolver cache', function () {
    $cache = new DnsCache;
    evaluate(cache: $cache);

    expect($cache->toArray())->toBe([]);
});
