<?php

namespace App\Actions\Fixes;

use App\Actions\Costs\OpenCharge;
use App\Contracts\GitHubApi;
use App\Contracts\Runner;
use App\Data\Integrations\FixJobData;
use App\Data\Integrations\PullRequestFileData;
use App\Enums\FixStatus;
use App\Exceptions\RunCannotStart;
use App\Integrations\Runner\RunnerEndpointResolver;
use App\Jobs\PollFix;
use App\Models\FixAttempt;
use App\Services\Ai\ModelEnvironment;
use App\Services\Runs\FixPromptBuilder;

readonly class LaunchFix
{
    public function __construct(
        private GitHubApi $github,
        private Runner $runner,
        private RunnerEndpointResolver $endpoints,
        private ModelEnvironment $environment,
        private FixPromptBuilder $prompts,
        private OpenCharge $charge,
    ) {
    }

    public function handle(FixAttempt $attempt): void
    {
        if ($attempt->status !== FixStatus::Queued) {
            return;
        }

        $run = $attempt->testRun;
        $project = $run->project;
        $endpoint = $this->endpoints->for($project->user) ?? throw RunCannotStart::runnerMissing();
        $connection = $project->preferredAiConnection() ?? throw RunCannotStart::modelMissing();
        $base = $this->github->branchHead($project, $project->deploy_branch);
        $files = $this->github->pullRequestFiles($project, $run->pull_request_number)->map(fn (PullRequestFileData $file) => $file->filename)->all();

        $this->runner->startFix($endpoint, $attempt->public_id, new FixJobData(
            model: $connection->modelId(),
            env: $this->environment->for($connection),
            systemPrompt: $this->prompts->system(),
            prompt: $this->prompts->build($run, $files),
            archiveUrl: $this->github->archiveUrl($project, $base),
            archiveToken: $this->github->readToken($project),
            timeoutSeconds: config('proofrun.runner.timeout_seconds'),
        ));

        rescue(fn () => $this->charge->handle($project, $connection->modelId(), $run, $attempt));
        $attempt->update(['status' => FixStatus::Running, 'base_sha' => $base]);

        PollFix::dispatch($attempt)->delay(config('proofrun.runner.poll_seconds'));
    }
}
