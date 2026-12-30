<?php

namespace App\Http\Controllers\Api;

use App\Data\Runs\RunStatusData;
use App\Http\Controllers\Controller;
use App\Models\TestRun;

class RunController extends Controller
{
    public function show(TestRun $run): RunStatusData
    {
        return RunStatusData::fromModel($run);
    }
}
