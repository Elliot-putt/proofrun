<?php

namespace App\Data\Runs;

use App\Enums\RunStatus;
use App\Models\TestRun;
use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapOutputName(SnakeCaseMapper::class)]
class RunStatusData extends Data
{
    public function __construct(
        public string $id,
        public RunStatus $status,
        public bool $finished,
        public ?string $summary,
        public ?int $pullRequest,
        public string $url,
        public string $statusUrl,
    ) {
    }

    public static function fromModel(TestRun $run): self
    {
        return new self(
            id: $run->public_id,
            status: $run->status,
            finished: $run->status->isFinished(),
            summary: $run->summary,
            pullRequest: $run->pull_request_number,
            url: route('runs.show', $run),
            statusUrl: route('api.runs.show', $run),
        );
    }
}
