<?php

namespace App\Http\Controllers\Panels;

use App\Http\Controllers\Controller;
use App\Http\Requests\Panels\DnsRecordRequest;
use App\Models\DnsRecord;
use App\Models\Domain;
use App\Models\LabInstance;
use App\Services\LabInstanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class DnsRecordController extends Controller
{
    public function __construct(private readonly LabInstanceService $instances) {}

    public function store(DnsRecordRequest $request, LabInstance $labInstance, Domain $domain): RedirectResponse
    {
        if (! $domain->has_zone) {
            throw ValidationException::withMessages(['name' => 'Create the zone first.']);
        }

        $record = $domain->records()->create($request->record());
        $this->instances->changed($labInstance, "Added {$this->describe($record, $domain)}");

        return back()->with('success', 'Record added.');
    }

    public function update(DnsRecordRequest $request, LabInstance $labInstance, Domain $domain, DnsRecord $record): RedirectResponse
    {
        $record->update($request->record());
        $this->instances->changed($labInstance, "Changed to {$this->describe($record, $domain)}");

        return back()->with('success', 'Record saved.');
    }

    public function destroy(LabInstance $labInstance, Domain $domain, DnsRecord $record): RedirectResponse
    {
        Gate::authorize('update', $labInstance);
        $record->delete();
        $this->instances->changed($labInstance, "Deleted {$this->describe($record, $domain)}");

        return back()->with('success', 'Record deleted.');
    }

    private function describe(DnsRecord $record, Domain $domain): string
    {
        return "{$record->type->value} record \"{$record->name}\" in {$domain->name} -> {$record->value} (TTL {$record->ttl})";
    }
}
