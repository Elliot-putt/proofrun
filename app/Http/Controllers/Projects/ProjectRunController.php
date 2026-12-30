<?php

namespace App\Http\Controllers\Projects;

use App\Actions\Runs\QueueRun;
use App\Enums\RunTrigger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Runs\StoreRunRequest;
use App\Models\Project;
use Illuminate\Http\RedirectResponse;

class ProjectRunController extends Controller
{
    public function store(StoreRunRequest $request, Project $project, QueueRun $queue): RedirectResponse
    {
        return to_route('runs.show', $queue->handle($project, $request->pullRequestNumber(), null, RunTrigger::Manual));
    }
}
