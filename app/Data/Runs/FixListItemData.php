<?php

namespace App\Data\Runs;

use App\Data\Costs\CostData;
use App\Enums\FixStatus;
use App\Models\FixAttempt;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class FixListItemData extends Data
{
    public function __construct(
        public string $id,
        public FixStatus $status,
        public string $runId,
        public ?int $pullRequestNumber,
        public ?string $title,
        public string $projectName,
        public ?string $summary,
        public ?string $pullRequestUrl,
        public string $createdAt,
        public ?CostData $cost,
    ) {
    }

    public static function fromModel(FixAttempt $attempt): self
    {
        $run = $attempt->testRun;

        return new self(
            id: $attempt->public_id,
            status: $attempt->status,
            runId: $run->public_id,
            pullRequestNumber: $run->pull_request_number,
            title: $run->pull_request_title,
            projectName: $run->project->name,
            summary: $attempt->error ?? $attempt->summary,
            pullRequestUrl: $attempt->pull_request_url,
            createdAt: $attempt->created_at->toIso8601String(),
            cost: $attempt->charge ? CostData::fromCharge($attempt->charge) : null,
        );
    }
}
