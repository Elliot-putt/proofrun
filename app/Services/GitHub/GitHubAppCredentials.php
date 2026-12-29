<?php

namespace App\Services\GitHub;

use App\Models\GitHubApp;
use Illuminate\Support\Facades\Schema;

class GitHubAppCredentials
{
    public function current(): ?GitHubApp
    {
        return Schema::hasTable('github_apps') ? GitHubApp::query()->latest('id')->first() : null;
    }

    public function configured(): bool
    {
        return $this->current() !== null;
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
