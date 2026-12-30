<?php

namespace App\Actions\Runs;

use App\Enums\RunStatus;
use App\Models\TestRun;
use Illuminate\Support\Str;

readonly class FailRun
{
    /** @param list<array{at: string, type: string, text: string}> $log */
    public function handle(TestRun $run, string $error, array $log = []): void
    {
        $run->refresh();

        if ($run->status->isFinished()) {
            return;
        }

        $run->update([
            'status' => RunStatus::Errored,
            'error' => Str::limit($error, config('proofrun.limits.text.error'), ''),
            'log' => $log ?: $run->log,
            'finished_at' => now(),
        ]);
    }
}
