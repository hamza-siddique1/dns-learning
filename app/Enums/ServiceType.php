<?php

namespace App\Enums;

enum ServiceType: string
{
    case Nginx = 'nginx';
    case Apache = 'apache';
    case PhpFpm = 'php-fpm';

    public function isWebServer(): bool
    {
        return $this !== self::PhpFpm;
    }
}
