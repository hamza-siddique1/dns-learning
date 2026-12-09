<?php

namespace App\Enums;

enum CertificateIssuer: string
{
    case LetsEncrypt = 'lets_encrypt';
    case SelfSigned = 'self_signed';

    public function label(): string
    {
        return match ($this) {
            self::LetsEncrypt => "Let's Encrypt (trusted)",
            self::SelfSigned => 'Self-signed',
        };
    }
}
