<?php

namespace App\Http\Controllers\Api;

use App\Actions\Runs\ReleaseRun;
use App\Data\Runs\RunStatusData;
use App\Enums\RunTrigger;
use App\Http\Controllers\Controller;
use App\Models\TestRun;
use Illuminate\Http\JsonResponse;

class RunReleaseController extends Controller
{
    public function store(TestRun $run, ReleaseRun $release): JsonResponse
    {
        return response()->json(RunStatusData::fromModel($release->handle($run, RunTrigger::Manual)), 202);
    }
}
