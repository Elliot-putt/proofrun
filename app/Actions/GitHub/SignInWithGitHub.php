<?php

namespace App\Actions\GitHub;

use App\Exceptions\SignInRefused;
use App\Models\GitHubAccount;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Laravel\Socialite\Two\User as SocialiteUser;

readonly class SignInWithGitHub
{
    public function __construct(private LinkGitHubAccount $link)
    {
    }

    public function handle(SocialiteUser $github): User
    {
        $user = GitHubAccount::query()->where('github_id', $github->getId())->first()?->user
            ?? $this->register($github);

        $this->link->handle($user, $github);

        return $user;
    }

    private function register(SocialiteUser $github): User
    {
        if (blank($github->getEmail())) {
            throw new SignInRefused('register', 'GitHub did not share an email address. Register with email first, then connect GitHub.');
        }

        if (User::query()->where('email', $github->getEmail())->exists()) {
            throw new SignInRefused('login', 'You already have an account. Sign in with your password, then connect GitHub under Connections.');
        }

        $user = User::create(['name' => $github->getName() ?: $github->getNickname(), 'email' => $github->getEmail()]);
        $user->forceFill(['email_verified_at' => now()])->save();

        event(new Registered($user));

        return $user;
    }
}
