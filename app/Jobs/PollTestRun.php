<?php

namespace App\Jobs;

use App\Actions\Runs\CollectRunResult;
use App\Actions\Runs\FailRun;
use App\Models\TestRun;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Throwable;

#[Tries(1)]
#[Timeout(180)]
class PollTestRun implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public readonly TestRun $run,
        public readonly int $errors = 0,
    ) {
    }

    public function handle(CollectRunResult $collect): void
    {
        $collect->handle($this->run, $this->errors);
    }

    public function failed(?Throwable $exception): void
    {
        app(FailRun::class)->handle($this->run, $exception?->getMessage() ?? 'Collecting the result failed.');
    }
}
