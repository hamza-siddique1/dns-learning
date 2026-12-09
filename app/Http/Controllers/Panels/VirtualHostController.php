<?php

namespace App\Http\Controllers\Panels;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panels\VirtualHostRequest;
use App\Models\LabInstance;
use App\Models\Server;
use App\Models\VirtualHost;
use App\Services\LabInstanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class VirtualHostController extends Controller
{
    public function __construct(private readonly LabInstanceService $instances) {}

    public function store(VirtualHostRequest $request, LabInstance $labInstance, Server $server): RedirectResponse
    {
        $vhost = $server->virtualHosts()->create($request->validated());
        $this->keepSingleDefault($server, $vhost);
        $this->instances->changed($labInstance, "Added virtual host {$vhost->server_name}");

        return back()->with('success', 'Virtual host added.');
    }

    public function update(VirtualHostRequest $request, LabInstance $labInstance, Server $server, VirtualHost $virtualHost): RedirectResponse
    {
        $virtualHost->update($request->validated());
        $this->keepSingleDefault($server, $virtualHost);
        $this->instances->changed($labInstance, "Changed virtual host {$virtualHost->server_name}");

        return back()->with('success', 'Virtual host saved.');
    }

    public function destroy(LabInstance $labInstance, Server $server, VirtualHost $virtualHost): RedirectResponse
    {
        Gate::authorize('update', $labInstance);
        $virtualHost->delete();
        $this->instances->changed($labInstance, "Deleted virtual host {$virtualHost->server_name}");

        return back()->with('success', 'Virtual host deleted.');
    }

    private function keepSingleDefault(Server $server, VirtualHost $vhost): void
    {
        if ($vhost->is_default) {
            $server->virtualHosts()->whereKeyNot($vhost->id)->where('web_server', $vhost->web_server)->update(['is_default' => false]);
        }
    }
}
