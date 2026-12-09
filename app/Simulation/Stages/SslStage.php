<?php

namespace App\Simulation\Stages;

use App\Enums\CertificateIssuer;
use App\Enums\StageKey;
use App\Simulation\PipelineContext;
use App\Simulation\StageResult;

class SslStage extends BaseStage
{
    private const EXPIRY_WARNING_DAYS = 14;

    public function key(): StageKey
    {
        return StageKey::Ssl;
    }

    public function checks(): string
    {
        return 'Is there a certificate that is current, matches the hostname, and is trusted?';
    }

    public function run(PipelineContext $context): StageResult
    {
        $host = $context->request->host;

        if (! $context->request->isSecure()) {
            return $this->warn(
                'Plain HTTP: no TLS handshake.',
                'This request is not encrypted. Anyone on the path can read or change it. Try the https:// address.',
                ['Look at the URL.', 'It starts with http://.', "Visit https://{$host}/ instead."],
            );
        }

        $certificate = $context->virtualHost->certificate;
        $command = "$ openssl s_client -connect {$host}:443 -servername {$host}\n";

        if ($certificate === null) {
            return $this->fail(
                $command.'no peer certificate available',
                'The virtual host has no certificate, so the secure connection cannot be set up.',
                [
                    'HTTPS needs proof of identity.',
                    'Check which certificate the virtual host uses.',
                    "In the Web panel, issue a trusted certificate for {$host} and assign it to the virtual host.",
                ],
            );
        }

        $found = $command
            ."subject=CN = {$certificate->commonName}\n"
            .'issuer='.($certificate->issuer === CertificateIssuer::SelfSigned ? "CN = {$certificate->commonName}" : "C = US, O = Let's Encrypt, CN = R11")."\n"
            .'X509v3 Subject Alternative Name: '.implode(', ', array_map(fn ($s) => "DNS:{$s}", $certificate->sans))."\n"
            .'notBefore='.gmdate('M j H:i:s Y', $certificate->issuedAt)." GMT\n"
            .'notAfter='.gmdate('M j H:i:s Y', $certificate->expiresAt).' GMT';

        $reissue = "Issue a new Let's Encrypt certificate covering {$host} in the Web panel and assign it to the virtual host.";

        if ($certificate->expiresAt <= $context->now) {
            return $this->fail(
                $found."\nVerify return code: 10 (certificate has expired)",
                'The certificate expired on '.gmdate('j M Y', $certificate->expiresAt).'. Browsers refuse it and show a security warning.',
                ['Certificates do not last forever.', 'Compare the notAfter date with the lab clock.', $reissue],
            );
        }

        if (! $certificate->covers($host)) {
            return $this->fail(
                $found."\nVerify return code: 62 (hostname mismatch)",
                'The certificate is for '.implode(', ', $certificate->sans).", not for {$host}. The browser cannot be sure it reached the right site.",
                ['Whose name is on the certificate?', "Check whether {$host} is in the Subject Alternative Name list.", $reissue],
            );
        }

        if ($certificate->issuer === CertificateIssuer::SelfSigned) {
            return $this->fail(
                $found."\nVerify return code: 18 (self-signed certificate)",
                'The certificate is self-signed: the site vouches for itself. No browser trusts that.',
                ['Who signed this certificate?', 'The issuer is the same as the subject.', $reissue],
            );
        }

        $days = intdiv($certificate->expiresAt - $context->now, 86400);

        if ($days < self::EXPIRY_WARNING_DAYS) {
            return $this->warn(
                $found."\nVerify return code: 0 (ok)",
                "The certificate is valid but expires in {$days} day(s). Renew it now.",
                ['Check the dates.', 'It runs out soon.', $reissue],
            );
        }

        return $this->pass($found."\nVerify return code: 0 (ok)", "The certificate is trusted, matches {$host}, and is valid for {$days} more days.");
    }
}
