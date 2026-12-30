<?php

namespace App\Jobs;

use App\Enums\RunStatus;
use App\Models\TestRun;
use App\Services\Runner\RunnerClient;
use App\Services\Runner\RunnerEndpoint;
use App\Services\Testing\ResultRecorder;
use App\Services\Testing\TranscriptRecorder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class PollTestRun implements ShouldQueue
{
    use Queueable;

    private const GRACE_SECONDS = 300;

    public int $tries = 1;

    public int $timeout = 180;

    public function __construct(public readonly TestRun $run, public readonly int $errors = 0)
    {
    }

    public function handle(RunnerClient $runner, ResultRecorder $recorder, TranscriptRecorder $transcript): void
    {
        $run = $this->run;

        if ($run->status !== RunStatus::Running) {
            return;
        }

        $endpoint = RunnerEndpoint::for($run->project->user);

        if ($endpoint === null) {
            $recorder->fail($run, 'The runner was removed while the test was running.');

            return;
        }

        $expired = $run->started_at->addSeconds(config('proofrun.runner.timeout_seconds') + self::GRACE_SECONDS)->isPast();

        try {
            $state = $runner->status($endpoint, $run->public_id);
        } catch (Throwable $exception) {
            if ($expired || $this->errors >= 10) {
                $recorder->fail($run, 'The runner stopped answering: '.$exception->getMessage());
            } else {
                $this->again($this->errors + 1);
            }

            return;
        }

        if ($state === null) {
            $recorder->fail($run, 'The runner lost this run, probably because its container restarted.');

            return;
        }

        $transcript->pull($run, $endpoint);

        if ($state['status'] !== 'running') {
            $recorder->finish($run, $endpoint, $state);

            return;
        }

        if ($expired) {
            $runner->delete($endpoint, $run->public_id);
            $recorder->fail($run, 'The test ran out of time.', $state['log'] ?? []);

            return;
        }

        $run->update(['log' => $state['log'] ?? []]);
        $this->again(0);
    }

    public function failed(?Throwable $exception): void
    {
        app(ResultRecorder::class)->fail($this->run, $exception?->getMessage() ?? 'Collecting the result failed.');
    }

    private function again(int $errors): void
    {
        self::dispatch($this->run, $errors)->delay(config('proofrun.runner.poll_seconds'));
    }
}
