<?php

namespace App\Http\Controllers;

use App\Http\Requests\VisitRequest;
use App\Models\LabInstance;
use App\Services\VisitService;
use App\Simulation\SimulatedRequest;
use Illuminate\Http\RedirectResponse;

class VisitController extends Controller
{
    public function store(VisitRequest $request, LabInstance $labInstance, VisitService $visits): RedirectResponse
    {
        $visits->visit($labInstance, SimulatedRequest::fromUrl($request->validated('url')));

        return back();
    }
}
