<?php

namespace Database\Seeders\Labs;

class FirstLookLab extends LabDefinition
{
    protected string $domain = 'bakery.test';

    public function slug(): string
    {
        return 'first-look';
    }

    public function title(): string
    {
        return 'Follow a request (guided)';
    }

    public function guided(): bool
    {
        return true;
    }

    public function xp(): int
    {
        return 50;
    }

    public function story(): string
    {
        return 'The bakery website works. Before you fix broken sites, watch a healthy request travel through all ten stages.';
    }

    public function goal(): string
    {
        return "1. Click “Visit site” and open each stage in the Diagnosis tab.\n"
            ."2. In the Terminal, run: whois bakery.test, dig bakery.test and curl -I https://bakery.test\n"
            ."3. Experiment: stop nginx in Control panels, visit again, then start it.\n"
            .'The lab completes when you visit the site and it loads.';
    }

    public function startingState(): array
    {
        return $this->healthy();
    }

    public function explanation(): string
    {
        return 'A browser needs a registered domain, delegated to the right nameservers, whose zone returns your server\'s address. '
            .'Then the network must reach that address, the firewall must allow the port, a web server must be listening, '
            .'a virtual host must match the name, the certificate must be valid, and the application must answer 200. '
            .'When something breaks, find the first link in that chain that fails.';
    }
}
