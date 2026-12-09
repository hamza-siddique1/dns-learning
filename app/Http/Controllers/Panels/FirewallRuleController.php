<?php

namespace App\Http\Controllers\Panels;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panels\FirewallRuleRequest;
use App\Models\FirewallRule;
use App\Models\LabInstance;
use App\Models\Server;
use App\Services\LabInstanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class FirewallRuleController extends Controller
{
    public function __construct(private readonly LabInstanceService $instances) {}

    /** One rule per port: saving a port again replaces its action. */
    public function store(FirewallRuleRequest $request, LabInstance $labInstance, Server $server): RedirectResponse
    {
        $data = $request->validated();
        $server->rules()->updateOrCreate(['port' => $data['port']], ['action' => $data['action']]);
        $this->instances->changed($labInstance, "Firewall on {$server->name}: {$data['action']} port {$data['port']}");

        return back()->with('success', 'Firewall rule saved.');
    }

    public function destroy(LabInstance $labInstance, Server $server, FirewallRule $rule): RedirectResponse
    {
        Gate::authorize('update', $labInstance);
        $rule->delete();
        $this->instances->changed($labInstance, "Firewall on {$server->name}: removed rule for port {$rule->port}");

        return back()->with('success', 'Firewall rule removed.');
    }
}
