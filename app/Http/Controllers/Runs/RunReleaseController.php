<?php

namespace App\Http\Controllers\Runs;

use App\Actions\Runs\ReleaseRun;
use App\Enums\RunTrigger;
use App\Http\Controllers\Controller;
use App\Models\TestRun;
use Illuminate\Http\RedirectResponse;

class RunReleaseController extends Controller
{
    public function store(TestRun $run, ReleaseRun $release): RedirectResponse
    {
        $release->handle($run, RunTrigger::Manual);

        return back();
    }
}
