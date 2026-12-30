<?php

namespace App\Actions\Projects;

use App\Models\Project;
use App\Models\TestRun;
use App\Services\Runs\ScreenshotStore;

readonly class DeleteProject
{
    public function __construct(private ScreenshotStore $screenshots)
    {
    }

    public function handle(Project $project): void
    {
        $project->runs()->select(['id', 'public_id'])->lazyById()
            ->each(fn (TestRun $run) => $this->screenshots->delete($run));

        $project->tokens()->delete();
        $project->delete();
    }
}
