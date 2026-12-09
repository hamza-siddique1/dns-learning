<?php

namespace App\Services;

use App\Enums\ProgressStatus;
use App\Enums\StageKey;
use App\Enums\StageStatus;
use App\Models\LabInstance;
use App\Models\LabProgress;
use App\Simulation\CompletionEvaluator;
use App\Simulation\PipelineReport;
use App\Simulation\PipelineRunner;
use App\Simulation\SimulatedRequest;
use Illuminate\Support\Facades\DB;

class VisitService
{
    public function __construct(
        private readonly LabStateRepository $states,
        private readonly LabInstanceService $instances,
        private readonly PipelineRunner $runner = new PipelineRunner,
    ) {}

    /** Run the request through the pipeline, remember the result and check completion. */
    public function visit(LabInstance $instance, SimulatedRequest $request): PipelineReport
    {
        return DB::transaction(function () use ($instance, $request) {
            $lab = $instance->lab;
            $snapshot = $this->states->snapshot($instance);
            $cache = $this->states->cache($instance);
            $report = $this->runner->run($snapshot, $request, $instance->virtual_time, $cache);
            $this->states->saveCache($instance, $cache);

            $completion = (new CompletionEvaluator($this->runner))->evaluate(
                $snapshot, $lab->required_urls, $lab->expected_state, $instance->virtual_time, $cache,
            );

            $failure = $report->firstFailure();
            $this->instances->log(
                $instance,
                'visit',
                'Visited '.$request->url().': '.($failure ? 'failed at '.$failure->stage->title() : 'loaded'),
                $failure?->stage,
                $failure ? StageStatus::Fail : StageStatus::Pass,
            );

            $instance->update(['last_report' => [
                ...$report->toArray(),
                'completion' => $completion,
                'state_version' => $instance->state_version,
                'virtual_time' => $instance->virtual_time,
            ]]);

            $this->recordProgress($instance, $completion);

            return $report;
        });
    }

    private function recordProgress(LabInstance $instance, array $completion): void
    {
        $progress = LabProgress::firstOrCreate(['user_id' => $instance->user_id, 'lab_id' => $instance->lab_id]);
        $progress->visits++;

        $stuck = collect($completion['checks'])->whereNotNull('stage')->where('passed', false)->pluck('stage')
            ->map(StageKey::from(...))
            ->sortBy(fn (StageKey $s) => array_search($s, StageKey::cases(), true))
            ->first();

        $progress->stuck_stage = $completion['complete'] ? null : $stuck;

        if ($completion['complete'] && $progress->status !== ProgressStatus::Completed) {
            $progress->status = ProgressStatus::Completed;
            $progress->xp_awarded = $instance->lab->xp;
            $progress->completed_at = now();
            $this->instances->log($instance, 'completed', "Completed the lab (+{$instance->lab->xp} XP)");
        }

        $progress->save();
    }
}
