<?php

namespace App\Http\Controllers\Panels;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panels\IssueCertificateRequest;
use App\Models\Certificate;
use App\Models\LabInstance;
use App\Models\Server;
use App\Services\LabInstanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class CertificateController extends Controller
{
    public function __construct(private readonly LabInstanceService $instances) {}

    public function store(IssueCertificateRequest $request, LabInstance $labInstance, Server $server): RedirectResponse
    {
        $data = $request->validated();
        $now = $labInstance->virtual_time;
        $expiresAt = $now + $data['valid_days'] * 86400;

        $certificate = $server->certificates()->create([
            'common_name' => $data['common_name'],
            // The common name is not implied: browsers only read the alternative names.
            'sans' => $data['sans'] ?: [$data['common_name']],
            'issuer' => $data['issuer'],
            'issued_at' => min($now, $expiresAt - 90 * 86400 * (int) ($data['valid_days'] <= 0)),
            'expires_at' => $expiresAt,
        ]);

        if (! empty($data['virtual_host_id'])) {
            $server->virtualHosts()->whereKey($data['virtual_host_id'])->update(['certificate_id' => $certificate->id]);
        }

        $this->instances->changed($labInstance, "Issued a certificate for {$certificate->common_name} ({$certificate->issuer->label()})");

        return back()->with('success', 'Certificate issued.');
    }

    public function destroy(LabInstance $labInstance, Server $server, Certificate $certificate): RedirectResponse
    {
        Gate::authorize('update', $labInstance);
        $certificate->delete();
        $this->instances->changed($labInstance, "Deleted the certificate for {$certificate->common_name}");

        return back()->with('success', 'Certificate deleted.');
    }
}
