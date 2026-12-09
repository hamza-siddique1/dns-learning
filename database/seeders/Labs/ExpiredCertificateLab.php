<?php

namespace Database\Seeders\Labs;

class ExpiredCertificateLab extends LabDefinition
{
    protected string $domain = 'clinic.test';

    public function slug(): string
    {
        return 'expired-certificate';
    }

    public function title(): string
    {
        return 'Your connection is not private';
    }

    public function difficulty(): string
    {
        return 'Intermediate';
    }

    public function story(): string
    {
        return 'Patients at the clinic suddenly see a full-page browser security warning.';
    }

    public function goal(): string
    {
        return 'Serve the site with a valid, trusted certificate for both names.';
    }

    public function startingState(): array
    {
        $state = $this->healthy();
        $state['servers'][0]['certificates'][0]['expires_in_days'] = -2;

        return $state;
    }

    public function faults(): array
    {
        return [['stage' => 'ssl', 'description' => 'The certificate expired two days ago.']];
    }

    public function hints(): array
    {
        return ['ssl' => [
            'Read the certificate details in the “What was found” box.',
            'Check the notAfter date, the issuer and the list of names. A new certificate must get all three right.',
            'In the Web panel issue a Let\'s Encrypt certificate with names clinic.test and www.clinic.test, and assign it to the virtual host.',
        ]];
    }

    public function explanation(): string
    {
        return 'Browsers accept a certificate only if it is in date, lists the requested name, and is signed by a trusted authority. '
            .'A self-signed certificate fails the third test. Automate renewal so certificates never lapse.';
    }
}
