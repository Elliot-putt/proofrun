<?php

namespace App\Jobs;

use App\Enums\RunStatus;
use App\Models\TestRun;
use App\Services\GitHub\GitHubClient;
use App\Services\Runner\RunnerClient;
use App\Services\Runner\RunnerEndpoint;
use App\Services\Testing\PromptBuilder;
use App\Services\Testing\ResultRecorder;
use App\Services\Testing\RunLauncher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class StartTestRun implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 180;

    public function __construct(public readonly TestRun $run)
    {
    }

    public function handle(PromptBuilder $prompts, RunLauncher $launcher, RunnerClient $runner, GitHubClient $github): void
    {
        $run = $this->run;

        if ($run->status !== RunStatus::Queued) {
            return;
        }

        $project = $run->project;
        $endpoint = RunnerEndpoint::for($project->user) ?? throw new \RuntimeException('Your runner is not set up. Deploy it under Connections.');
        if ($run->pull_request_number) {
            $github->ensureCanWrite($project);
        }

        $pullRequest = $run->pull_request_number
            ? $github->pullRequest($project->installation_id, $project->repository, $run->pull_request_number)
            : null;
        $files = $pullRequest ? $github->pullRequestFiles($project->installation_id, $project->repository, $run->pull_request_number) : [];

        $settings = $launcher->modelSettings($project);

        $runner->start($endpoint, $run->public_id, [
            'model' => $settings['model'],
            'env' => (object) $settings['env'],
            'systemPrompt' => $prompts->system($project),
            'prompt' => $prompts->build($run, $pullRequest, $files),
            'allowedHosts' => $project->allowedHostList(),
            'secrets' => (object) $launcher->secrets($project),
            'startUrl' => $project->app_url,
            'timeoutSeconds' => config('proofrun.runner.timeout_seconds'),
        ]);

        $run->update(['status' => RunStatus::Running, 'started_at' => now()]);

        PollTestRun::dispatch($run)->delay(config('proofrun.runner.poll_seconds'));
    }

    public function failed(?Throwable $exception): void
    {
        app(ResultRecorder::class)->fail($this->run, $exception?->getMessage() ?? 'The run could not be started.');
    }
}
