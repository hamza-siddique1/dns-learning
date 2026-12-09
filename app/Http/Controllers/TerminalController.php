<?php

namespace App\Http\Controllers;

use App\Http\Requests\TerminalRequest;
use App\Models\LabInstance;
use App\Services\TerminalService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class TerminalController extends Controller
{
    public function store(TerminalRequest $request, LabInstance $labInstance, TerminalService $terminal): RedirectResponse
    {
        $terminal->run($labInstance, $request->validated('command'));

        return back();
    }

    public function destroy(LabInstance $labInstance): RedirectResponse
    {
        Gate::authorize('update', $labInstance);
        $labInstance->commands()->delete();

        return back();
    }
}
