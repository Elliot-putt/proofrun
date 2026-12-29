<?php

namespace App\Services\Testing;

use App\Enums\RunStatus;
use App\Models\TestRun;
use App\Services\GitHub\GitHubClient;
use App\Services\Runner\RunnerClient;
use App\Services\Runner\RunnerEndpoint;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ResultRecorder
{
    private const VERDICTS = ['passed', 'failed', 'skipped', 'could_not_test'];

    public function __construct(private readonly RunnerClient $runner, private readonly GitHubClient $github)
    {
    }

    /** @param array<string, mixed> $state */
    public function finish(TestRun $run, RunnerEndpoint $endpoint, array $state): void
    {
        $verdict = $state['result']['verdict'] ?? null;

        if (($state['status'] ?? null) !== 'finished' || ! in_array($verdict, self::VERDICTS, true)) {
            $this->fail($run, $state['error'] ?? 'The runner ended without a result.', $state['log'] ?? []);
            $this->runner->delete($endpoint, $run->public_id);

            return;
        }

        $run->update([
            'status' => RunStatus::from($verdict),
            'summary' => $state['result']['summary'] ?? '',
            'steps' => $state['result']['steps'] ?? [],
            'log' => $state['log'] ?? [],
            'screenshots' => $this->storeScreenshots($run, $endpoint, $state['screenshots'] ?? []),
            'finished_at' => now(),
        ]);

        $this->runner->delete($endpoint, $run->public_id);
        $this->report($run);
    }

    /** @param list<array<string, mixed>> $log */
    public function fail(TestRun $run, string $error, array $log = []): void
    {
        $run->update([
            'status' => RunStatus::Errored,
            'error' => mb_substr($error, 0, 2000),
            'log' => $log ?: $run->log,
            'finished_at' => now(),
        ]);
    }

    /**
     * @param  list<string>  $names
     * @return list<string>
     */
    private function storeScreenshots(TestRun $run, RunnerEndpoint $endpoint, array $names): array
    {
        $stored = [];

        foreach (array_slice($names, 0, 40) as $name) {
            if (preg_match('/^[A-Za-z0-9._-]+\.png$/', $name) !== 1) {
                continue;
            }

            if ($image = $this->runner->screenshot($endpoint, $run->public_id, $name)) {
                Storage::disk('local')->put("runs/{$run->public_id}/{$name}", $image);
                $stored[] = $name;
            }
        }

        return $stored;
    }

    private function report(TestRun $run): void
    {
        $project = $run->project;

        if ($run->pull_request_number === null) {
            return;
        }

        try {
            $this->github->setResultLabel($project->installation_id, $project->repository, $run->pull_request_number, 'proofrun: '.str_replace('_', ' ', $run->status->value));

            if ($project->comment_on_pull_request && $run->status !== RunStatus::Skipped) {
                $this->github->comment($project->installation_id, $project->repository, $run->pull_request_number, $this->comment($run));
            }
        } catch (Throwable $exception) {
            report($exception);
            $run->update(['error' => 'The result could not be posted to GitHub.']);
        }
    }

    private function comment(TestRun $run): string
    {
        $steps = collect($run->steps)
            ->map(fn (array $step) => '- **'.($step['status'] ?? '?').'** '.($step['title'] ?? '').(($step['status'] ?? '') === 'failed' ? ': '.($step['detail'] ?? '') : ''))
            ->implode("\n");

        $body = "### Proofrun: {$run->status->label()}\n\n{$run->summary}\n\n{$steps}\n\n[Full report and screenshots](".route('runs.show', $run).')';

        return str_replace('@', "@\u{200B}", $body);
    }
}
