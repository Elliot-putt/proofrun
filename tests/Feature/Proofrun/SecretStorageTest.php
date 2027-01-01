<?php

namespace Tests\Feature\Proofrun;

use App\Contracts\GitHubApi;
use App\Integrations\GitHub\GitHubAppJwt;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;

class SecretStorageTest extends ProofrunTestCase
{
    private const CACHE_KEY = 'github.installation.99';

    /**
     * @param  array<string, string>  $input
     * @param  list<string>  $secrets
     */
    #[DataProvider('secretForms')]
    public function test_pasted_secrets_are_not_flashed_after_a_validation_error(string $route, array $input, array $secrets): void
    {
        $project = $this->project();

        $this->actingAs($project->user)
            ->from('/dashboard')
            ->post(route($route, $route === 'projects.credentials.store' ? $project : []), $input)
            ->assertRedirect('/dashboard')
            ->assertSessionHasErrors();

        foreach ($secrets as $secret) {
            $this->assertNull(session()->getOldInput($secret));
        }
    }

    /** @return array<string, array{string, array<string, string>, list<string>}> */
    public static function secretForms(): array
    {
        return [
            'AI key' => ['connections.ai.store', ['provider' => 'anthropic', 'api_key' => 'sk-pasted'], ['api_key']],
            'Slack token' => ['connections.slack.store', ['bot_token' => 'not-a-slack-token'], ['bot_token']],
            'Cloudflare token' => ['connections.cloudflare.store', ['api_token' => 'cf-pasted', 'account_id' => 'short'], ['api_token']],
            'sign-in account' => ['projects.credentials.store', ['username' => 'admin@example.com', 'password' => 'pasted-password'], ['username', 'password']],
        ];
    }

    public function test_ordinary_input_is_still_flashed_after_a_validation_error(): void
    {
        $user = $this->project()->user;

        $this->actingAs($user)
            ->from('/dashboard')
            ->post(route('connections.ai.store'), ['provider' => 'anthropic', 'model' => 'claude-test'])
            ->assertSessionHasErrors('api_key');

        $this->assertSame('claude-test', session()->getOldInput('model'));
    }

    public function test_the_installation_token_is_encrypted_in_the_cache_and_reused(): void
    {
        $this->githubApp();
        Cache::forget(self::CACHE_KEY);
        $project = $this->project();
        $this->fakeInstallationToken();

        app(GitHubApi::class)->pullRequest($project, 7);
        app(GitHubApi::class)->pullRequest($project, 7);

        $this->assertNotSame('ghs_fresh', Cache::get(self::CACHE_KEY));
        $this->assertSame('ghs_fresh', Crypt::decryptString(Cache::get(self::CACHE_KEY)));
        Http::assertSentCount(3);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer ghs_fresh'));
    }

    public function test_an_undecryptable_cached_token_is_replaced(): void
    {
        $this->githubApp();
        Cache::put(self::CACHE_KEY, 'ghs_plain_and_stale', 600);
        $project = $this->project();
        $this->fakeInstallationToken();

        app(GitHubApi::class)->pullRequest($project, 7);

        $this->assertSame('ghs_fresh', Crypt::decryptString(Cache::get(self::CACHE_KEY)));
        Http::assertNotSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer ghs_plain_and_stale'));
    }

    public function test_sessions_are_encrypted_unless_configured_otherwise(): void
    {
        Env::getRepository()->clear('SESSION_ENCRYPT');

        $this->assertTrue((require config_path('session.php'))['encrypt']);
    }

    private function fakeInstallationToken(): void
    {
        $this->mock(GitHubAppJwt::class)->shouldReceive('for')->andReturn('app-jwt');

        Http::fake([
            'api.github.com/app/installations/99/access_tokens' => Http::response(['token' => 'ghs_fresh']),
            ...$this->githubFakes(),
        ]);
    }
}
