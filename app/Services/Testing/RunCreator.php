<?php

namespace App\Services\Testing;

use App\Enums\RunStatus;
use App\Jobs\StartTestRun;
use App\Models\Project;
use App\Models\TestRun;
use App\Services\GitHub\GitHubClient;
use Illuminate\Support\Collection;

class RunCreator
{
    public function __construct(private readonly GitHubClient $github)
    {
    }

    public function awaitDeploy(Project $project, int $number, string $title, ?string $sha): ?TestRun
    {
        if (! $this->github->canWrite($project)) {
            return null;
        }

        return $project->runs()->firstOrCreate(
            ['pull_request_number' => $number, 'status' => RunStatus::AwaitingDeploy],
            ['pull_request_title' => mb_substr($title, 0, 250), 'commit_sha' => $sha, 'trigger' => 'merge'],
        );
    }

    /** @return Collection<int, TestRun> */
    public function deployed(Project $project, ?int $number, ?string $sha, string $trigger = 'deploy_hook'): Collection
    {
        if ($number === null && $sha !== null) {
            $number = $project->runs()->where('commit_sha', $sha)->value('pull_request_number')
                ?? $this->github->pullRequestNumberForCommit($project->installation_id, $project->repository, $sha);
        }

        $waiting = $project->runs()
            ->where('status', RunStatus::AwaitingDeploy)
            ->when($number, fn ($query) => $query->where('pull_request_number', $number))
            ->get();

        if ($waiting->isEmpty()) {
            return collect([$this->start($project, $number, $sha, $trigger)]);
        }

        return $waiting->each(function (TestRun $run) use ($trigger) {
            $run->update(['status' => RunStatus::Queued, 'trigger' => $trigger]);
            StartTestRun::dispatch($run);
        });
    }

    public function start(Project $project, ?int $number, ?string $sha, string $trigger): TestRun
    {
        if ($number !== null) {
            $this->github->ensureCanWrite($project);
        }

        $pullRequest = $number
            ? $this->github->pullRequest($project->installation_id, $project->repository, $number)
            : null;

        $run = $project->runs()->create([
            'status' => RunStatus::Queued,
            'trigger' => $trigger,
            'pull_request_number' => $number,
            'pull_request_title' => isset($pullRequest['title']) ? mb_substr($pullRequest['title'], 0, 250) : null,
            'commit_sha' => $sha ?? ($pullRequest['merge_commit_sha'] ?? null),
        ]);

        StartTestRun::dispatch($run);

        return $run;
    }
}
