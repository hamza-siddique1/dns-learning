<?php

namespace App\Http\Controllers\Panels;

use App\Enums\ServiceStatus;
use App\Enums\ServiceType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Panels\InstallServiceRequest;
use App\Http\Requests\Panels\UpdateServiceRequest;
use App\Models\LabInstance;
use App\Models\Server;
use App\Models\Service;
use App\Services\LabInstanceService;
use Illuminate\Http\RedirectResponse;

class ServiceController extends Controller
{
    public function __construct(private readonly LabInstanceService $instances) {}

    public function store(InstallServiceRequest $request, LabInstance $labInstance, Server $server): RedirectResponse
    {
        $type = ServiceType::from($request->validated('type'));
        $server->services()->create([
            'type' => $type,
            'status' => ServiceStatus::Stopped,
            'ports' => $type->isWebServer() ? [80, 443] : [],
        ]);
        $this->instances->changed($labInstance, "Installed {$type->value} on {$server->name}");

        return back()->with('success', "{$type->value} installed. Start it when you are ready.");
    }

    public function update(UpdateServiceRequest $request, LabInstance $labInstance, Server $server, Service $service): RedirectResponse
    {
        $service->update($request->validated());
        $verb = $service->status === ServiceStatus::Running ? 'Started' : 'Stopped';
        $this->instances->changed($labInstance, "{$verb} {$service->type->value} on {$server->name}");

        return back()->with('success', "{$verb} {$service->type->value}.");
    }
}
