<?php

namespace App\Jobs;

use App\Actions\Projects\DraftInstructions;
use App\Enums\DraftStatus;
use App\Models\Project;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Support\Str;
use Throwable;

#[Tries(1)]
#[Timeout(180)]
class WriteInstructions implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly Project $project)
    {
    }

    public function handle(DraftInstructions $draft): void
    {
        $draft->handle($this->project);
    }

    public function failed(?Throwable $exception): void
    {
        $this->project->update([
            'instructions_status' => DraftStatus::Failed,
            'instructions_error' => Str::limit($exception?->getMessage() ?? 'The model did not answer.', 500),
        ]);
    }
}
