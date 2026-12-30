<?php

namespace App\Http\Controllers\Runs;

use App\Data\Runs\RunEventData;
use App\Http\Controllers\Controller;
use App\Models\TestRun;
use Illuminate\Http\JsonResponse;

class RunTranscriptController extends Controller
{
    public function __invoke(TestRun $run): JsonResponse
    {
        return response()
            ->json(RunEventData::collect($run->events))
            ->withHeaders(['Content-Disposition' => "attachment; filename=\"run-{$run->public_id}.json\""]);
    }
}
