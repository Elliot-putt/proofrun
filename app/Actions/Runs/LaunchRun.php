<?php

namespace App\Actions\Runs;

use App\Actions\Costs\OpenCharge;
use App\Contracts\GitHubApi;
use App\Contracts\Runner;
use App\Data\Integrations\RunnerJobData;
use App\Enums\RunStatus;
use App\Exceptions\RunCannotStart;
use App\Integrations\Runner\RunnerEndpointResolver;
use App\Jobs\PollTestRun;
use App\Models\Project;
use App\Models\ProjectCredential;
use App\Models\TestRun;
use App\Services\Ai\ModelEnvironment;
use App\Services\Runs\PromptBuilder;

readonly class LaunchRun
{
    public function __construct(
        private RunnerEndpointResolver $endpoints,
        private Runner $runner,
        private GitHubApi $github,
        private PromptBuilder $prompts,
        private ModelEnvironment $environment,
        private OpenCharge $charge,
    ) {
    }

    public function handle(TestRun $run): void
    {
        if ($run->status !== RunStatus::Queued) {
            return;
        }

        $project = $run->project;
        $endpoint = $this->endpoints->for($project->user) ?? throw RunCannotStart::runnerMissing();

        $job = $this->job($run, $project);

        $this->runner->start($endpoint, $run->public_id, $job);
        rescue(fn () => $this->charge->handle($project, $job->model, $run));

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
        $connection = $project->preferredAiConnection() ?? throw RunCannotStart::modelMissing();

        return new RunnerJobData(
            model: $connection->modelId(),
            env: $this->environment->for($connection),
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
}
