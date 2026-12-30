<?php

namespace App\Actions\Fixes;

use App\Contracts\GitHubApi;
use App\Enums\FixStatus;
use App\Enums\RunStatus;
use App\Integrations\Runner\RunnerEndpointResolver;
use App\Jobs\StartFix;
use App\Models\FixAttempt;
use App\Models\TestRun;
use Illuminate\Support\Facades\Cache;

readonly class RequestFix
{
    public function __construct(
        private GitHubApi $github,
        private RunnerEndpointResolver $endpoints,
    ) {
    }

    /** Why this run cannot be fixed automatically, or null when it can. */
    public function refusal(TestRun $run): ?string
    {
        $project = $run->project;

        if ($run->status !== RunStatus::Failed || $run->pull_request_number === null) {
            return 'Only a failed pull request run can be fixed.';
        }

        if ($project->preferredAiConnection() === null || $this->endpoints->for($project->user) === null) {
            return 'A fix needs an AI model and a runner.';
        }

        if ($this->attemptExists($run)) {
            return 'A fix has already been tried for this change.';
        }

        if (FixAttempt::query()->where('pull_request_number', $run->pull_request_number)->whereRelation('testRun', 'project_id', $project->id)->exists()) {
            return 'This change is itself an automatic fix, so it is left for a person.';
        }

        if (! $this->github->canWrite($project) || $this->github->pullRequest($project, $run->pull_request_number)?->fromFork !== false) {
            return 'Changes from forks, or repositories you cannot write to, are not fixed automatically.';
        }

        return null;
    }

    public function handle(TestRun $run): ?FixAttempt
    {
        return Cache::lock("fix:{$run->project_id}:{$run->pull_request_number}", 60)->get(fn () => $this->queue($run)) ?: null;
    }

    private function queue(TestRun $run): ?FixAttempt
    {
        if ($this->refusal($run) !== null) {
            return null;
        }

        $attempt = $run->fix()->create(['status' => FixStatus::Queued]);

        StartFix::dispatch($attempt);

        return $attempt;
    }

    private function attemptExists(TestRun $run): bool
    {
        return FixAttempt::query()
            ->where('status', '!=', FixStatus::Failed)
            ->whereHas('testRun', fn ($runs) => $runs
                ->where('project_id', $run->project_id)
                ->where(fn ($same) => $same->whereKey($run->id)->orWhere('pull_request_number', $run->pull_request_number)->when($run->commit_sha, fn ($query, string $sha) => $query->orWhere('commit_sha', $sha))))
            ->exists();
    }
}
