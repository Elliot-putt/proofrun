<?php

namespace App\Data\Runs;

use App\Data\Costs\CostData;
use App\Enums\RunStatus;
use App\Enums\RunTrigger;
use App\Models\TestRun;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class RunSummaryData extends Data
{
    public function __construct(
        public string $id,
        public RunStatus $status,
        public string $statusLabel,
        public RunTrigger $trigger,
        public ?int $pullRequestNumber,
        public ?string $title,
        public ?string $commit,
        public ProjectReferenceData $project,
        public ?string $reason,
        public ?int $seconds,
        public string $createdAt,
        public ?string $finishedAt,
        public ?CostData $cost,
    ) {
    }

    public static function fromModel(TestRun $run): self
    {
        return new self(
            id: $run->public_id,
            status: $run->status,
            statusLabel: $run->status->label(),
            trigger: $run->trigger,
            pullRequestNumber: $run->pull_request_number,
            title: $run->pull_request_title,
            commit: $run->shortCommit(),
            project: ProjectReferenceData::fromModel($run->project),
            reason: $run->reason(),
            seconds: $run->durationInSeconds(),
            createdAt: $run->created_at->toIso8601String(),
            finishedAt: $run->finished_at?->toIso8601String(),
            cost: $run->charge ? CostData::fromCharge($run->charge) : null,
        );
    }
}
