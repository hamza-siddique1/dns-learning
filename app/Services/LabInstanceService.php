<?php

namespace App\Services;

use App\Enums\StageKey;
use App\Enums\StageStatus;
use App\Models\Lab;
use App\Models\LabInstance;
use App\Models\LabProgress;
use App\Models\User;
use App\Simulation\VirtualClock;
use Illuminate\Support\Facades\DB;

class LabInstanceService
{
    public function __construct(private readonly LabStateRepository $states) {}

    /** The student's own copy of a lab, created on first use. */
    public function start(User $user, Lab $lab): LabInstance
    {
        return DB::transaction(function () use ($user, $lab) {
            $instance = LabInstance::firstOrCreate(
                ['user_id' => $user->id, 'lab_id' => $lab->id],
                ['virtual_time' => VirtualClock::START],
            );

            if ($instance->wasRecentlyCreated) {
                $instance->setRelation('lab', $lab);
                $this->states->provision($instance);
                LabProgress::firstOrCreate(['user_id' => $user->id, 'lab_id' => $lab->id]);
                $this->log($instance, 'started', "Started \"{$lab->title}\"");
            }

            return $instance;
        });
    }

    /** Back to the starting snapshot. Progress, XP and used hints are kept. */
    public function reset(LabInstance $instance): void
    {
        $this->states->provision($instance);
        $instance->commands()->delete();
        $instance->labProgressQuery()->update(['stuck_stage' => null]);
        $this->log($instance, 'reset', 'Reset the lab to its starting state');
    }

    public function advanceClock(LabInstance $instance, int $seconds): void
    {
        $clock = (new VirtualClock($instance->virtual_time))->advance($seconds);

        $instance->update(['virtual_time' => $clock->now]);
        $this->states->saveCache($instance, $this->states->cache($instance));
        $this->changed($instance, 'Advanced the clock by '.VirtualClock::duration($seconds), 'clock');
    }

    /** Record a change to the infrastructure; the last diagnosis is now out of date. */
    public function changed(LabInstance $instance, string $message, string $type = 'change'): void
    {
        $instance->increment('state_version');
        $this->log($instance, $type, $message);
    }

    public function log(LabInstance $instance, string $type, string $message, ?StageKey $stage = null, ?StageStatus $status = null): void
    {
        $instance->events()->create([
            'type' => $type,
            'message' => mb_substr($message, 0, 500),
            'stage' => $stage,
            'status' => $status,
            'virtual_time' => $instance->virtual_time,
        ]);
    }
}
