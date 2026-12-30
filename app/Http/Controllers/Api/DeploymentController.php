<?php

namespace App\Http\Controllers\Api;

use App\Actions\Runs\ReleaseDeployedRuns;
use App\Data\Runs\RunStatusData;
use App\Enums\RunTrigger;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\StoreDeploymentRequest;
use Illuminate\Http\JsonResponse;

class DeploymentController extends Controller
{
    public function store(StoreDeploymentRequest $request, ReleaseDeployedRuns $release): JsonResponse
    {
        $runs = $release->handle($request->project(), $request->pullRequestNumber(), $request->commit(), RunTrigger::DeployHook);

        return response()->json(['runs' => RunStatusData::collect($runs->values())], 202);
    }
}
