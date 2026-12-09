<?php

namespace App\Http\Controllers\Panels;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panels\UpdateServerRequest;
use App\Models\LabInstance;
use App\Models\Server;
use App\Services\LabInstanceService;
use Illuminate\Http\RedirectResponse;

class ServerController extends Controller
{
    public function update(UpdateServerRequest $request, LabInstance $labInstance, Server $server, LabInstanceService $instances): RedirectResponse
    {
        $server->update($request->validated());

        if ($changed = array_keys($server->getChanges())) {
            $instances->changed($labInstance, "Updated {$server->name}: ".implode(', ', array_diff($changed, ['updated_at'])));
        }

        return back()->with('success', 'Server saved.');
    }
}
