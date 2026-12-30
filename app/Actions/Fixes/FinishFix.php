<?php

namespace App\Actions\Fixes;

use App\Actions\Runs\PostFailureToSlack;
use App\Enums\FixStatus;
use App\Models\FixAttempt;

readonly class FinishFix
{
    public function __construct(private PostFailureToSlack $slack)
    {
    }

    public function handle(FixAttempt $attempt, FixStatus $status, ?string $summary = null, ?string $error = null): void
    {
        if ($attempt->refresh()->status->isFinished()) {
            return;
        }

        $attempt->update(array_filter(['status' => $status, 'summary' => $summary, 'error' => $error], fn (mixed $value) => $value !== null));

        $this->slack->handle($attempt->testRun);
    }
}
