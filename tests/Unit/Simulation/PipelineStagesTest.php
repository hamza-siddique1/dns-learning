<?php

use App\Enums\StageKey;
use App\Enums\StageStatus;
use App\Simulation\Dns\DnsCache;
use App\Simulation\PipelineRunner;
use App\Simulation\VirtualClock;

test('a healthy site passes all ten stages', function (string $url) {
    $report = simulate(url: $url);

    expect($report->passed())->toBeTrue()
        ->and($report->results)->toHaveCount(10)
        ->and($report->httpStatus)->toBe(200)
        ->and(collect($report->results)->every(fn ($r) => $r->status === StageStatus::Pass))->toBeTrue();
})->with(['https://example.test/', 'https://www.example.test/']);

test('the pipeline stops at the first failure and marks the rest not reached', function () {
    $report = simulate(['servers.0.firewall' => []]);

    expect($report->firstFailure()->stage)->toBe(StageKey::Firewall)
        ->and(array_map(fn ($r) => $r->status, array_slice($report->results, 6)))
        ->each->toBe(StageStatus::NotReached)
        ->and($report->results)->toHaveCount(10);
});

test('stages run in the documented order', function () {
    expect(array_map(fn ($r) => $r->stage, simulate()->results))->toBe(StageKey::cases())
        ->and(count(PipelineRunner::STAGES))->toBe(count(StageKey::cases()));
});

test('running the same input twice gives identical output', function () {
    expect(simulate()->toArray())->toBe(simulate()->toArray());
});

describe('1. domain registration', function () {
    it('fails for an unregistered domain', fn () => expectFailureAt(simulate(['domains.0.registered' => false]), StageKey::Registration, 'Nobody has registered'));
    it('fails for a domain this lab does not have', fn () => expectFailureAt(simulate(url: 'https://other.test/'), StageKey::Registration));
    it('fails for an expired domain', fn () => expectFailureAt(simulate(['domains.0.expires_in_days' => -1]), StageKey::Registration, 'expired'));
    it('fails once the clock passes the expiry date', fn () => expectFailureAt(
        simulate(['domains.0.expires_in_days' => 40], now: VirtualClock::START + 41 * 86400), StageKey::Registration, 'expired'));
    it('warns when expiry is close', fn () => expect(simulate(['domains.0.expires_in_days' => 5])->status(StageKey::Registration))->toBe(StageStatus::Warn));
});

describe('2. nameservers', function () {
    it('fails when the registrar points elsewhere', fn () => expectFailureAt(
        simulate(['domains.0.nameservers' => ['ns1.oldhost.test']]), StageKey::Nameservers, 'ns1.oldhost.test'));
    it('fails with no nameservers', fn () => expectFailureAt(simulate(['domains.0.nameservers' => []]), StageKey::Nameservers));
    it('ignores case and trailing dots', fn () => expect(
        simulate(['domains.0.nameservers' => ['NS1.CloudDNS.test.', 'ns2.clouddns.test']])->status(StageKey::Nameservers))->toBe(StageStatus::Pass));
    it('warns with only one nameserver', fn () => expect(
        simulate(['domains.0.nameservers' => ['ns1.clouddns.test']])->status(StageKey::Nameservers))->toBe(StageStatus::Warn));
    it('warns while a change propagates', fn () => expect(simulate([
        'domains.0.previous_nameservers' => ['ns1.oldhost.test'], 'domains.0.nameservers_changed_ago' => 60,
    ])->status(StageKey::Nameservers))->toBe(StageStatus::Warn));
});

