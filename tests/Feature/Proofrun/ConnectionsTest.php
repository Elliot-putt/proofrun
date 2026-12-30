<?php

namespace Tests\Feature\Proofrun;

use App\Enums\CloudAuthType;
use App\Enums\RunnerStatus;
use App\Integrations\Runner\RunnerEndpointResolver;
use App\Jobs\DeployRunner;
use App\Models\CloudConnection;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

class ConnectionsTest extends ProofrunTestCase
{
    public function test_a_cloudflare_token_that_cloudflare_rejects_is_not_saved(): void
    {
        $user = User::factory()->create();
        Http::fake(['api.cloudflare.com/*' => Http::response(['success' => false], 401)]);

        $this->actingAs($user)->from('/connections')
            ->post('/connections/cloudflare', ['api_token' => 'bad', 'account_id' => str_repeat('a', 32)])
            ->assertRedirect('/connections')
            ->assertSessionHas('error');

        $this->assertNull($user->cloudConnection);
    }

    public function test_a_cloudflare_token_connects_the_first_account(): void
    {
        $user = User::factory()->create();
        Http::fake(['api.cloudflare.com/*' => Http::response(['result' => [['id' => str_repeat('b', 32), 'name' => 'Acme']]])]);

        $this->actingAs($user)->post('/connections/cloudflare', ['api_token' => 'good'])->assertSessionHas('status');

        $this->assertSame('Acme', $user->cloudConnection->account_name);
        $this->assertSame(RunnerStatus::NotDeployed, $user->cloudConnection->runner_status);
    }

    public function test_a_stuck_deployment_can_be_started_again(): void
    {
        Queue::fake();
        $user = User::factory()->create();
        $connection = $this->cloudConnection($user, ['runner_status' => RunnerStatus::Deploying]);

        $this->actingAs($user)->post('/connections/cloudflare/deploy')->assertRedirect();
        Queue::assertNothingPushed();

        $this->travel(30)->minutes();
        $this->post('/connections/cloudflare/deploy')->assertRedirect();
        Queue::assertPushed(DeployRunner::class, 1);

        $this->assertSame(RunnerStatus::Deploying, $connection->refresh()->runner_status);
    }

    public function test_a_deployed_runner_is_only_trusted_over_https_on_an_allowed_host(): void
    {
        config(['proofrun.runner.driver' => 'cloudflare']);
        $user = User::factory()->create();
        $connection = $this->cloudConnection($user, ['runner_status' => RunnerStatus::Ready, 'runner_secret' => 's', 'runner_url' => 'https://proofrun-runner.acme.workers.dev']);
        $resolver = app(RunnerEndpointResolver::class);

        $this->assertNotNull($resolver->for($user));

        collect(['http://proofrun-runner.acme.workers.dev', 'https://workers.dev.evil.example', 'https://169.254.169.254'])
            ->each(function (string $url) use ($connection, $user, $resolver) {
                $connection->update(['runner_url' => $url]);

                $this->assertNull($resolver->for($user->refresh()), $url);
            });
    }

    public function test_the_runner_is_never_followed_through_a_redirect(): void
    {
        $run = $this->testRun($this->project());
        Http::fake(['runner.test/*' => Http::response('', 302, ['Location' => 'http://169.254.169.254/latest'])]);

        rescue(fn () => app(\App\Contracts\Runner::class)->status(app(RunnerEndpointResolver::class)->for($run->project->user), $run->public_id), report: false);

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), 'runner.test'));
    }

    public function test_a_user_without_a_password_can_set_one(): void
    {
        $user = User::factory()->create(['password' => null]);

        $this->actingAs($user)->put('/password', ['password' => 'a-new-password', 'password_confirmation' => 'a-new-password'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($user->refresh()->hasPassword());
    }

    /** @param array<string, mixed> $attributes */
    private function cloudConnection(User $user, array $attributes): CloudConnection
    {
        return $user->cloudConnection()->create([
            'auth_type' => CloudAuthType::Token,
            'access_token' => 'token',
            'account_id' => str_repeat('a', 32),
            'account_name' => 'Acme',
            ...$attributes,
        ]);
    }
}
