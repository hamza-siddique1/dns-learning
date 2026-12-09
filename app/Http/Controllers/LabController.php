<?php

namespace App\Http\Controllers;

use App\Models\Lab;
use App\Services\LabInstanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LabController extends Controller
{
    public function index(Request $request): Response
    {
        $progress = $request->user()->labProgress()->get()->keyBy('lab_id');

        return Inertia::render('Labs/Index', [
            'labs' => Lab::orderBy('position')->get()->map(fn (Lab $lab) => [
                ...$lab->only(['slug', 'title', 'difficulty', 'position', 'xp', 'guided', 'story']),
                'status' => $progress->get($lab->id)?->status->value,
            ]),
        ]);
    }

    /** Open the student's own instance of this lab, creating it the first time. */
    public function start(Request $request, Lab $lab, LabInstanceService $instances): RedirectResponse
    {
        return redirect()->route('instances.show', $instances->start($request->user(), $lab));
    }
}
