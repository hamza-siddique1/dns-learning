<?php

namespace App\Enums;

enum FirewallAction: string
{
    case Allow = 'allow';
    case Deny = 'deny';
}
