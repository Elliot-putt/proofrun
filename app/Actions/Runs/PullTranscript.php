<?php

namespace App\Actions\Runs;

use App\Contracts\Runner;
use App\Data\Integrations\TranscriptEventData;
use App\Integrations\Runner\RunnerEndpoint;
use App\Models\TestRun;

readonly class PullTranscript
{
    public function __construct(private Runner $runner)
    {
    }

    public function handle(TestRun $run, RunnerEndpoint $endpoint): void
    {
        rescue(function () use ($run, $endpoint) {
            $room = config('proofrun.limits.transcript_events') - $run->events()->count();

            if ($room <= 0) {
                return;
            }

            $this->runner
                ->transcript($endpoint, $run->public_id, (int) $run->events()->max('seq'))
                ->take($room)
                ->each(fn (TranscriptEventData $event) => $run->events()->firstOrCreate(['seq' => $event->seq], [
                    'kind' => $event->kind,
                    'payload' => $event->payload,
                    'created_at' => $event->at,
                ]));
        });
    }
}
