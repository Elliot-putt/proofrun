<?php

namespace App\Http\Controllers;

use App\Enums\RunStatus;
use App\Jobs\StartTestRun;
use App\Models\Project;
use App\Models\TestRun;
use App\Services\Testing\RunCreator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class RunController extends Controller
{
    public function store(Request $request, Project $project, RunCreator $creator): RedirectResponse
    {
        Gate::authorize('manage', $project);

        $data = $request->validate(['pull_request_number' => ['nullable', 'integer', 'min:1']]);
        $number = isset($data['pull_request_number']) ? (int) $data['pull_request_number'] : null;

        return redirect()->route('runs.show', $creator->start($project, $number, null, 'manual'));
    }

    public function show(TestRun $run): Response
    {
        Gate::authorize('manage', $run->project);

        return Inertia::render('Runs/Show', [
            'run' => [
                ...RunPresenter::summary($run),
                'finished' => $run->status->isFinished(),
                'trigger' => $run->trigger,
                'summary' => $run->summary,
                'error' => $run->error,
                'steps' => $run->steps ?? [],
                'log' => $run->log ?? [],
                'screenshots' => collect($run->screenshots ?? [])->map(fn (string $name) => [
                    'name' => $name,
                    'url' => route('runs.screenshot', [$run, $name]),
                ]),
                'repository' => $run->project->repository,
            ],
        ]);
    }

    public function deploy(TestRun $run): RedirectResponse
    {
        Gate::authorize('manage', $run->project);
        abort_unless($run->status === RunStatus::AwaitingDeploy, 409);

        $run->update(['status' => RunStatus::Queued, 'trigger' => 'manual']);
        StartTestRun::dispatch($run);

        return back();
    }

    public function screenshot(TestRun $run, string $name): StreamedResponse
    {
        Gate::authorize('manage', $run->project);
        abort_unless(in_array($name, $run->screenshots ?? [], true), 404);

        return Storage::disk('local')->response("runs/{$run->public_id}/{$name}");
    }
}
