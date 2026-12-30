<?php

namespace App\Actions\Runs;

use App\Contracts\Runner;
use App\Data\Integrations\RunnerStateData;
use App\Integrations\Runner\RunnerEndpoint;
use App\Models\TestRun;

readonly class RecordRunResult
{
    public function __construct(
        private Runner $runner,
        private StoreScreenshots $screenshots,
        private PublishRunResult $publish,
        private FailRun $fail,
    ) {
    }

    public function handle(TestRun $run, RunnerEndpoint $endpoint, RunnerStateData $state): void
    {
        if ($state->hasVerdict()) {
            $run->update([
                'status' => $state->verdict,
                'summary' => $state->summary,
                'steps' => $state->steps,
                'log' => $state->log,
                'screenshots' => $this->screenshots->handle($run, $endpoint, $state->screenshots),
                'finished_at' => now(),
            ]);

            $this->publish->handle($run);
        } else {
            $this->fail->handle($run, $state->error ?? 'The runner ended without a result.', $state->log);
        }

        $this->runner->forget($endpoint, $run->public_id);
    }
}
