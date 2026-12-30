<?php

namespace App\Data\Dashboard;

use App\Enums\RunStatus;
use App\Models\TestRun;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class LatestRunData extends Data
{
    public function __construct(
        public string $id,
        public RunStatus $status,
        public string $statusLabel,
        public ?int $pullRequestNumber,
        public ?string $title,
    ) {
    }

    public static function fromModel(TestRun $run): self
    {
        return new self($run->public_id, $run->status, $run->status->label(), $run->pull_request_number, $run->pull_request_title);
    }
}
