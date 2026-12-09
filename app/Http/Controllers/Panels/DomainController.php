<?php

namespace App\Http\Controllers\Panels;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panels\UpdateDomainRequest;
use App\Models\Domain;
use App\Models\LabInstance;
use App\Services\RegistrarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class DomainController extends Controller
{
    public function __construct(private readonly RegistrarService $registrar) {}

    public function update(UpdateDomainRequest $request, LabInstance $labInstance, Domain $domain): RedirectResponse
    {
        $this->registrar->update($labInstance, $domain, $request->validated());

        return back()->with('success', 'Registrar settings saved.');
    }

    public function renew(LabInstance $labInstance, Domain $domain): RedirectResponse
    {
        Gate::authorize('update', $labInstance);
        $this->registrar->renew($labInstance, $domain);

        return back()->with('success', "{$domain->name} renewed for one year.");
    }

    public function createZone(LabInstance $labInstance, Domain $domain): RedirectResponse
    {
        Gate::authorize('update', $labInstance);
        $this->registrar->createZone($labInstance, $domain);

        return back()->with('success', 'DNS zone created.');
    }
}
