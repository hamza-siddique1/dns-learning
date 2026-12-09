<?php

namespace App\Enums;

enum StageStatus: string
{
    case Pass = 'pass';
    case Fail = 'fail';
    case Warn = 'warn';
    case NotReached = 'not_reached';
}
