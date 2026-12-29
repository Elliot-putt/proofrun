<?php

namespace App\Services\GitHub;

use App\Models\GitHubAccount;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GitHubClient
{
    public function __construct(private readonly GitHubAppCredentials $credentials)
    {
    }

    /** @return list<array{full_name: string, default_branch: string, installation_id: int, private: bool}> */
    public function repositoriesFor(User $user): array
    {
        $accounts = $user->githubAccounts()->orderBy('id')->get();
        $repositories = [];
        $failure = null;
        $loaded = false;

        foreach ($accounts as $account) {
            try {
                $repositories += $this->repositoriesOf($account);
                $loaded = true;
            } catch (RuntimeException|RequestException $exception) {
                report($exception);
                $failure = $exception;
            }
        }

        if (! $loaded) {
            throw $failure ?? new RuntimeException('Connect your GitHub account first.');
        }

        return array_values($repositories);
    }

    public function ensureCanWrite(Project $project): void
    {
        foreach ($project->user->githubAccounts()->pluck('login') as $login) {
            $permission = $this->asInstallation($project->installation_id)
                ->get("/repos/{$project->repository}/collaborators/{$login}/permission")
                ->json('permission');

            if (in_array($permission, ['admin', 'write'], true)) {
                return;
            }
        }

        throw new RuntimeException("None of your GitHub accounts has write access to {$project->repository}.");
    }

    public function canWrite(Project $project): bool
    {
        try {
            $this->ensureCanWrite($project);
        } catch (RuntimeException) {
            return false;
        }

        return true;
    }

    public function installationUrl(): ?string
    {
        $slug = $this->credentials->current()?->slug;

        return $slug ? "https://github.com/apps/{$slug}/installations/new" : null;
    }

    /** @return array<string, mixed>|null */
    public function pullRequest(int $installationId, string $repository, int $number): ?array
    {
        $response = $this->asInstallation($installationId)->get("/repos/{$repository}/pulls/{$number}");

        return $response->successful() ? $response->json() : null;
    }

    /** @return list<array<string, mixed>> */
    public function pullRequestFiles(int $installationId, string $repository, int $number): array
    {
        return $this->asInstallation($installationId)
            ->get("/repos/{$repository}/pulls/{$number}/files", ['per_page' => 100])
            ->throw()
            ->json() ?? [];
    }

    public function pullRequestNumberForCommit(int $installationId, string $repository, string $sha): ?int
    {
        $response = $this->asInstallation($installationId)->get("/repos/{$repository}/commits/{$sha}/pulls");

        return $response->successful() ? $response->json('0.number') : null;
    }

    public function comment(int $installationId, string $repository, int $number, string $body): void
    {
        $this->asInstallation($installationId)
            ->post("/repos/{$repository}/issues/{$number}/comments", ['body' => $body])
            ->throw();
    }

    public function setResultLabel(int $installationId, string $repository, int $number, string $label): void
    {
        $request = $this->asInstallation($installationId);
        $existing = $request->get("/repos/{$repository}/issues/{$number}/labels")->throw()->json() ?? [];

        foreach ($existing as $current) {
            if (str_starts_with($current['name'], 'proofrun:') && $current['name'] !== $label) {
                $request->delete("/repos/{$repository}/issues/{$number}/labels/".rawurlencode($current['name']));
            }
        }

        $request->post("/repos/{$repository}/issues/{$number}/labels", ['labels' => [$label]])->throw();
    }

    /** @return array<string, array{full_name: string, default_branch: string, installation_id: int, private: bool}> */
    private function repositoriesOf(GitHubAccount $account): array
    {
        $request = $this->asAccount($account);
        $repositories = [];

        foreach ($request->get('/user/installations', ['per_page' => 100])->throw()->json('installations', []) as $installation) {
            $page = 1;

            do {
                $batch = $request->get("/user/installations/{$installation['id']}/repositories", ['per_page' => 100, 'page' => $page])
                    ->throw()
                    ->json('repositories', []);

                foreach ($batch as $repository) {
                    if (! ($repository['permissions']['push'] ?? false) && ! ($repository['permissions']['admin'] ?? false)) {
                        continue;
                    }

                    $repositories[$repository['full_name']] = [
                        'full_name' => $repository['full_name'],
                        'default_branch' => $repository['default_branch'],
                        'installation_id' => $installation['id'],
                        'private' => $repository['private'],
                    ];
                }
            } while (count($batch) === 100 && $page++ < 20);
        }

        return $repositories;
    }

    private function asAccount(GitHubAccount $account): PendingRequest
    {
        if ($account->token === null) {
            throw new RuntimeException("Connect {$account->login} again.");
        }

        if ($account->token_expires_at?->subMinute()->isPast()) {
            $this->refreshToken($account);
        }

        return $this->http()->withToken($account->token);
    }

    private function refreshToken(GitHubAccount $account): void
    {
        $app = $this->credentials->current();

        $response = Http::acceptJson()->asForm()->post('https://github.com/login/oauth/access_token', [
            'client_id' => $app?->client_id,
            'client_secret' => $app?->client_secret,
            'grant_type' => 'refresh_token',
            'refresh_token' => $account->refresh_token,
        ]);

        if (! $response->json('access_token')) {
            throw new RuntimeException("The GitHub session for {$account->login} expired. Connect it again.");
        }

        $account->update([
            'token' => $response->json('access_token'),
            'refresh_token' => $response->json('refresh_token'),
            'token_expires_at' => now()->addSeconds($response->json('expires_in', 28800)),
        ]);
    }

    private function asInstallation(int $installationId): PendingRequest
    {
        $token = Cache::remember("github.installation.{$installationId}", now()->addMinutes(50), function () use ($installationId) {
            return $this->http()
                ->withToken($this->appJwt())
                ->send('POST', "/app/installations/{$installationId}/access_tokens")
                ->throw()
                ->json('token');
        });

        return $this->http()->withToken($token);
    }

    private function appJwt(): string
    {
        $app = $this->credentials->current() ?? throw new RuntimeException('The GitHub App is not set up yet.');
        $encode = fn (string $value) => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
        $payload = $encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']))
            .'.'.$encode(json_encode(['iat' => time() - 60, 'exp' => time() + 540, 'iss' => (string) $app->app_id]));

        openssl_sign($payload, $signature, $app->private_key, OPENSSL_ALGO_SHA256);

        return $payload.'.'.$encode($signature);
    }

    private function http(): PendingRequest
    {
        return Http::baseUrl(config('proofrun.github.api_url'))
            ->accept('application/vnd.github+json')
            ->withHeaders(['X-GitHub-Api-Version' => '2022-11-28', 'User-Agent' => 'Proofrun'])
            ->timeout(20);
    }
}
