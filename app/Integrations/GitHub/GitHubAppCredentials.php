<?php

namespace App\Integrations\GitHub;

use App\Models\GitHubApp;

class GitHubAppCredentials
{
    public function current(): ?GitHubApp
    {
        return once(fn () => GitHubApp::query()->latest('id')->first());
    }

    public function configured(): bool
    {
        return $this->current() !== null;
    }

    public function installationUrl(): ?string
    {
        return $this->current()?->installationUrl();
    }

    public function configureSocialite(): bool
    {
        $app = $this->current();

        if ($app === null) {
            return false;
        }

        config(['services.github' => [
            'client_id' => $app->client_id,
            'client_secret' => $app->client_secret,
            'redirect' => route('github.callback'),
        ]]);

        return true;
    }
}
