<?php

namespace App\Actions\GitHub;

use App\Contracts\GitHubApi;
use App\Models\GitHubApp;

readonly class RegisterGitHubApp
{
    public function __construct(private GitHubApi $github)
    {
    }

    public function handle(string $manifestCode): GitHubApp
    {
        $registration = $this->github->registerApp($manifestCode);

        return GitHubApp::create([
            'app_id' => $registration->appId,
            'slug' => $registration->slug,
            'client_id' => $registration->clientId,
            'client_secret' => $registration->clientSecret,
            'private_key' => $registration->privateKey,
            'webhook_secret' => $registration->webhookSecret,
        ]);
    }
}
