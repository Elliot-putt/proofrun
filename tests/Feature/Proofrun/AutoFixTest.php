<?php

namespace Tests\Feature\Proofrun;

use App\Actions\Fixes\CollectFix;
use App\Actions\Fixes\LaunchFix;
use App\Actions\Runs\PublishRunResult;
use App\Data\Integrations\FixStateData;
use App\Enums\FixStatus;
use App\Enums\RunStatus;
use App\Jobs\PollFix;
use App\Jobs\StartFix;
use App\Models\Project;
use App\Models\TestRun;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

class AutoFixTest extends ProofrunTestCase
{
    public function test_a_failed_run_is_fixed_in_a_draft_pull_request_and_posted_to_slack(): void
    {
        Queue::fake();
        [$project, $run] = $this->failedRun();
        $this->fakeServices([['path' => 'app/Order.php', 'content' => '<?php // fixed']]);

        app(PublishRunResult::class)->handle($run);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'slack.com'));
        Queue::assertPushed(StartFix::class);

        $attempt = $run->fix()->sole();
        app(LaunchFix::class)->handle($attempt);
        Queue::assertPushed(PollFix::class);
        app(CollectFix::class)->handle($attempt->refresh());

        $attempt->refresh();
        $this->assertSame(FixStatus::Opened, $attempt->status);
        $this->assertSame('https://github.com/acme/shop/pull/9', $attempt->pull_request_url);
        Http::assertSent(fn ($request) => str_ends_with($request->url(), '/pulls') && $request['draft'] === true && $request['base'] === 'main');
        Http::assertSent(fn ($request) => str_contains($request->url(), 'slack.com') && str_contains($request['text'], '/pull/9'));
        Http::assertSent(fn ($request) => str_contains($request->url(), 'access_tokens') && $request['permissions'] === ['contents' => 'read']);
    }

    public function test_a_fix_is_opened_and_listed_without_slack_and_only_to_its_owner(): void
    {
        Queue::fake();
        [$project, $run] = $this->failedRun();
        $project->user->slackConnection()->delete();
        $this->fakeServices([['path' => 'app/Order.php', 'content' => 'fixed']]);

        app(PublishRunResult::class)->handle($run->refresh());
        $attempt = $run->fix()->sole();
        app(LaunchFix::class)->handle($attempt);
        app(CollectFix::class)->handle($attempt->refresh());

        $this->assertSame(FixStatus::Opened, $attempt->refresh()->status);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'slack.com'));
        $this->actingAs($project->user)->get('/fixes')->assertOk()->assertInertia(fn ($page) => $page->has('fixes', 1));
        $this->actingAs(User::factory()->create())->get('/fixes')->assertOk()->assertInertia(fn ($page) => $page->has('fixes', 0));
    }

    public function test_changes_to_ci_files_are_never_committed(): void
    {
        Queue::fake();
        [$project, $run] = $this->failedRun();
        $this->fakeServices([['path' => '.github/workflows/ci.yml', 'content' => 'steal']]);
        app(PublishRunResult::class)->handle($run);
        $attempt = $run->fix()->sole();

        app(LaunchFix::class)->handle($attempt);
        app(CollectFix::class)->handle($attempt->refresh());

        $this->assertSame(FixStatus::Failed, $attempt->refresh()->status);
        Http::assertNotSent(fn ($request) => str_contains($request->url(), 'git/trees') && $request->method() === 'POST');
    }

    public function test_files_that_ci_executes_are_refused(): void
    {
        foreach (['package.json', 'deploy.sh', 'Makefile', 'vite.config.ts', 'src/../x.php', '.devcontainer/a.json'] as $path) {
            $this->assertSame([], FixStateData::fromRunner(['changes' => [['path' => $path, 'content' => 'x']]])->changes, $path);
        }

        $this->assertCount(1, FixStateData::fromRunner(['changes' => [['path' => 'app/Order.php', 'content' => 'x']]])->changes);
    }

    public function test_a_failing_fix_is_not_fixed_again(): void
    {
        Queue::fake();
        [$project, $run] = $this->failedRun();
        $this->fakeServices([]);
        $run->fix()->create(['status' => FixStatus::Opened, 'pull_request_number' => 9]);
        $fixOfAFix = TestRun::factory()->for($project)->status(RunStatus::Failed)->forPullRequest(9)->create(['commit_sha' => str_repeat('f', 40)]);

        app(PublishRunResult::class)->handle($fixOfAFix);

        Queue::assertNotPushed(StartFix::class);
    }

    public function test_auto_fix_is_on_by_default_and_can_be_turned_off(): void
    {
        Queue::fake();
        [$project, $run] = $this->failedRun();
        $this->assertTrue($this->project()->fresh()->auto_fix);
        $project->update(['auto_fix' => false]);
        $this->fakeServices([]);

        app(PublishRunResult::class)->handle($run->refresh());

        Queue::assertNotPushed(StartFix::class);
    }

    /** @return array{Project, TestRun} */
    private function failedRun(): array
    {
        $app = $this->githubApp();
        $app->update(['private_key' => $this->privateKey()]);
        $project = $this->project();
        $project->update(['slack_channel' => 'shop-alerts']);
        $project->user->slackConnection()->create(['bot_token' => 'xoxb-good', 'workspace' => 'Acme']);

        return [$project, TestRun::factory()->for($project)->status(RunStatus::Failed)->forPullRequest(7)->create(['commit_sha' => str_repeat('a', 40)])];
    }

    /** @param list<array{path: string, content: string}> $changes */
    private function fakeServices(array $changes): void
    {
        Http::fake([
            'slack.com/*' => Http::response(['ok' => true]),
            'runner.test/*' => Http::sequence()
                ->push(['status' => 'running'], 202)
                ->push(['status' => 'finished', 'result' => ['fixed' => true, 'summary' => 'The total was never updated.'], 'changes' => $changes])
                ->whenEmpty(Http::response([])),
            '*/access_tokens' => Http::response(['token' => 'ghs_read']),
            '*/git/ref/heads/main' => Http::response(['object' => ['sha' => str_repeat('b', 40)]]),
            '*/git/commits/*' => Http::response(['tree' => ['sha' => 'tree1']]),
            '*/git/trees/tree1*' => Http::response(['tree' => []]),
            '*/git/trees' => Http::response(['sha' => 'tree2'], 201),
            '*/git/commits' => Http::response(['sha' => 'commit2'], 201),
            '*/git/refs' => Http::response([], 201),
            '*/pulls' => Http::response(['number' => 9, 'html_url' => 'https://github.com/acme/shop/pull/9'], 201),
            ...$this->githubFakes(),
        ]);
    }

    private function privateKey(): string
    {
        openssl_pkey_export(openssl_pkey_new(['private_key_bits' => 2048]), $key);

        return $key;
    }
}
