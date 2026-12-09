<?php

namespace App\Services;

use App\Models\LabInstance;

/** Prepares the stored report for the browser: hints are only sent once revealed. */
class DiagnosisPresenter
{
    /** Lab-specific hints override the engine's generic ones for the stages they cover. */
    public function hintsFor(LabInstance $instance, array $stage): array
    {
        return $instance->lab->hints[$stage['stage']] ?? $stage['hints'];
    }

    public function present(LabInstance $instance): ?array
    {
        $report = $instance->last_report;

        if ($report === null) {
            return null;
        }

        $levels = $instance->hintsUsed()->get()->mapWithKeys(fn ($h) => [$h->stage->value => $h->level]);

        $report['stages'] = array_map(function (array $stage) use ($instance, $levels) {
            $hints = $stage['status'] === 'fail' || $stage['status'] === 'warn' ? $this->hintsFor($instance, $stage) : [];

            return [
                ...$stage,
                'hints' => array_slice($hints, 0, $levels[$stage['stage']] ?? 0),
                'hint_count' => count($hints),
            ];
        }, $report['stages']);

        $report['stale'] = $report['state_version'] !== $instance->state_version;

        return $report;
    }
}
