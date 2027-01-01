<?php

namespace App\Integrations\GitHub;

use App\Contracts\GitHubApi;
use App\Data\Integrations\GitHubAppRegistrationData;
use App\Data\Integrations\PullRequestData;
use App\Data\Integrations\PullRequestFileData;
use App\Data\Integrations\RepositoryData;
use App\Exceptions\ConnectionFailed;
use App\Models\GitHubAccount;
use App\Models\Project;
use App\Models\User;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class HttpGitHubApi implements GitHubApi
{
    private const PAGE_SIZE = 100;

    private const MAXIMUM_PAGES = 20;

    private const LABEL_PREFIX = 'proofrun:';

    public function __construct(
        private readonly GitHubAppCredentials $credentials,
        private readonly GitHubAppJwt $jwt,
    ) {
    }

    public function repositoriesFor(User $user, bool $fresh = false): Collection
    {
        $accounts = $user->githubAccounts()->orderBy('id')->get();
        $failures = collect();

        $repositories = $accounts->flatMap(function (GitHubAccount $account) use ($fresh, $failures) {
            try {
                return $this->cachedRepositories($account, $fresh);
            } catch (ConnectionFailed|RequestException|ConnectionException $exception) {
                report($exception);
                $failures->push($exception);

                return [];
            }
        });

        if ($failures->count() === $accounts->count()) {
            throw $failures->first() ?? new ConnectionFailed('Connect your GitHub account first.');
        }

        return $repositories->unique('fullName')->values();
    }

    public function forgetRepositories(GitHubAccount $account): void
    {
        Cache::forget($this->repositoriesCacheKey($account));
    }

    public function canWrite(Project $project): bool
    {
        return $project->user->githubAccounts()->pluck('login')->contains(
            fn (string $login) => in_array(
                $this->asInstallation($project)->get("/repos/{$project->repository}/collaborators/{$login}/permission")->json('permission'),
                ['admin', 'write'],
                true,
            )
        );
    }

    public function pullRequest(Project $project, int $number): ?PullRequestData
    {
        $response = $this->asInstallation($project)->get("/repos/{$project->repository}/pulls/{$number}");

        return $response->successful() ? PullRequestData::fromGitHub($response->json()) : null;
    }

    public function pullRequestFiles(Project $project, int $number): Collection
    {
        $files = $this->asInstallation($project)
            ->get("/repos/{$project->repository}/pulls/{$number}/files", ['per_page' => self::PAGE_SIZE])
            ->throw()
            ->json();

        return collect($files)->map(fn (array $file) => PullRequestFileData::fromGitHub($file));
    }

    public function commitIncludes(Project $project, string $commit, string $ancestor): bool
    {
        if (str_starts_with(strtolower($ancestor), strtolower($commit))) {
            return true;
        }

        $response = $this->asInstallation($project)->get("/repos/{$project->repository}/compare/{$ancestor}...{$commit}", ['per_page' => 1]);

        if ($response->notFound()) {
            return false;
        }

        return in_array($response->throw()->json('status'), ['ahead', 'identical'], true);
    }

    public function pullRequestNumberForCommit(Project $project, string $sha): ?int
    {
        $response = $this->asInstallation($project)->get("/repos/{$project->repository}/commits/{$sha}/pulls");

        return $response->successful() ? $response->json('0.number') : null;
    }

    public function filePaths(Project $project, string $ref): array
    {
        $tree = $this->asInstallation($project)
            ->get("/repos/{$project->repository}/git/trees/{$ref}", ['recursive' => 1])
            ->throw()
            ->json('tree');

        return collect($tree)->where('type', 'blob')->pluck('path')->values()->all();
    }

    public function fileContents(Project $project, string $path, string $ref): ?string
    {
        $encoded = implode('/', array_map('rawurlencode', explode('/', $path)));
        $response = $this->asInstallation($project)->get("/repos/{$project->repository}/contents/{$encoded}", ['ref' => $ref]);
        $content = $response->successful() ? base64_decode((string) $response->json('content'), true) : false;

        return is_string($content) && mb_check_encoding($content, 'UTF-8') ? $content : null;
    }

    public function branchHead(Project $project, string $branch): string
    {
        return (string) $this->asInstallation($project)->get("/repos/{$project->repository}/git/ref/heads/{$branch}")->throw()->json('object.sha');
    }

    public function readToken(Project $project): string
    {
        return (string) $this->asApp()
            ->post("/app/installations/{$project->installation_id}/access_tokens", [
                'repositories' => [Str::after($project->repository, '/')],
                'permissions' => ['contents' => 'read'],
            ])
            ->throw()
            ->json('token');
    }

    public function archiveUrl(Project $project, string $sha): string
    {
        return rtrim(config('proofrun.github.api_url'), '/')."/repos/{$project->repository}/tarball/{$sha}";
    }

    public function openPullRequest(Project $project, string $baseSha, string $branch, string $title, string $body, array $changes): array
    {
        $repository = "/repos/{$project->repository}";
        $github = fn () => $this->asInstallation($project);
        $baseTree = $github()->get("{$repository}/git/commits/{$baseSha}")->throw()->json('tree.sha');
        $modes = collect($github()->get("{$repository}/git/trees/{$baseTree}", ['recursive' => 1])->throw()->json('tree'))->pluck('mode', 'path');

        if (collect($changes)->contains(fn (array $change) => in_array($modes->get($change['path']), ['120000', '160000'], true))) {
            throw new ConnectionFailed('The fix replaced a link or submodule, which Proofrun will not commit.');
        }

        $entries = collect($changes)->map(fn (array $change) => [
            'path' => $change['path'],
            'mode' => $modes->get($change['path'], '100644'),
            'type' => 'blob',
            ...($change['content'] === null ? ['sha' => null] : ['content' => $change['content']]),
        ])->all();

        $tree = $this->written($github()->post("{$repository}/git/trees", ['base_tree' => $baseTree, 'tree' => $entries]))->json('sha');
        $commit = $this->written($github()->post("{$repository}/git/commits", ['message' => $title, 'tree' => $tree, 'parents' => [$baseSha]]))->json('sha');
        $this->written($github()->post("{$repository}/git/refs", ['ref' => "refs/heads/{$branch}", 'sha' => $commit]));

        $pullRequest = ['title' => $title, 'head' => $branch, 'base' => $project->deploy_branch, 'body' => $body];
        $response = $github()->post("{$repository}/pulls", [...$pullRequest, 'draft' => true]);

        if ($response->status() === 422 && Str::contains($response->body(), 'Draft pull requests are not supported', true)) {
            $response = $github()->post("{$repository}/pulls", [...$pullRequest, 'title' => "[Unreviewed] {$title}"]);
        }

        $this->written($response);

        return ['number' => (int) $response->json('number'), 'url' => (string) $response->json('html_url')];
    }

    private function written(Response $response): Response
    {
        if ($response->status() === 403) {
            throw new ConnectionFailed('GitHub refused to write. Give the Proofrun GitHub App "Contents: write" under its permissions, then accept the change.');
        }

        return $response->throw();
    }

    private function asApp(): PendingRequest
    {
        return $this->http()->withToken($this->jwt->for($this->credentials->current() ?? throw new ConnectionFailed('The GitHub App is not set up yet.')));
    }

    public function comment(Project $project, int $number, string $body): void
    {
        $this->asInstallation($project)
            ->post("/repos/{$project->repository}/issues/{$number}/comments", ['body' => $body])
            ->throw();
    }

    public function setResultLabel(Project $project, int $number, string $label): void
    {
        $request = $this->asInstallation($project);
        $labels = "/repos/{$project->repository}/issues/{$number}/labels";

        collect($request->get($labels)->throw()->json())
            ->pluck('name')
            ->filter(fn (string $name) => Str::startsWith($name, self::LABEL_PREFIX) && $name !== $label)
            ->each(fn (string $name) => $request->delete($labels.'/'.rawurlencode($name)));

        $request->post($labels, ['labels' => [$label]])->throw();
    }

    public function registerApp(string $manifestCode): GitHubAppRegistrationData
    {
        return GitHubAppRegistrationData::fromGitHub(
            $this->http()->send('POST', "/app-manifests/{$manifestCode}/conversions")->throw()->json()
        );
    }

    /** @return Collection<int, RepositoryData> */
    private function cachedRepositories(GitHubAccount $account, bool $fresh): Collection
    {
        if ($fresh) {
            $this->forgetRepositories($account);
        }

        return Cache::remember($this->repositoriesCacheKey($account), now()->addMinutes(10), fn () => $this->repositoriesOf($account));
    }

    private function repositoriesCacheKey(GitHubAccount $account): string
    {
        return "github.accounts.{$account->id}.repositories";
    }

    /** @return Collection<int, RepositoryData> */
    private function repositoriesOf(GitHubAccount $account): Collection
    {
        $installations = $this->asAccount($account)
            ->get('/user/installations', ['per_page' => self::PAGE_SIZE])
            ->throw()
            ->json('installations');

        return collect($installations)
            ->pluck('id')
            ->flatMap(fn (int $installationId) => $this->installationRepositories($account, $installationId)
                ->filter(fn (array $repository) => data_get($repository, 'permissions.push') || data_get($repository, 'permissions.admin'))
                ->map(fn (array $repository) => new RepositoryData(
                    fullName: $repository['full_name'],
                    defaultBranch: $repository['default_branch'],
                    installationId: $installationId,
                    private: $repository['private'],
                )))
            ->unique('fullName')
            ->values();
    }

    /** @return Collection<int, array<string, mixed>> */
    private function installationRepositories(GitHubAccount $account, int $installationId): Collection
    {
        $path = "/user/installations/{$installationId}/repositories";
        $first = $this->asAccount($account)->get($path, ['per_page' => self::PAGE_SIZE, 'page' => 1])->throw();
        $pages = min(self::MAXIMUM_PAGES, (int) ceil($first->json('total_count', 0) / self::PAGE_SIZE));

        if ($pages < 2) {
            return collect($first->json('repositories'));
        }

        $responses = Http::pool(fn (Pool $pool) => collect(range(2, $pages))
            ->map(fn (int $page) => $this->configure($pool->as((string) $page))
                ->withToken($account->token)
                ->get($path, ['per_page' => self::PAGE_SIZE, 'page' => $page]))
            ->all());

        return collect($first->json('repositories'))->concat(
            collect($responses)->flatMap(fn (Response|Throwable $response) => $response instanceof Response
                ? $response->throw()->json('repositories')
                : throw new ConnectionFailed('GitHub could not be reached.'))
        );
    }

    private function asAccount(GitHubAccount $account): PendingRequest
    {
        if ($account->token === null) {
            throw new ConnectionFailed("Connect {$account->login} again.");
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

        if (blank($response->json('access_token'))) {
            throw new ConnectionFailed("The GitHub session for {$account->login} expired. Connect it again.");
        }

        $account->update([
            'token' => $response->json('access_token'),
            'refresh_token' => $response->json('refresh_token'),
            'token_expires_at' => now()->addSeconds($response->json('expires_in', 28800)),
        ]);
    }

    private function asInstallation(Project $project): PendingRequest
    {
        return $this->http()->withToken($this->installationToken($project));
    }

    private function installationToken(Project $project): string
    {
        $key = "github.installation.{$project->installation_id}";
        $expires = now()->addMinutes(50);
        $encrypted = fn () => Crypt::encryptString($this->newInstallationToken($project));

        try {
            return Crypt::decryptString(Cache::remember($key, $expires, $encrypted));
        } catch (DecryptException) {
            Cache::forget($key);

            return Crypt::decryptString(Cache::remember($key, $expires, $encrypted));
        }
    }

    private function newInstallationToken(Project $project): string
    {
        return (string) $this->asApp()
            ->send('POST', "/app/installations/{$project->installation_id}/access_tokens")
            ->throw()
            ->json('token');
    }

    private function http(): PendingRequest
    {
        return $this->configure(Http::createPendingRequest());
    }

    private function configure(PendingRequest $request): PendingRequest
    {
        return $request->baseUrl(config('proofrun.github.api_url'))
            ->accept('application/vnd.github+json')
            ->withHeaders(['X-GitHub-Api-Version' => '2022-11-28', 'User-Agent' => 'Proofrun'])
            ->timeout(20);
    }
}
