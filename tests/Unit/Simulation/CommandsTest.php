<?php

use App\Simulation\Dns\DnsCache;

describe('dig', function () {
    it('prints a realistic answer', function () {
        $output = terminal('dig example.test')->output;

        expect($output)->toContain('status: NOERROR')->toContain(';; ANSWER SECTION:')->toContain('SERVER: 198.51.100.53#53')
            ->toMatch('/example\.test\.\s+3600\s+IN\s+A\s+203\.0\.113\.10/');
    });
    it('supports types and +short', function () {
        expect(terminal('dig example.test MX +short')->output)->toBe('10 mail.example.test.')
            ->and(terminal('dig +short example.test')->output)->toBe('203.0.113.10')
            ->and(terminal('dig example.test NS +short')->output)->toContain('ns1.clouddns.test.');
    });
    it('shows NXDOMAIN with the SOA', fn () => expect(terminal('dig nope.example.test')->output)->toContain('status: NXDOMAIN')->toContain('SOA'));
    it('separates the cache from the authoritative server', function () {
        $cache = new DnsCache;
        terminal('dig example.test', cache: $cache);
        $changed = ['domains.0.records.0.value' => '203.0.113.99'];

        expect(terminal('dig +short example.test', $changed, $cache)->output)->toBe('203.0.113.10')
            ->and(terminal('dig @ns1.clouddns.test example.test', $changed, $cache)->output)->toContain('203.0.113.99')->toContain('flags: qr aa');
    });
    it('rejects an unknown server and a missing name', function () {
        expect(terminal('dig @nowhere.test example.test')->exitCode)->toBe(9)
            ->and(terminal('dig')->output)->toStartWith('Usage:');
    });
});

describe('nslookup', function () {
    it('prints the address', fn () => expect(terminal('nslookup example.test')->output)
        ->toContain('Non-authoritative answer:')->toContain('Address: 203.0.113.10'));
    it('reports a missing name', fn () => expect(terminal('nslookup nope.example.test')->output)
        ->toContain("server can't find nope.example.test: NXDOMAIN"));
    it('supports -type', fn () => expect(terminal('nslookup -type=txt example.test')->output)->toContain('v=spf1'));
});

describe('whois', function () {
    it('shows expiry and nameservers', fn () => expect(terminal('whois www.example.test')->output)
        ->toContain('Domain Name: EXAMPLE.TEST')->toContain('Registry Expiry Date: 2026-12-27')->toContain('Name Server: NS1.CLOUDDNS.TEST'));
    it('says when there is no match', fn () => expect(terminal('whois other.test')->output)->toBe('No match for domain "OTHER.TEST".'));
});

describe('ping', function () {
    it('gets replies from a running server', fn () => expect(terminal('ping example.test')->output)
        ->toContain('PING example.test (203.0.113.10)')->toContain('4 packets transmitted, 4 received, 0% packet loss')->toContain('rtt min/avg/max'));
    it('loses every packet to a stopped server', fn () => expect(terminal('ping -c 2 example.test', ['servers.0.status' => 'stopped'])->output)
        ->toContain('2 packets transmitted, 0 received, 100% packet loss'));
    it('still answers when the web port is firewalled', fn () => expect(terminal('ping example.test', ['servers.0.firewall' => []])->exitCode)->toBe(0));
    it('fails for an unknown name', fn () => expect(terminal('ping nope.example.test')->output)->toContain('Name or service not known'));
});

describe('traceroute', function () {
    it('reaches the server', fn () => expect(terminal('traceroute example.test')->output)
        ->toContain('30 hops max')->toMatch('/ 5  example\.test \(203\.0\.113\.10\)/'));
    it('trails off when unreachable', fn () => expect(terminal('traceroute example.test', ['servers.0.network_reachable' => false])->output)->toContain('* * *'));
});

describe('curl', function () {
    it('prints response headers', fn () => expect(terminal('curl -I https://example.test')->output)
        ->toStartWith('HTTP/1.1 200 OK')->toContain('Server: nginx/1.24.0'));
    it('prints the body without -I', fn () => expect(terminal('curl https://example.test')->output)->toContain('It works: example.test'));
    it('reports each kind of failure like curl does', function (array $overrides, int $exit, string $text) {
        $result = terminal('curl -I https://example.test', $overrides);

        expect($result->exitCode)->toBe($exit)->and($result->output)->toContain($text);
    })->with([
        'unresolvable' => [['domains.0.records' => []], 6, 'Could not resolve host'],
        'firewall' => [['servers.0.firewall' => []], 28, 'Connection timed out'],
        'service' => [['servers.0.services.0.status' => 'stopped'], 7, 'Connection refused'],
        'expired certificate' => [['servers.0.certificates.0.expires_in_days' => -1], 60, 'certificate has expired'],
        'self-signed' => [['servers.0.certificates.0.issuer' => 'self_signed'], 60, 'self-signed certificate'],
    ]);
    it('skips verification with -k', fn () => expect(terminal('curl -kI https://example.test', ['servers.0.certificates.0.issuer' => 'self_signed'])->output)->toStartWith('HTTP/1.1 200'));
    it('shows the error status', fn () => expect(terminal('curl -I https://example.test', ['servers.0.virtual_hosts.0.app_state' => 'server_error'])->output)->toStartWith('HTTP/1.1 500'));
    it('shows the default site on a vhost mismatch', fn () => expect(terminal('curl http://example.test', [
        'servers.0.virtual_hosts.0.server_name' => 'old.test', 'servers.0.virtual_hosts.0.aliases' => [],
    ])->output)->toContain('Welcome to old.test'));
    it('defaults to http', fn () => expect(terminal('curl -I example.test', ['servers.0.firewall.2.action' => 'deny'])->exitCode)->toBe(0));
});

test('unknown commands and help', function () {
    expect(terminal('rm -rf /')->exitCode)->toBe(127)
        ->and(terminal('rm -rf /')->output)->toContain('command not found')
        ->and(terminal('help')->output)->toContain('traceroute host')
        ->and(terminal('   ')->output)->toBe('');
});
