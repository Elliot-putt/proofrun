<?php

namespace App\Data\Runs;

use App\Actions\Costs\SummariseSpend;
use App\Data\Costs\CostData;
use App\Enums\FixStatus;
use App\Enums\RunStatus;
use App\Enums\RunTrigger;
use App\Models\TestRun;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class RunDetailData extends Data
{
    /**
     * @param  RunStepData[]  $steps
     * @param  RunLogEntryData[]  $log
     * @param  ScreenshotData[]  $screenshots
     */
    public function __construct(
        public string $id,
        public RunStatus $status,
        public string $statusLabel,
        public RunTrigger $trigger,
        public string $triggerLabel,
        public ?int $pullRequestNumber,
        public ?string $title,
        public ?string $commit,
        public ProjectReferenceData $project,
        public ?string $reason,
        public ?int $seconds,
        public string $createdAt,
        public ?string $startedAt,
        public ?string $finishedAt,
        public bool $finished,
        public ?string $summary,
        public ?string $error,
        public string $repository,
        public array $steps,
        public array $log,
        public array $screenshots,
        public ?CostData $cost,
        public ?FixData $fix,
        public CostData $fixCost,
        public bool $fixable,
    ) {
    }

    public static function fromModel(TestRun $run): self
    {
        return new self(
            ...RunSummaryData::fromModel($run)->all(),
            triggerLabel: $run->trigger->label(),
            startedAt: $run->started_at?->toIso8601String(),
            finished: $run->status->isFinished(),
            summary: $run->summary,
            error: $run->error,
            repository: $run->project->repository,
            steps: collect($run->steps)->map(fn (array $step) => RunStepData::fromSnapshot($step))->all(),
            log: collect($run->log)->map(fn (array $entry) => RunLogEntryData::fromSnapshot($entry))->all(),
            screenshots: collect($run->screenshots)
                ->map(fn (string $name) => new ScreenshotData($name, route('runs.screenshots.show', [$run, $name])))
                ->all(),
            fix: $run->fix ? FixData::fromModel($run->fix) : null,
            fixCost: app(SummariseSpend::class)->fixesFor($run),
            fixable: $run->status === RunStatus::Failed && $run->pull_request_number !== null && in_array($run->fix?->status, [null, FixStatus::Failed], true),
        );
    }
}
