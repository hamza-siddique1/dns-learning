<?php

namespace App\Http\Controllers;

use App\Http\Requests\ClockRequest;
use App\Models\LabInstance;
use App\Services\LabInstanceService;
use App\Simulation\VirtualClock;
use Illuminate\Http\RedirectResponse;

class ClockController extends Controller
{
    public function store(ClockRequest $request, LabInstance $labInstance, LabInstanceService $instances): RedirectResponse
    {
        $seconds = (int) $request->validated('seconds');
        $instances->advanceClock($labInstance, $seconds);

        return back()->with('success', 'Time advanced by '.VirtualClock::duration($seconds).'.');
    }
}
