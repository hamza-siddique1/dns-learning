<?php

namespace App\Simulation\Stages;

use App\Enums\StageKey;
use App\Simulation\PipelineContext;
use App\Simulation\StageResult;

class DomainRegistrationStage extends BaseStage
{
    private const EXPIRY_WARNING_DAYS = 30;

    public function key(): StageKey
    {
        return StageKey::Registration;
    }

    public function checks(): string
    {
        return 'Is the domain registered and not expired?';
    }

    public function run(PipelineContext $context): StageResult
    {
        $domain = $context->domain;
        $name = $domain?->name ?? $context->request->host;

        if ($domain === null || ! $domain->registered) {
            return $this->fail(
                "$ whois {$name}\nNo match for domain \"".strtoupper($name).'".',
                "Nobody has registered {$name}, so there is nothing on the internet to point at your site.",
                [
                    'A request starts with the domain name. Does anyone own this one?',
                    'Open the Registrar panel and check the registration status of the domain.',
                    "Register {$name} in the Registrar panel.",
                ],
            );
        }

        $expires = gmdate('Y-m-d\TH:i:s\Z', $domain->expiresAt);
        $found = "$ whois {$name}\nDomain Name: ".strtoupper($name)."\nRegistry Expiry Date: {$expires}";

        if ($domain->expiresAt <= $context->now) {
            return $this->fail(
                $found."\nDomain Status: redemptionPeriod",
                "The registration for {$name} expired on ".gmdate('j M Y', $domain->expiresAt).'. The registry stops publishing an expired domain, so browsers cannot find it.',
                [
                    'Check the dates on the domain, and compare them with the lab clock.',
                    'The registration has run out. The Registrar panel can fix that.',
                    "Renew {$name} in the Registrar panel.",
                ],
            );
        }

        $days = intdiv($domain->expiresAt - $context->now, 86400);

        if ($days < self::EXPIRY_WARNING_DAYS) {
            return $this->warn(
                $found."\nDomain Status: ok",
                "The domain works today, but it expires in {$days} day(s). Renew it before the site disappears.",
                ['Look at the expiry date.', 'It is very close.', 'Renew the domain in the Registrar panel.'],
            );
        }

        return $this->pass($found."\nDomain Status: ok", "{$name} is registered and valid for another {$days} days.");
    }
}
