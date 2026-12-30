<?php

namespace App\Actions\Runs;

use App\Models\TestRun;
use App\Services\Runs\ScreenshotStore;

readonly class PruneScreenshots
{
    public function __construct(private ScreenshotStore $screenshots)
    {
    }

    public function handle(): void
    {
        TestRun::query()
            ->where('finished_at', '<', now()->subDays(config('proofrun.transcript_days')))
            ->whereNotNull('screenshots')
            ->lazyById()
            ->each(function (TestRun $run) {
                $this->screenshots->delete($run);
                $run->update(['screenshots' => null]);
            });
    }
}
