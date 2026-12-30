<?php

namespace App\Actions\Runs;

use App\Contracts\GitHubApi;
use App\Enums\RunStatus;
use App\Enums\RunTrigger;
use App\Models\Project;
use App\Models\TestRun;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

readonly class ReleaseDeployedRuns
{
    public function __construct(
        private GitHubApi $github,
        private ReleaseRun $release,
        private QueueRun $queue,
    ) {
    }

    /** @return Collection<int, TestRun> */
    public function handle(Project $project, ?int $pullRequestNumber, ?string $sha, RunTrigger $trigger): Collection
    {
        $pullRequestNumber ??= $sha ? $this->pullRequestNumberFor($project, $sha) : null;

        $waiting = $project->runs()
            ->where('status', RunStatus::AwaitingDeploy)
            ->when($pullRequestNumber, fn (Builder $query) => $query->where('pull_request_number', $pullRequestNumber))
            ->get();

        if ($waiting->isEmpty()) {
            return collect([$this->queue->handle($project, $pullRequestNumber, $sha, $trigger)]);
        }

        return $waiting->each(fn (TestRun $run) => $this->release->handle($run, $trigger));
    }

    private function pullRequestNumberFor(Project $project, string $sha): ?int
    {
        return $project->runs()->where('commit_sha', $sha)->value('pull_request_number')
            ?? $this->github->pullRequestNumberForCommit($project, $sha);
    }
}
