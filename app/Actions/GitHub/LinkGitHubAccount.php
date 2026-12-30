<?php

namespace App\Actions\GitHub;

use App\Contracts\GitHubApi;
use App\Exceptions\ConnectionFailed;
use App\Models\GitHubAccount;
use App\Models\User;
use Laravel\Socialite\Two\User as SocialiteUser;

readonly class LinkGitHubAccount
{
    public function __construct(private GitHubApi $github)
    {
    }

    public function handle(User $user, SocialiteUser $github): GitHubAccount
    {
        abort_unless($user->hasVerifiedEmail(), 403, 'Verify your email address before connecting GitHub.');

        if (GitHubAccount::query()->where('github_id', $github->getId())->whereNot('user_id', $user->id)->exists()) {
            throw new ConnectionFailed('That GitHub account is already connected to another user.');
        }

        $account = $user->githubAccounts()->updateOrCreate(['github_id' => $github->getId()], [
            'login' => $github->getNickname(),
            'token' => $github->token,
            'refresh_token' => $github->refreshToken,
            'token_expires_at' => $github->expiresIn ? now()->addSeconds($github->expiresIn) : null,
        ]);

        $this->github->forgetRepositories($account);

        return $account;
    }
}
