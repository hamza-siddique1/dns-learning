<?php

namespace App\Simulation\Commands;

use App\Enums\CertificateIssuer;
use App\Enums\StageKey;
use App\Simulation\DnsResolver;
use App\Simulation\PipelineContext;
use App\Simulation\SimulatedRequest;
use App\Simulation\Stages;
use App\Simulation\State\CertificateState;

/**
 * curl only cares about what happens on the wire, so it starts from whatever address
 * the resolver returns and then runs the connection stages of the pipeline.
 */
class CurlCommand implements Command
{
    private const CONNECTION_STAGES = [
        Stages\ReachabilityStage::class,
        Stages\FirewallStage::class,
        Stages\ServiceStage::class,
        Stages\VirtualHostStage::class,
        Stages\SslStage::class,
        Stages\ApplicationStage::class,
    ];

    public function name(): string
    {
        return 'curl';
    }

    public function usage(): string
    {
        return 'curl [-I] [-k] url';
    }

    public function description(): string
    {
        return 'Request a web page (-I headers only, -k skip TLS check)';
    }

    public function run(array $args, CommandContext $context): CommandResult
    {
        $headersOnly = $insecure = false;
        $urls = [];

        foreach ($args as $arg) {
            if (preg_match('/^-([IkLsv]+)$/', $arg, $m)) {
                $headersOnly = $headersOnly || str_contains($m[1], 'I');
                $insecure = $insecure || str_contains($m[1], 'k');
            } elseif ($arg === '--head') {
                $headersOnly = true;
            } elseif ($arg === '--insecure') {
                $insecure = true;
            } elseif (str_starts_with($arg, '-')) {
                return new CommandResult("curl: option {$arg}: is unknown", 2);
            } else {
                $urls[] = $arg;
            }
        }

        if (count($urls) !== 1) {
            return new CommandResult("Usage: {$this->usage()}", 2);
        }

        try {
            $request = SimulatedRequest::fromUrl($urls[0], 'http');
        } catch (\InvalidArgumentException) {
            return new CommandResult('curl: (3) URL rejected: Malformed input to a URL function', 3);
        }

        $host = $request->host;
        $port = $request->port();

        if (($ip = $context->lookupAddress($host)) === null) {
            return new CommandResult("curl: (6) Could not resolve host: {$host}", 6);
        }

        if ($ip === DnsResolver::PARKING_IP) {
            return $request->isSecure() && ! $insecure
                ? $this->certificateError('no alternative certificate subject name matches target host name \''.$host.'\'')
                : $this->response(200, 'OK', 'parking', "<h1>{$host} is parked</h1>", $headersOnly, $context);
        }

        $pipeline = new PipelineContext($context->snapshot, $request, $context->resolver, $context->now);
        $pipeline->ip = $ip;

        foreach (self::CONNECTION_STAGES as $class) {
            $result = (new $class)->run($pipeline);

            if (! $result->failed()) {
                continue;
            }

            switch ($result->stage) {
                case StageKey::Reachability:
                case StageKey::Firewall:
                    return new CommandResult("curl: (28) Failed to connect to {$host} port {$port} after 130002 ms: Connection timed out", 28);

                case StageKey::Service:
                    return new CommandResult("curl: (7) Failed to connect to {$host} port {$port} after 24 ms: Connection refused", 7);

                case StageKey::VirtualHost:
                    $type = $pipeline->service->type;
                    $default = $pipeline->server->defaultVirtualHost($type);

                    if ($request->isSecure() && ! $insecure && ($error = $this->tlsProblem($default?->certificate, $host, $context->now))) {
                        return $error;
                    }

                    $body = $default ? "<h1>Welcome to {$default->serverName}</h1>" : "<h1>Welcome to {$type->value}!</h1>";

                    return $this->response(200, 'OK', $type->value, $body, $headersOnly, $context);

                case StageKey::Ssl:
                    if ($insecure && $pipeline->virtualHost->certificate !== null) {
                        continue 2;
                    }

                    return $this->tlsProblem($pipeline->virtualHost->certificate, $host, $context->now);

                default:
                    break 2;
            }
        }

        $status = $pipeline->httpStatus;
        $reason = [200 => 'OK', 403 => 'Forbidden', 404 => 'Not Found', 500 => 'Internal Server Error', 502 => 'Bad Gateway'][$status];
        $body = $status === 200 ? "<h1>It works: {$pipeline->virtualHost->serverName}</h1>" : "<h1>{$status} {$reason}</h1>";

        return $this->response($status, $reason, $pipeline->service->type->value, $body, $headersOnly, $context);
    }

    private function tlsProblem(?CertificateState $certificate, string $host, int $now): ?CommandResult
    {
        return match (true) {
            $certificate === null => new CommandResult('curl: (35) OpenSSL/3.0.13: error:0A000458:SSL routines::tlsv1 unrecognized name', 35),
            $certificate->expiresAt <= $now => $this->certificateError('certificate has expired'),
            ! $certificate->covers($host) => $this->certificateError("no alternative certificate subject name matches target host name '{$host}'"),
            $certificate->issuer === CertificateIssuer::SelfSigned => $this->certificateError('self-signed certificate'),
            default => null,
        };
    }

    private function certificateError(string $reason): CommandResult
    {
        return new CommandResult(
            "curl: (60) SSL certificate problem: {$reason}\nMore details here: https://curl.se/docs/sslcerts.html\n\ncurl failed to verify the legitimacy of the server and therefore could not\nestablish a secure connection to it.",
            60,
        );
    }

    private function response(int $status, string $reason, string $server, string $body, bool $headersOnly, CommandContext $context): CommandResult
    {
        $html = "<!doctype html>\n<html><body>{$body}</body></html>";

        if (! $headersOnly) {
            return new CommandResult($html);
        }

        $software = ['nginx' => 'nginx/1.24.0', 'apache' => 'Apache/2.4.58 (Ubuntu)'][$server] ?? $server;

        return new CommandResult(implode("\n", [
            "HTTP/1.1 {$status} {$reason}",
            "Server: {$software}",
            'Date: '.gmdate('D, d M Y H:i:s', $context->now).' GMT',
            'Content-Type: text/html; charset=UTF-8',
            'Content-Length: '.strlen($html),
            'Connection: keep-alive',
        ]));
    }
}
