<?php

namespace App\Actions\Runs;

use App\Enums\RunStatus;
use App\Enums\RunTrigger;
use App\Jobs\StartTestRun;
use App\Models\TestRun;

readonly class ReleaseRun
{
    public function handle(TestRun $run, RunTrigger $trigger): TestRun
    {
        abort_unless($run->status === RunStatus::AwaitingDeploy, 409);

        $run->update(['status' => RunStatus::Queued, 'trigger' => $trigger]);

        StartTestRun::dispatch($run);

        return $run;
    }
}
