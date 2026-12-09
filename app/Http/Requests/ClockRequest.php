<?php

namespace App\Http\Requests;

use App\Simulation\VirtualClock;
use Illuminate\Validation\Rule;

class ClockRequest extends LabInstanceRequest
{
    public function rules(): array
    {
        return ['seconds' => ['required', 'integer', Rule::in([VirtualClock::HOUR, VirtualClock::DAY])]];
    }
}
