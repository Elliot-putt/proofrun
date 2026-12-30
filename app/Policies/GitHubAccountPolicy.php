<?php

namespace App\Policies;

use App\Models\GitHubAccount;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class GitHubAccountPolicy
{
    public function delete(User $user, GitHubAccount $account): Response
    {
        if ($account->user_id !== $user->id) {
            return Response::denyAsNotFound();
        }

        return $user->canDisconnectGitHub()
            ? Response::allow()
            : Response::denyWithStatus(409, 'Set a password before disconnecting your only GitHub account.');
    }
}
