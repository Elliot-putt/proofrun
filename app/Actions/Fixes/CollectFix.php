<?php

namespace App\Actions\Fixes;

use App\Actions\Costs\RecordUsage;
use App\Contracts\Runner;
use App\Enums\FixStatus;
use App\Integrations\Runner\RunnerEndpointResolver;
use App\Jobs\PollFix;
use App\Models\FixAttempt;
use Throwable;

readonly class CollectFix
{
    private const GRACE_SECONDS = 300;

    public function __construct(
        private Runner $runner,
        private RunnerEndpointResolver $endpoints,
        private OpenFixPullRequest $open,
        private FinishFix $finish,
        private RecordUsage $usage,
    ) {
    }

    public function handle(FixAttempt $attempt): void
    {
        if ($attempt->status !== FixStatus::Running) {
            return;
        }

        $endpoint = $this->endpoints->for($attempt->testRun->project->user);
        $expired = $attempt->created_at->addSeconds(config('proofrun.runner.timeout_seconds') + self::GRACE_SECONDS)->isPast();

        try {
            $state = $endpoint ? $this->runner->fixStatus($endpoint, $attempt->public_id) : null;
        } catch (Throwable $exception) {
            $expired
                ? $this->finish->handle($attempt, FixStatus::Failed, error: "The runner stopped answering: {$exception->getMessage()}")
                : PollFix::dispatch($attempt)->delay(config('proofrun.runner.poll_seconds'));

            return;
        }

        rescue(fn () => $this->usage->handle($attempt->charge, $state?->usage ?? []));

        if ($state?->isRunning() && ! $expired) {
            PollFix::dispatch($attempt)->delay(config('proofrun.runner.poll_seconds'));

            return;
        }

        if ($state === null || $state->isRunning()) {
            $this->finish->handle($attempt, FixStatus::Failed, error: 'The runner lost this fix or ran out of time.');
        } elseif ($state->error !== null) {
            $this->finish->handle($attempt, FixStatus::Failed, error: $state->error);
        } elseif ($state->changes === []) {
            $this->finish->handle($attempt, FixStatus::NoFix, summary: $state->summary);
        } else {
            $attempt->update(['summary' => $state->summary, 'changes' => $state->changes]);
            $this->open->handle($attempt);
        }

        if ($endpoint) {
            $this->runner->forget($endpoint, $attempt->public_id);
        }
    }
}
