<?php

namespace App\Actions\Projects;

use App\Contracts\GitHubApi;
use App\Data\Projects\RepositoryListData;
use App\Models\User;
use Throwable;

readonly class ListRepositories
{
    public function __construct(private GitHubApi $github)
    {
    }

    public function handle(User $user, bool $fresh): RepositoryListData
    {
        if ($user->githubAccounts()->doesntExist()) {
            return new RepositoryListData([], null);
        }

        try {
            return new RepositoryListData($this->github->repositoriesFor($user, $fresh)->all(), null);
        } catch (Throwable $exception) {
            report($exception);

            return new RepositoryListData([], 'Your repositories could not be loaded from GitHub. Connect GitHub again.');
        }
    }
}
