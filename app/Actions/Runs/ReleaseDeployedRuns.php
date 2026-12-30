<?php

namespace App\Actions\Runs;

use App\Contracts\GitHubApi;
use App\Enums\RunStatus;
use App\Enums\RunTrigger;
use App\Models\Project;
use App\Models\TestRun;
use Illuminate\Support\Collection;

readonly class ReleaseDeployedRuns
{
    public function __construct(
        private GitHubApi $github,
        private ReleaseRun $release,
        private QueueRun $queue,
    ) {
    }

    /**
     * Releases every waiting run the deployed commit contains. When there is none, tests the commit's
     * own pull request, or runs a smoke test if nothing at all is waiting.
     *
     * @return Collection<int, TestRun>
     */
    public function handle(Project $project, string $commit, RunTrigger $trigger): Collection
    {
        $released = $this->releaseContained($project, $commit, $trigger);

        if ($released->isNotEmpty()) {
            return $released;
        }

        $pullRequestNumber = $this->github->pullRequestNumberForCommit($project, $commit);

        if ($pullRequestNumber === null && $this->waiting($project)->isNotEmpty()) {
            return collect();
        }

        return collect([$this->queue->handle($project, $pullRequestNumber, $commit, $trigger)]);
    }

    /** @return Collection<int, TestRun> */
    public function releaseContained(Project $project, string $commit, RunTrigger $trigger): Collection
    {
        return $this->waiting($project)
            ->filter(fn (TestRun $run) => $run->commit_sha !== null && $this->github->commitIncludes($project, $commit, $run->commit_sha))
            ->map(fn (TestRun $run) => $this->release->handle($run, $trigger))
            ->values();
    }

    /** @return Collection<int, TestRun> */
    private function waiting(Project $project): Collection
    {
        return $project->runs()->where('status', RunStatus::AwaitingDeploy)->oldest('id')->get();
    }
}
