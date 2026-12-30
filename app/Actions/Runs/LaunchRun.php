<?php

namespace App\Actions\Runs;

use App\Contracts\GitHubApi;
use App\Contracts\Runner;
use App\Data\Integrations\RunnerJobData;
use App\Enums\AiProvider;
use App\Enums\RunStatus;
use App\Exceptions\RunCannotStart;
use App\Integrations\Cloudflare\CloudflareTokens;
use App\Integrations\Runner\RunnerEndpointResolver;
use App\Jobs\PollTestRun;
use App\Models\AiConnection;
use App\Models\Project;
use App\Models\ProjectCredential;
use App\Models\TestRun;
use App\Services\Runs\PromptBuilder;

readonly class LaunchRun
{
    public function __construct(
        private RunnerEndpointResolver $endpoints,
        private Runner $runner,
        private GitHubApi $github,
        private PromptBuilder $prompts,
        private CloudflareTokens $cloudflare,
    ) {
    }

    public function handle(TestRun $run): void
    {
        if ($run->status !== RunStatus::Queued) {
            return;
        }

        $project = $run->project;
        $endpoint = $this->endpoints->for($project->user) ?? throw RunCannotStart::runnerMissing();

        $this->runner->start($endpoint, $run->public_id, $this->job($run, $project));

        $run->update(['status' => RunStatus::Running, 'started_at' => now()]);

        PollTestRun::dispatch($run)->delay(config('proofrun.runner.poll_seconds'));
    }

    private function job(TestRun $run, Project $project): RunnerJobData
    {
        if ($run->pull_request_number && ! $this->github->canWrite($project)) {
            throw RunCannotStart::noWriteAccess($project->repository);
        }

        $pullRequest = $run->pull_request_number ? $this->github->pullRequest($project, $run->pull_request_number) : null;
        $files = $pullRequest ? $this->github->pullRequestFiles($project, $run->pull_request_number) : collect();
        $connection = $project->aiConnection ?? $project->user->aiConnections()->latest('id')->first() ?? throw RunCannotStart::modelMissing();

        return new RunnerJobData(
            model: $connection->modelId(),
            env: $this->environment($connection),
            systemPrompt: $this->prompts->system($project),
            prompt: $this->prompts->build($run, $pullRequest, $files),
            allowedHosts: $project->allowedHostList(),
            secrets: $this->secrets($project),
            startUrl: $project->app_url,
            timeoutSeconds: config('proofrun.runner.timeout_seconds'),
        );
    }

    /** @return array<string, string> */
    private function secrets(Project $project): array
    {
        return $project->credentials
            ->flatMap(fn (ProjectCredential $credential) => [
                "{$credential->secretPrefix()}_USERNAME" => $credential->username,
                "{$credential->secretPrefix()}_PASSWORD" => $credential->password,
            ])
            ->all();
    }

    /** @return array<string, string> */
    private function environment(AiConnection $connection): array
    {
        if ($connection->provider === AiProvider::CloudflareWorkersAi) {
            $cloud = $connection->user->cloudConnection ?? throw RunCannotStart::cloudflareMissing();

            return [
                'CLOUDFLARE_ACCOUNT_ID' => $cloud->account_id,
                'CLOUDFLARE_API_KEY' => $this->cloudflare->freshAccessToken($cloud),
            ];
        }

        return collect([
            $connection->provider->keyVariable() => $connection->api_key,
            'AWS_REGION' => $connection->provider->needsRegion() ? $connection->region : null,
        ])->filter()->all();
    }
}