describe('3. DNS zone', function () {
    it('fails without a zone', fn () => expectFailureAt(simulate(['domains.0.has_zone' => false]), StageKey::Zone, 'no zone'));
    it('fails when the hostname has no record', fn () => expectFailureAt(
        simulate(['domains.0.records' => [['name' => 'www', 'type' => 'A', 'value' => '203.0.113.10']]]), StageKey::Zone, '"@"'));
    it('fails for a CNAME that leads nowhere', fn () => expectFailureAt(
        simulate(['domains.0.records.1' => ['name' => 'www', 'type' => 'CNAME', 'value' => 'ghost.example.test']], 'https://www.example.test/'), StageKey::Zone, 'ghost.example.test'));
    it('follows a CNAME to an address', fn () => expect(
        simulate(['domains.0.records.1' => ['name' => 'www', 'type' => 'CNAME', 'value' => '@']], 'https://www.example.test/')->passed())->toBeTrue());
    it('accepts a wildcard record', fn () => expect(
        simulate(['domains.0.records.1' => ['name' => '*', 'type' => 'A', 'value' => '203.0.113.10']], 'https://www.example.test/')->passed())->toBeTrue());
});

describe('4. DNS resolution', function () {
    it('fails for a wrong address', fn () => expectFailureAt(
        simulate(['domains.0.records.0.value' => '198.51.100.23']), StageKey::Resolution, '198.51.100.23'));
    it('fails on a stale cached answer and says how long it lasts', function () {
        $cache = new DnsCache;
        $cache->put('example.test', 'A', 'NOERROR', [['name' => 'example.test', 'type' => 'A', 'value' => '198.51.100.23', 'ttl' => 7200]], VirtualClock::START + 7200);

        expectFailureAt(simulate(cache: $cache), StageKey::Resolution, '2h');
        expect(simulate(now: VirtualClock::START + 7201, cache: $cache)->passed())->toBeTrue();
    });
    it('fails while nameserver changes propagate', function () {
        $overrides = ['domains.0.previous_nameservers' => ['ns1.oldhost.test'], 'domains.0.nameservers_changed_ago' => 60];

        expectFailureAt(simulate($overrides), StageKey::Resolution, 'not propagated');
        expect(simulate($overrides, now: VirtualClock::START + 3600)->passed())->toBeTrue();
    });
    it('warns when only the cache still holds the right answer', function () {
        $cache = new DnsCache;
        simulate(cache: $cache);

        expect(simulate(['domains.0.records.0.value' => '198.51.100.23'], cache: $cache)->status(StageKey::Resolution))->toBe(StageStatus::Warn);
    });
    it('warns about a stray AAAA record', fn () => expect(
        simulate(['domains.0.records.2' => ['name' => '@', 'type' => 'AAAA', 'value' => '2001:db8::99']])->status(StageKey::Resolution))->toBe(StageStatus::Warn));
});

describe('5. network reachability', function () {
    it('fails for a private address', function () {
        $report = simulate(['domains.0.records.0.value' => '192.168.1.10']);

        expectFailureAt($report, StageKey::Reachability, 'private');
        expect($report->status(StageKey::Resolution))->toBe(StageStatus::Warn);
    });
    it('fails when the server itself has a private address', fn () => expectFailureAt(
        simulate(['domains.0.records.0.value' => '10.0.0.5', 'servers.0.ipv4' => '10.0.0.5']), StageKey::Reachability, 'private'));
    it('fails when routing is broken', fn () => expectFailureAt(simulate(['servers.0.network_reachable' => false]), StageKey::Reachability, 'route'));
    it('fails when the server is powered off', fn () => expectFailureAt(simulate(['servers.0.status' => 'stopped']), StageKey::Reachability, 'powered off'));
});

describe('6. firewall', function () {
    it('fails on a deny rule', fn () => expectFailureAt(simulate(['servers.0.firewall.2.action' => 'deny']), StageKey::Firewall, 'denies port 443'));
    it('denies by default', fn () => expectFailureAt(simulate(['servers.0.firewall' => []]), StageKey::Firewall, 'default policy'));
    it('only needs port 80 for http', fn () => expect(
        simulate(['servers.0.firewall.2.action' => 'deny'], 'http://example.test/')->passed())->toBeTrue());
    it('warns when 80 is closed on an https site', fn () => expect(
        simulate(['servers.0.firewall.1.action' => 'deny'])->status(StageKey::Firewall))->toBe(StageStatus::Warn));
});

