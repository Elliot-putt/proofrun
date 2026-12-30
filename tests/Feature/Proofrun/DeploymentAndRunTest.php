<?php

namespace Tests\Feature\Proofrun;

use App\Enums\RunStatus;
use App\Jobs\PollTestRun;
use App\Jobs\StartTestRun;
use App\Models\TestRun;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

class DeploymentAndRunTest extends ProofrunTestCase
{
    public function test_deploy_call_needs_a_valid_token(): void
    {
        $this->project();

        $this->postJson('/api/deployments', [])->assertUnauthorized();
        $this->withToken('wrong')->postJson('/api/deployments', [])->assertUnauthorized();
    }

    public function test_deploy_call_starts_the_waiting_run(): void
    {
        Queue::fake();
        $this->githubApp();
        $project = $this->project();
        $run = $project->runs()->create(['status' => RunStatus::AwaitingDeploy, 'trigger' => 'merge', 'pull_request_number' => 7]);

        $this->withToken(self::TOKEN)->postJson('/api/deployments', ['pull_request' => 7])
            ->assertStatus(202)
            ->assertJsonPath('runs.0.id', $run->public_id);

        $this->assertSame(RunStatus::Queued, $run->refresh()->status);
        Queue::assertPushed(StartTestRun::class);
    }

    public function test_deploy_call_works_without_a_webhook(): void
    {
        Queue::fake();
        $this->githubApp();
        $this->project();
        Http::fake($this->githubFakes());

        $this->withToken(self::TOKEN)->postJson('/api/deployments', ['pull_request' => 7])->assertStatus(202);

        $this->assertSame('Show order totals', TestRun::sole()->pull_request_title);
    }

    public function test_one_project_token_cannot_read_another_projects_run(): void
    {
        $this->project();
        $other = $this->project();
        $run = $other->runs()->create(['status' => RunStatus::Passed, 'trigger' => 'manual']);

        $this->withToken(self::TOKEN)->getJson("/api/runs/{$run->public_id}")->assertNotFound();
    }

    public function test_a_run_goes_from_queued_to_reported(): void
    {
        Queue::fake([PollTestRun::class]);
        Storage::fake('local');
        $this->githubApp();
        $project = $this->project();
        $run = $project->runs()->create(['status' => RunStatus::Queued, 'trigger' => 'manual', 'pull_request_number' => 7]);

        Http::fake($this->githubFakes() + [
            "runner.test/runs/{$run->public_id}/screenshots/*" => Http::response('png-bytes'),
            "runner.test/runs/{$run->public_id}/transcript*" => Http::response(['events' => [['seq' => 1, 'at' => now()->toIso8601String(), 'kind' => 'assistant', 'text' => 'Checking totals']]]),
            "runner.test/runs/{$run->public_id}" => Http::sequence()
                ->push(['id' => $run->public_id, 'status' => 'running'], 202)
                ->push([
                    'status' => 'finished',
                    'result' => ['verdict' => 'passed', 'summary' => 'Totals show for @everyone.', 'steps' => [['title' => 'Orders', 'status' => 'passed', 'detail' => 'ok', 'screenshot' => 'orders.png']]],
                    'log' => [],
                    'screenshots' => ['orders.png', '../escape.png'],
                ])
                ->push([], 200),
        ]);

        app()->call([new StartTestRun($run), 'handle']);

        Http::assertSent(function (Request $request) use ($project) {
            if ($request->method() !== 'POST' || ! str_contains($request->url(), 'runner.test')) {
                return false;
            }

            $prompt = $request['prompt'];
            $secret = $project->credentials->first()->secretPrefix().'_PASSWORD';

            return $request['model'] === 'anthropic/claude-test'
                && ((array) $request['env'])['ANTHROPIC_API_KEY'] === 'sk-test'
                && ((array) $request['secrets'])[$secret] === 'hunter2-secret'
                && str_contains($prompt, $secret)
                && ! str_contains($prompt, 'hunter2-secret')
                && str_contains($prompt, 'Sign in as Admin & open <Orders>.')
                && substr_count($prompt, '</pull_request>') === 1;
        });
        Queue::assertPushed(PollTestRun::class);

        app()->call([new PollTestRun($run->refresh()), 'handle']);

        $run->refresh();
        $this->assertSame(RunStatus::Passed, $run->status);
        $this->assertSame(['orders.png'], $run->screenshots);
        $this->assertSame('Checking totals', $run->events()->sole()->payload['text']);
        Storage::disk('local')->assertExists("runs/{$run->public_id}/orders.png");
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/issues/7/comments') && ! str_contains($request['body'], '@everyone'));
        Http::assertSent(fn (Request $request) => str_ends_with($request->url(), '/issues/7/labels') && ($request['labels'] ?? null) === ['proofrun: passed']);
    }

    public function test_a_runner_without_a_verdict_is_an_error(): void
    {
        $project = $this->project();
        $run = $project->runs()->create(['status' => RunStatus::Running, 'trigger' => 'manual', 'started_at' => now()]);
        Http::fake(['runner.test/runs/*/transcript*' => Http::response(['events' => []]), "runner.test/runs/{$run->public_id}" => Http::sequence()->push(['status' => 'errored', 'error' => 'Model key rejected.', 'result' => null])->push([])]);

        app()->call([new PollTestRun($run), 'handle']);

        $this->assertSame(RunStatus::Errored, $run->refresh()->status);
        $this->assertSame('Model key rejected.', $run->error);
    }
}
