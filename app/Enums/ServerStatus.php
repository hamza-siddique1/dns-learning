<?php

namespace App\Enums;

enum ServerStatus: string
{
    case Running = 'running';
    case Stopped = 'stopped';
}
