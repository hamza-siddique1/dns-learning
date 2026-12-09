<?php

namespace App\Enums;

enum StageKey: string
{
    case Registration = 'registration';
    case Nameservers = 'nameservers';
    case Zone = 'zone';
    case Resolution = 'resolution';
    case Reachability = 'reachability';
    case Firewall = 'firewall';
    case Service = 'service';
    case VirtualHost = 'virtual_host';
    case Ssl = 'ssl';
    case Application = 'application';

    public function title(): string
    {
        return match ($this) {
            self::Registration => 'Domain registration',
            self::Nameservers => 'Nameservers',
            self::Zone => 'DNS zone',
            self::Resolution => 'DNS resolution',
            self::Reachability => 'Network reachability',
            self::Firewall => 'Firewall',
            self::Service => 'Server and service',
            self::VirtualHost => 'Virtual host',
            self::Ssl => 'SSL/TLS',
            self::Application => 'Application response',
        };
    }
}