describe('7. server and service', function () {
    it('fails when nginx is stopped', fn () => expectFailureAt(simulate(['servers.0.services.0.status' => 'stopped']), StageKey::Service, 'stopped'));
    it('fails with no web server installed', fn () => expectFailureAt(simulate(['servers.0.services' => []]), StageKey::Service, 'No web server'));
    it('fails when nothing listens on the port', fn () => expectFailureAt(simulate(['servers.0.services.0.ports' => [80]]), StageKey::Service, 'not listening'));
});

describe('8. virtual host', function () {
    it('fails when no server name matches', fn () => expectFailureAt(simulate([
        'servers.0.virtual_hosts.0.server_name' => 'old.test', 'servers.0.virtual_hosts.0.aliases' => [],
    ]), StageKey::VirtualHost, 'old.test'));
    it('fails with no virtual hosts', fn () => expectFailureAt(simulate(['servers.0.virtual_hosts' => []]), StageKey::VirtualHost, 'welcome page'));
    it('ignores vhosts of the web server that is not running', fn () => expectFailureAt(
        simulate(['servers.0.virtual_hosts.0.web_server' => 'apache']), StageKey::VirtualHost));
});

describe('9. SSL/TLS', function () {
    $certificate = 'servers.0.certificates.0.';

    it('fails without a certificate', fn () => expectFailureAt(simulate(['servers.0.virtual_hosts.0.certificate' => null]), StageKey::Ssl, 'no certificate'));
    it('fails when expired', fn () => expectFailureAt(simulate([$certificate.'expires_in_days' => -1]), StageKey::Ssl, 'expired'));
    it('fails once the clock passes expiry', fn () => expectFailureAt(simulate(now: VirtualClock::START + 81 * 86400), StageKey::Ssl, 'expired'));
    it('fails on a name mismatch', fn () => expectFailureAt(
        simulate([$certificate.'sans' => ['www.example.test']]), StageKey::Ssl, 'not for example.test'));
    it('does not let a wildcard cover the root', fn () => expectFailureAt(simulate([$certificate.'sans' => ['*.example.test']]), StageKey::Ssl));
    it('lets a wildcard cover www', fn () => expect(
        simulate([$certificate.'sans' => ['*.example.test']], 'https://www.example.test/')->passed())->toBeTrue());
    it('fails when self-signed', fn () => expectFailureAt(simulate([$certificate.'issuer' => 'self_signed']), StageKey::Ssl, 'self-signed'));
    it('warns shortly before expiry', fn () => expect(simulate([$certificate.'expires_in_days' => 3])->status(StageKey::Ssl))->toBe(StageStatus::Warn));
    it('warns on plain http', fn () => expect(simulate(url: 'http://example.test/')->status(StageKey::Ssl))->toBe(StageStatus::Warn));
});

describe('10. application', function () {
    it('returns the configured error', function (string $appState, int $status) {
        $report = simulate(['servers.0.virtual_hosts.0.app_state' => $appState]);

        expectFailureAt($report, StageKey::Application);
        expect($report->httpStatus)->toBe($status);
    })->with([['forbidden', 403], ['not_found', 404], ['server_error', 500]]);

    it('returns 502 when PHP-FPM is down', function () {
        $report = simulate(['servers.0.virtual_hosts.0.uses_php' => true]);

        expectFailureAt($report, StageKey::Application, 'PHP-FPM');
        expect($report->httpStatus)->toBe(502);
    });

    it('returns 200 when PHP-FPM runs', fn () => expect(simulate([
        'servers.0.virtual_hosts.0.uses_php' => true,
        'servers.0.services.1' => ['type' => 'php-fpm', 'status' => 'running', 'ports' => []],
    ])->httpStatus)->toBe(200));

    it('returns 404 for a missing path', fn () => expect(simulate(url: 'https://example.test/nope')->httpStatus)->toBe(404));
});
