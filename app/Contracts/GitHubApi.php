<?php

namespace App\Contracts;

use App\Data\Integrations\GitHubAppRegistrationData;
use App\Data\Integrations\PullRequestData;
use App\Data\Integrations\PullRequestFileData;
use App\Data\Integrations\RepositoryData;
use App\Models\GitHubAccount;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Collection;

interface GitHubApi
{
    /** @return Collection<int, RepositoryData> */
    public function repositoriesFor(User $user, bool $fresh = false): Collection;

    public function forgetRepositories(GitHubAccount $account): void;

    public function canWrite(Project $project): bool;

    public function pullRequest(Project $project, int $number): ?PullRequestData;

    /** @return Collection<int, PullRequestFileData> */
    public function pullRequestFiles(Project $project, int $number): Collection;

    public function commitIncludes(Project $project, string $commit, string $ancestor): bool;

    public function pullRequestNumberForCommit(Project $project, string $sha): ?int;

    /** @return list<string> */
    public function filePaths(Project $project, string $ref): array;

    public function fileContents(Project $project, string $path, string $ref): ?string;

    public function branchHead(Project $project, string $branch): string;

    /** A short-lived token that can only read this project's repository. */
    public function readToken(Project $project): string;

    public function archiveUrl(Project $project, string $sha): string;

    /**
     * @param  list<array{path: string, content: string|null}>  $changes
     * @return array{number: int, url: string}
     */
    public function openPullRequest(Project $project, string $baseSha, string $branch, string $title, string $body, array $changes): array;

    public function comment(Project $project, int $number, string $body): void;

    public function setResultLabel(Project $project, int $number, string $label): void;

    public function registerApp(string $manifestCode): GitHubAppRegistrationData;
}
