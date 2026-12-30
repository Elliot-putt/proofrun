<?php

namespace App\Actions\Runs;

use App\Actions\Costs\RecordUsage;
use App\Contracts\Runner;
use App\Enums\RunStatus;
use App\Integrations\Runner\RunnerEndpointResolver;
use App\Jobs\PollTestRun;
use App\Models\TestRun;
use Throwable;

readonly class CollectRunResult
{
    private const GRACE_SECONDS = 300;

    private const TOLERATED_ERRORS = 10;

    public function __construct(
        private RunnerEndpointResolver $endpoints,
        private Runner $runner,
        private PullTranscript $transcript,
        private RecordRunResult $record,
        private FailRun $fail,
        private RecordUsage $usage,
    ) {
    }

    public function handle(TestRun $run, int $errors = 0): void
    {
        if ($run->status !== RunStatus::Running) {
            return;
        }

        $endpoint = $this->endpoints->for($run->project->user);

        if ($endpoint === null) {
            $this->fail->handle($run, 'The runner was removed while the test was running.');

            return;
        }

        $expired = $run->started_at
            ->addSeconds(config('proofrun.runner.timeout_seconds') + self::GRACE_SECONDS)
            ->isPast();

        try {
            $state = $this->runner->status($endpoint, $run->public_id);
        } catch (Throwable $exception) {
            $expired || $errors >= self::TOLERATED_ERRORS
                ? $this->fail->handle($run, "The runner stopped answering: {$exception->getMessage()}")
                : $this->pollAgain($run, $errors + 1);

            return;
        }

        if ($state === null) {
            $this->fail->handle($run, 'The runner lost this run, probably because its container restarted.');

            return;
        }

        rescue(fn () => $this->usage->handle($run->charge, $state->usage));
        $this->transcript->handle($run, $endpoint);

        if (! $state->isRunning()) {
            $this->record->handle($run, $endpoint, $state);

            return;
        }

        if ($expired) {
            $this->fail->handle($run, 'The test ran out of time.', $state->log);
            $this->runner->forget($endpoint, $run->public_id);

            return;
        }

        $run->update(['log' => $state->log]);
        $this->pollAgain($run, 0);
    }

    private function pollAgain(TestRun $run, int $errors): void
    {
        PollTestRun::dispatch($run, $errors)->delay(config('proofrun.runner.poll_seconds'));
    }
}
