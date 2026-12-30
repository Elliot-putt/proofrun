<?php

namespace App\Actions\Runs;

use App\Contracts\GitHubApi;
use App\Enums\RunStatus;
use App\Enums\RunTrigger;
use App\Exceptions\RunCannotStart;
use App\Jobs\StartTestRun;
use App\Models\Project;
use App\Models\TestRun;
use Illuminate\Support\Str;

readonly class QueueRun
{
    public function __construct(private GitHubApi $github)
    {
    }

    public function handle(Project $project, ?int $pullRequestNumber, ?string $sha, RunTrigger $trigger): TestRun
    {
        if ($pullRequestNumber !== null && ! $this->github->canWrite($project)) {
            throw RunCannotStart::noWriteAccess($project->repository);
        }

        $pullRequest = $pullRequestNumber ? $this->github->pullRequest($project, $pullRequestNumber) : null;

        $run = $project->runs()->create([
            'status' => RunStatus::Queued,
            'trigger' => $trigger,
            'pull_request_number' => $pullRequestNumber,
            'pull_request_title' => filled($pullRequest?->title) ? Str::limit($pullRequest->title, 250, '') : null,
            'commit_sha' => $sha ?? $pullRequest?->mergeCommitSha,
        ]);

        StartTestRun::dispatch($run);

        return $run;
    }
}
