<?php

namespace App\Jobs;

use App\Actions\Runs\FailRun;
use App\Actions\Runs\LaunchRun;
use App\Models\TestRun;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Throwable;

#[Tries(1)]
#[Timeout(180)]
class StartTestRun implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly TestRun $run)
    {
    }

    public function handle(LaunchRun $launch): void
    {
        $launch->handle($this->run);
    }

    public function failed(?Throwable $exception): void
    {
        app(FailRun::class)->handle($this->run, $exception?->getMessage() ?? 'The run could not be started.');
    }
}
