<?php

namespace App\Actions\Runs;

use App\Contracts\GitHubApi;
use App\Enums\RunStatus;
use App\Enums\RunTrigger;
use App\Models\Project;
use App\Models\TestRun;
use Illuminate\Support\Str;

readonly class HoldRunForDeploy
{
    public function __construct(private GitHubApi $github)
    {
    }

    public function handle(Project $project, int $pullRequestNumber, string $title, ?string $sha): ?TestRun
    {
        if (! $this->github->canWrite($project)) {
            return null;
        }

        return $project->runs()->firstOrCreate(
            ['pull_request_number' => $pullRequestNumber, 'status' => RunStatus::AwaitingDeploy],
            ['pull_request_title' => Str::limit($title, 250, ''), 'commit_sha' => $sha, 'trigger' => RunTrigger::Merge],
        );
    }
}
