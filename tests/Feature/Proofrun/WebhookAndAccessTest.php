<?php

namespace Tests\Feature\Proofrun;

use App\Contracts\GitHubApi;
use App\Enums\RunStatus;
use App\Models\TestRun;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\GithubProvider;
use Laravel\Socialite\Two\User as SocialiteUser;
use Mockery;

class WebhookAndAccessTest extends ProofrunTestCase
{
    public function test_merged_pull_request_waits_for_deploy(): void
    {
        Queue::fake();
        $this->githubApp();
        $this->project();
        Http::fake($this->githubFakes());

        $this->webhook($this->merged('main'), 'hook-secret')->assertNoContent();

        $this->assertSame(RunStatus::AwaitingDeploy, TestRun::sole()->status);
        Queue::assertNothingPushed();
    }

    public function test_merges_into_other_branches_and_bad_signatures_are_ignored(): void
    {
        $this->githubApp();
        $this->project();

        $this->webhook($this->merged('develop'), 'hook-secret')->assertNoContent();
        $this->webhook($this->merged('main'), 'wrong')->assertUnauthorized();

        $this->assertSame(0, TestRun::count());
    }

    public function test_merges_are_ignored_once_the_owner_loses_write_access(): void
    {
        $this->githubApp();
        $this->project();
        Http::fake(['api.github.com/repos/acme/shop/collaborators/*' => Http::response(['permission' => 'read'])]);

        $this->webhook($this->merged('main'), 'hook-secret')->assertNoContent();

        $this->assertSame(0, TestRun::count());
    }

    public function test_github_app_setup_is_closed_to_unverified_and_forged_requests(): void
    {
        config(['proofrun.admin_email' => 'admin@example.com']);
        $this->actingAs(User::factory()->unverified()->create(['email' => 'admin@example.com']));
        $this->get('/setup/github-app')->assertRedirect('/verify-email');

        $this->actingAs(User::factory()->create(['email' => 'someone@example.com']));
        $this->get('/setup/github-app')->assertForbidden();

        config(['proofrun.admin_email' => 'someone@example.com']);
        $this->get('/setup/github-app/callback?code=abc')->assertForbidden();
    }

    public function test_another_user_cannot_see_or_change_a_project(): void
    {
        $project = $this->project();
        $run = $this->testRun($project);
        $this->actingAs(User::factory()->create());

        $this->get("/projects/{$project->public_id}")->assertForbidden();
        $this->delete("/projects/{$project->public_id}")->assertForbidden();
        $this->get("/runs/{$run->public_id}")->assertForbidden();
        $this->post("/projects/{$project->public_id}/credentials", ['name' => 'x', 'username' => 'x', 'password' => 'x'])->assertForbidden();
    }

    public function test_pages_render_without_leaking_secrets(): void
    {
        $user = User::factory()->create(['email' => 'owner@example.com']);
        $user->githubAccounts()->create(['github_id' => 5, 'login' => 'octo-private', 'token' => 'gho_private_token']);
        $project = $this->project($user);
        $run = $this->testRun($project);
        $this->actingAs($user);

        collect(['/dashboard', '/connections', '/projects', '/projects/create', "/projects/{$project->public_id}", "/runs/{$run->public_id}", '/runs'])
            ->each(fn (string $url) => $this->get($url)->assertOk()->assertDontSee('hunter2-secret')->assertDontSee('gho_private_token')->assertDontSee('sk-test'));
    }

    public function test_github_sign_in_creates_an_account(): void
    {
        $this->githubApp();
        $this->fakeGitHubUser('new@example.com');

        $this->get('/auth/github/callback')->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $this->assertSame('octo', User::sole()->githubAccounts()->sole()->login);
    }

    public function test_github_sign_in_never_takes_over_an_email_account(): void
    {
        $this->githubApp();
        User::factory()->create(['email' => 'taken@example.com']);
        $this->fakeGitHubUser('taken@example.com');

        $this->get('/auth/github/callback')->assertRedirect('/login');

        $this->assertGuest();
    }

    public function test_a_user_can_link_several_github_accounts_and_remove_one(): void
    {
        $this->githubApp();
        $user = User::factory()->create();
        $first = $user->githubAccounts()->create(['github_id' => 4, 'login' => 'work', 'token' => 'a']);
        $this->actingAs($user);
        $this->fakeGitHubUser('second@example.com');

        $this->get('/auth/github/callback')->assertRedirect('/connections');

        $this->assertSame(['work', 'octo'], $user->githubAccounts()->orderBy('id')->pluck('login')->all());

        $this->delete("/auth/github/{$first->id}")->assertRedirect();

        $this->assertSame(['octo'], $user->githubAccounts()->pluck('login')->all());
    }

