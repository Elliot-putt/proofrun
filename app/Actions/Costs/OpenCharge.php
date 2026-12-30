<?php

namespace App\Actions\Costs;

use App\Models\AiCharge;
use App\Models\FixAttempt;
use App\Models\Project;
use App\Models\TestRun;

readonly class OpenCharge
{
    public function handle(Project $project, string $model, ?TestRun $run = null, ?FixAttempt $attempt = null): AiCharge
    {
        return AiCharge::create([
            'project_id' => $project->id,
            'test_run_id' => $run?->id,
            'fix_attempt_id' => $attempt?->id,
            'model' => $model,
            'usd_to_gbp' => config('proofrun.costs.usd_to_gbp'),
        ]);
    }
}
