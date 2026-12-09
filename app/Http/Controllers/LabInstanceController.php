<?php

namespace App\Http\Controllers;

use App\Enums\ProgressStatus;
use App\Models\LabInstance;
use App\Services\DiagnosisPresenter;
use App\Services\LabInstanceService;
use App\Services\LabStateRepository;
use App\Simulation\Commands\CommandRegistry;
use App\Simulation\DnsResolver;
use App\Simulation\VirtualClock;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LabInstanceController extends Controller
{
    public function show(Request $request, LabInstance $labInstance, LabStateRepository $states, DiagnosisPresenter $diagnosis): Response
    {
        Gate::authorize('view', $labInstance);

        $lab = $labInstance->lab;
        $state = $states->toArray($labInstance);
        $snapshot = $states->snapshot($labInstance);
        $resolver = new DnsResolver($snapshot, $states->cache($labInstance), $labInstance->virtual_time);

        foreach ($state['domains'] as $i => &$domain) {
            $domain['propagation_remaining'] = $resolver->propagationRemaining($snapshot->domains[$i]);
        }
        unset($domain);

        $progress = $labInstance->labProgressQuery()->first();
        $completed = $progress?->status === ProgressStatus::Completed;

        return Inertia::render('Labs/Show', [
            'lab' => [
                ...$lab->only(['slug', 'title', 'difficulty', 'xp', 'guided', 'story', 'goal', 'required_urls']),
                // The explanation gives the answer away, so it is only sent once earned.
                'explanation' => $completed ? $lab->explanation : null,
            ],
            'instance' => [
                'id' => $labInstance->id,
                'virtual_time' => $labInstance->virtual_time,
                'elapsed' => VirtualClock::duration($labInstance->virtual_time - VirtualClock::START),
            ],
            'state' => $state,
            'report' => $diagnosis->present($labInstance),
            'completed' => $completed,
            'history' => $labInstance->commands()->latest('id')->limit(50)->get()->reverse()->values()
                ->map(fn ($c) => $c->only(['id', 'command', 'output', 'exit_code'])),
            'commands' => array_values(array_map(fn ($c) => $c->usage(), (new CommandRegistry)->all())),
            'readOnly' => $request->user()->cannot('update', $labInstance),
            'owner' => $labInstance->user->only(['id', 'name']),
        ]);
    }

    public function reset(LabInstance $labInstance, LabInstanceService $instances): RedirectResponse
    {
        Gate::authorize('update', $labInstance);
        $instances->reset($labInstance);

        return back()->with('success', 'Lab reset to its starting state.');
    }
}
