<?php

namespace App\Actions\Runs;

use App\Contracts\Runner;
use App\Integrations\Runner\RunnerEndpoint;
use App\Models\TestRun;
use App\Services\Runs\ScreenshotStore;

readonly class StoreScreenshots
{
    public function __construct(
        private Runner $runner,
        private ScreenshotStore $screenshots,
    ) {
    }

    /**
     * @param  list<string>  $names
     * @return list<string>
     */
    public function handle(TestRun $run, RunnerEndpoint $endpoint, array $names): array
    {
        return collect($names)
            ->filter(fn (string $name) => $this->screenshots->accepts($name))
            ->filter(fn (string $name) => $this->screenshots->store(
                $run,
                $name,
                (string) $this->runner->screenshot($endpoint, $run->public_id, $name),
            ))
            ->values()
            ->all();
    }
}
