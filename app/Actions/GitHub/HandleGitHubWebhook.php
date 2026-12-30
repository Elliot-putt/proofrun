<?php

namespace App\Actions\GitHub;

use App\Actions\Runs\HoldRunForDeploy;
use App\Actions\Runs\ReleaseDeployedRuns;
use App\Contracts\GitHubApi;
use App\Enums\RunStatus;
use App\Enums\RunTrigger;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;

readonly class HandleGitHubWebhook
{
    public function __construct(
        private HoldRunForDeploy $hold,
        private ReleaseDeployedRuns $release,
        private GitHubApi $github,
    ) {
    }

    /** @param array<string, mixed> $payload */
    public function handle(?string $event, array $payload): void
    {
        match ($event) {
            'pull_request' => $this->pullRequest($payload),
            'deployment_status' => $this->deploymentStatus($payload),
            default => null,
        };
    }

    /** @param array<string, mixed> $payload */
    private function pullRequest(array $payload): void
    {
        if (data_get($payload, 'action') !== 'closed' || data_get($payload, 'pull_request.merged') !== true) {
            return;
        }

        $this->projects($payload)
            ->where('deploy_branch', data_get($payload, 'pull_request.base.ref'))
            ->get()
            ->each(fn (Project $project) => $this->hold->handle(
                $project,
                (int) data_get($payload, 'pull_request.number'),
                (string) data_get($payload, 'pull_request.title'),
                data_get($payload, 'pull_request.merge_commit_sha'),
            ));
    }

    /** @param array<string, mixed> $payload */
    private function deploymentStatus(array $payload): void
    {
        $sha = (string) data_get($payload, 'deployment.sha');

        if (data_get($payload, 'deployment_status.state') !== 'success' || blank($sha)) {
            return;
        }

        $this->projects($payload)
            ->whereHas('runs', fn (Builder $runs) => $runs->where('status', RunStatus::AwaitingDeploy))
            ->get()
            ->filter(fn (Project $project) => $this->github->commitIncludes($project, $project->deploy_branch, $sha))
            ->each(fn (Project $project) => $this->release->releaseContained($project, $sha, RunTrigger::GitHubDeployment));
    }

    /** @param array<string, mixed> $payload */
    private function projects(array $payload): Builder
    {
        return Project::query()
            ->where('enabled', true)
            ->where('repository', (string) data_get($payload, 'repository.full_name'))
            ->where('installation_id', (int) data_get($payload, 'installation.id'));
    }
}
