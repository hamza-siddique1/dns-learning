<?php

namespace App\Http\Controllers;

use App\Enums\StageKey;
use App\Http\Requests\HintRequest;
use App\Models\LabInstance;
use App\Services\DiagnosisPresenter;
use App\Services\LabInstanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

class HintController extends Controller
{
    /** Reveal the next, stronger hint for a stage in the latest diagnosis. */
    public function store(HintRequest $request, LabInstance $labInstance, DiagnosisPresenter $diagnosis, LabInstanceService $instances): RedirectResponse
    {
        $stage = StageKey::from($request->validated('stage'));
        $result = collect($labInstance->last_report['stages'] ?? [])->firstWhere('stage', $stage->value);

        if (! in_array($result['status'] ?? null, ['fail', 'warn'], true)) {
            throw ValidationException::withMessages(['stage' => 'There is no hint for a stage that has no problem.']);
        }

        $available = count($diagnosis->hintsFor($labInstance, $result));
        $used = $labInstance->hintsUsed()->firstOrNew(['stage' => $stage], ['level' => 0]);

        if ($used->level < $available) {
            $used->level++;
            $used->save();
            $instances->log($labInstance, 'hint', "Opened hint {$used->level} for {$stage->title()}", $stage);
        }

        return back();
    }
}
