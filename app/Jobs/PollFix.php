<?php

namespace App\Jobs;

use App\Actions\Fixes\CollectFix;
use App\Actions\Fixes\FinishFix;
use App\Enums\FixStatus;
use App\Models\FixAttempt;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Str;
use Throwable;

#[Tries(1)]
#[Timeout(180)]
class PollFix implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly FixAttempt $attempt)
    {
    }

    public function handle(CollectFix $action): void
    {
        $action->handle($this->attempt);
    }

    public function failed(?Throwable $exception): void
    {
        app(FinishFix::class)->handle($this->attempt, FixStatus::Failed, error: Str::limit($exception?->getMessage() ?? 'The fix could not be run.', 500));
    }
}
