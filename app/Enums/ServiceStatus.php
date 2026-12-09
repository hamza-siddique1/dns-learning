<?php

namespace App\Enums;

enum ServiceStatus: string
{
    case Running = 'running';
    case Stopped = 'stopped';
}
