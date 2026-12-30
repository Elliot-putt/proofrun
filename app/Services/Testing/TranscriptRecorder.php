<?php

namespace App\Services\Testing;

use App\Models\TestRun;
use App\Services\Runner\RunnerClient;
use App\Services\Runner\RunnerEndpoint;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Throwable;

class TranscriptRecorder
{
    public function __construct(private readonly RunnerClient $runner)
    {
    }

    public function pull(TestRun $run, RunnerEndpoint $endpoint): void
    {
        try {
            $events = $this->runner->transcript($endpoint, $run->public_id, (int) $run->events()->max('seq'));

            foreach ($events as $event) {
                $run->events()->firstOrCreate(['seq' => (int) $event['seq']], [
                    'kind' => mb_substr((string) $event['kind'], 0, 20),
                    'payload' => Arr::except($event, ['seq', 'at', 'kind']),
                    'created_at' => Carbon::parse($event['at']),
                ]);
            }
        } catch (Throwable $exception) {
            report($exception);
        }
    }
}
