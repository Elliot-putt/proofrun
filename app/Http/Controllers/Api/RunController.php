<?php

namespace App\Http\Controllers\Api;

use App\Actions\Runs\ListRuns;
use App\Actions\Runs\QueueRun;
use App\Data\Runs\RunStatusData;
use App\Enums\RunTrigger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Runs\RunIndexRequest;
use App\Http\Requests\Runs\StoreRunRequest;
use App\Models\Project;
use App\Models\TestRun;
use Illuminate\Http\JsonResponse;

class RunController extends Controller
{
    public function index(RunIndexRequest $request, ListRuns $runs): JsonResponse
    {
        return response()->json($runs->handle($request->user(), $request->filters()));
    }

    public function show(TestRun $run): RunStatusData
    {
        return RunStatusData::fromModel($run);
    }

    public function store(StoreRunRequest $request, Project $project, QueueRun $queue): JsonResponse
    {
        $run = $queue->handle($project, $request->pullRequestNumber(), null, RunTrigger::Manual);

        return response()->json(RunStatusData::fromModel($run), 202);
    }
}
