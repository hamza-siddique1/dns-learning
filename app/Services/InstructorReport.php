<?php

namespace App\Services;

use App\Enums\ProgressStatus;
use App\Enums\UserRole;
use App\Models\Lab;
use App\Models\LabProgress;
use App\Models\User;

class InstructorReport
{
    public function overview(): array
    {
        $labs = Lab::orderBy('position')->get();

        $students = User::where('role', UserRole::Student)->with('labProgress')->orderBy('name')->get()
            ->map(fn (User $student) => [
                'id' => $student->id,
                'name' => $student->name,
                'email' => $student->email,
                'xp' => $student->labProgress->sum('xp_awarded'),
                'completed' => $student->labProgress->where('status', ProgressStatus::Completed)->count(),
                'labs' => $student->labProgress->mapWithKeys(fn (LabProgress $p) => [$p->lab_id => $this->summary($p)]),
            ]);

        return [
            'labs' => $labs->map->only(['id', 'position', 'title']),
            'students' => $students,
        ];
    }

    public function student(User $student): array
    {
        $progress = $student->labProgress()->with('lab')->get()->sortBy('lab.position')->values();
        $instances = $student->labInstances()->get()->keyBy('lab_id');

        return [
            'student' => $student->only(['id', 'name', 'email']),
            'labs' => $progress->map(function (LabProgress $p) use ($instances) {
                $instance = $instances->get($p->lab_id);
                $failed = collect($instance?->last_report['stages'] ?? [])->firstWhere('status', 'fail');
                $hints = $instance?->hintsUsed()->get() ?? collect();

                return [
                    'title' => $p->lab->title,
                    'position' => $p->lab->position,
                    'instance_id' => $instance?->id,
                    ...$this->summary($p),
                    'last_url' => $instance?->last_report['url'] ?? null,
                    'last_failure' => $failed ? ['title' => $failed['title'], 'explanation' => $failed['explanation']] : null,
                    'hints' => $hints->map(fn ($h) => ['stage' => $h->stage->title(), 'level' => $h->level])->values(),
                    'events' => $instance?->events()->latest('id')->limit(10)->get()
                        ->map(fn ($e) => ['id' => $e->id, 'message' => $e->message, 'at' => gmdate('j M H:i', $e->virtual_time)]) ?? [],
                ];
            }),
        ];
    }

    private function summary(LabProgress $progress): array
    {
        return [
            'status' => $progress->status->value,
            'stuck_stage' => $progress->stuck_stage?->title(),
            'visits' => $progress->visits,
        ];
    }
}
