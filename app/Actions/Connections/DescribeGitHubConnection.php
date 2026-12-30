<?php

namespace App\Actions\Connections;

use App\Data\Connections\GitHubAccountData;
use App\Data\Connections\GitHubConnectionData;
use App\Integrations\GitHub\GitHubAppCredentials;
use App\Models\GitHubAccount;
use App\Models\User;

readonly class DescribeGitHubConnection
{
    public function __construct(private GitHubAppCredentials $credentials)
    {
    }

    public function handle(User $user): GitHubConnectionData
    {
        return new GitHubConnectionData(
            configured: $this->credentials->configured(),
            accounts: $user->githubAccounts()->orderBy('id')->get()
                ->map(fn (GitHubAccount $account) => GitHubAccountData::fromModel($account))
                ->all(),
            installUrl: $this->credentials->installationUrl(),
            canDisconnect: $user->canDisconnectGitHub(),
        );
    }
}
