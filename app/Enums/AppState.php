<?php

namespace App\Enums;

enum AppState: string
{
    case Healthy = 'healthy';
    case Forbidden = 'forbidden';
    case NotFound = 'not_found';
    case ServerError = 'server_error';
}
