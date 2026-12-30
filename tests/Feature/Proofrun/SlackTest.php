<?php

namespace Tests\Feature\Proofrun;

use App\Actions\Runs\PostFailureToSlack;
use App\Enums\RunStatus;
use App\Models\User;
use Illuminate\Support\Facades\Http;

class SlackTest extends ProofrunTestCase
{
    public function test_a_token_is_checked_with_slack_before_it_is_saved(): void
    {
        $user = User::factory()->create();
        Http::fakeSequence('slack.com/*')->push(['ok' => false])->push(['ok' => true, 'team' => 'Acme']);

        $this->actingAs($user)->post('/connections/slack', ['bot_token' => 'xoxb-bad'])->assertSessionHasErrors('bot_token');
        $this->actingAs($user)->post('/connections/slack', ['bot_token' => 'xoxb-good'])->assertSessionHasNoErrors();

        $this->assertSame('Acme', $user->slackConnection()->sole()->workspace);
        $this->assertDatabaseMissing('slack_connections', ['bot_token' => 'xoxb-good']);
    }

    public function test_a_failure_is_posted_once_per_commit_to_the_projects_channel(): void
    {
        $project = $this->project();
        $project->update(['slack_channel' => 'shop-alerts']);
        $project->user->slackConnection()->create(['bot_token' => 'xoxb-good', 'workspace' => 'Acme']);
        Http::fake(['slack.com/*' => Http::response(['ok' => true])]);
        $first = $this->testRun($project, RunStatus::Failed);
        $again = $this->testRun($project, RunStatus::Failed);
        $first->update(['commit_sha' => str_repeat('a', 40)]);
        $again->update(['commit_sha' => str_repeat('a', 40)]);
        $passed = $this->testRun($project);

        app(PostFailureToSlack::class)->handle($first);
        app(PostFailureToSlack::class)->handle($again);
        app(PostFailureToSlack::class)->handle($passed);

        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['channel'] === 'shop-alerts' && str_contains($request['text'], 'failed the post-deploy test'));
        $this->assertNotNull($first->refresh()->slack_posted_at);
    }
}