    public function test_the_github_app_is_converted_with_an_empty_body(): void
    {
        config(['proofrun.admin_email' => 'admin@example.com']);
        Http::fake(['api.github.com/app-manifests/abc/conversions' => Http::response([
            'id' => 1, 'slug' => 'proofrun', 'client_id' => 'c', 'client_secret' => 's', 'pem' => 'p', 'webhook_secret' => null,
        ], 201)]);
        $this->actingAs(User::factory()->create(['email' => 'admin@example.com']));

        $this->withSession(['github_app_state' => 'xyz'])->get('/setup/github-app/callback?code=abc&state=xyz')->assertRedirect('/connections');

        Http::assertSent(fn ($request) => $request->body() === '');
    }

    public function test_every_page_of_repositories_is_loaded_once_and_cached(): void
    {
        $user = User::factory()->create();
        $user->githubAccounts()->create(['github_id' => 5, 'login' => 'octo', 'token' => 'a']);
        Http::fake(function ($request) {
            if (! str_contains($request->url(), '/repositories')) {
                return Http::response(['installations' => [['id' => 99]]]);
            }

            $page = (int) $request['page'];

            return Http::response(['total_count' => 500, 'repositories' => array_map(fn (int $i) => [
                'full_name' => "acme/repo-{$page}-{$i}", 'default_branch' => 'main', 'private' => true, 'permissions' => ['push' => true],
            ], range(1, 100))]);
        });

        $github = app(GitHubApi::class);

        $this->assertCount(500, $github->repositoriesFor($user));
        $this->assertCount(500, $github->repositoriesFor($user));
        Http::assertSentCount(6);
    }

    public function test_a_bare_domain_is_accepted_as_the_address_to_test(): void
    {
        $user = User::factory()->create();
        $project = $this->project($user);

        $this->actingAs($user)->put("/projects/{$project->public_id}", [
            'name' => 'Shop',
            'deploy_branch' => 'main',
            'app_url' => 'notjustcars.uk',
            'allowed_hosts' => 'https://cdn.example.com/fonts auth.example.com',
        ])->assertSessionHasNoErrors();

        $project->refresh();
        $this->assertSame('https://notjustcars.uk', $project->app_url);
        $this->assertSame(['www.notjustcars.uk', 'cdn.example.com', 'auth.example.com'], $project->allowedHostList());
    }

    public function test_another_users_github_account_cannot_be_removed(): void
    {
        $account = User::factory()->create()->githubAccounts()->create(['github_id' => 5, 'login' => 'theirs']);

        $this->actingAs(User::factory()->create())->delete("/auth/github/{$account->id}")->assertNotFound();

        $this->assertModelExists($account);
    }

    public function test_a_github_deployment_releases_only_commits_on_the_deploy_branch(): void
    {
        Queue::fake();
        $app = $this->githubApp();
        $project = $this->project();
        $run = TestRun::factory()->for($project)->awaitingDeploy()->create(['commit_sha' => str_repeat('a', 40)]);
        $preview = str_repeat('d', 40);
        Http::fake(['*/compare/'.$preview.'...main*' => Http::response(['status' => 'diverged'])]);
        $deployed = fn (string $sha) => [
            'deployment' => ['sha' => $sha],
            'deployment_status' => ['state' => 'success'],
            'repository' => ['full_name' => 'acme/shop'],
            'installation' => ['id' => 99],
        ];

        $this->webhook($deployed($preview), $app->webhook_secret, 'deployment_status')->assertSuccessful();
        $this->assertSame(RunStatus::AwaitingDeploy, $run->refresh()->status);

        Http::fake(['*/compare/*' => Http::response(['status' => 'ahead'])]);
        $this->webhook($deployed(str_repeat('e', 40)), $app->webhook_secret, 'deployment_status')->assertSuccessful();
        $this->assertSame(RunStatus::Queued, $run->refresh()->status);
    }

    private function fakeGitHubUser(string $email): void
    {
        $user = (new SocialiteUser())->map(['id' => 5, 'nickname' => 'octo', 'name' => 'Octo', 'email' => $email]);
        $user->token = 'gho_x';
        $provider = Mockery::mock(GithubProvider::class);
        $provider->shouldReceive('user')->andReturn($user);
        Socialite::shouldReceive('driver')->with('github')->andReturn($provider);
    }

    /** @return array<string, mixed> */
    private function merged(string $branch): array
    {
        return [
            'action' => 'closed',
            'pull_request' => ['merged' => true, 'number' => 7, 'title' => 'Totals', 'base' => ['ref' => $branch], 'merge_commit_sha' => str_repeat('a', 40)],
            'repository' => ['full_name' => 'acme/shop'],
            'installation' => ['id' => 99],
        ];
    }

    /** @param array<string, mixed> $payload */
    private function webhook(array $payload, string $secret, string $event = 'pull_request'): \Illuminate\Testing\TestResponse
    {
        $body = json_encode($payload);

        return $this->call('POST', '/api/webhooks/github', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_GITHUB_EVENT' => $event,
            'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $body, $secret),
        ], content: $body);
    }
}
