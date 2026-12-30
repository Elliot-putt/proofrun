<?php

namespace App\Http\Controllers\Runs;

use App\Actions\Runs\ListRuns;
use App\Data\Runs\ProjectReferenceData;
use App\Data\Runs\RunDetailData;
use App\Data\Runs\RunEventData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Runs\RunIndexRequest;
use App\Models\TestRun;
use Inertia\Inertia;
use Inertia\Response;

class RunController extends Controller
{
    public function index(RunIndexRequest $request, ListRuns $runs): Response
    {
        return Inertia::render('Runs/Index', [
            'runs' => $runs->handle($request->user(), $request->filters()),
            'filters' => $request->filters(),
            'projects' => ProjectReferenceData::collect($request->user()->projects()->orderBy('name')->get()),
        ]);
    }

    public function show(TestRun $run): Response
    {
        return Inertia::render('Runs/Show', [
            'run' => RunDetailData::fromModel($run),
            'transcript' => RunEventData::collect($run->events),
        ]);
    }
}
