<?php

namespace App\Http\Controllers;

use App\Enums\AiProvider;
use App\Services\Cloudflare\CloudflareApi;
use App\Services\GitHub\GitHubAppCredentials;
use App\Services\GitHub\GitHubClient;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ConnectionController extends Controller
{
    public function __invoke(Request $request, GitHubAppCredentials $credentials, GitHubClient $github, CloudflareApi $cloudflare): Response
    {
        $user = $request->user();
        $connection = $user->cloudConnection;

        return Inertia::render('Connections/Index', [
            'github' => [
                'configured' => $credentials->configured(),
                'accounts' => $user->githubAccounts()->orderBy('id')->get(['id', 'login']),
                'installUrl' => $github->installationUrl(),
                'canDisconnect' => $user->password !== null || $user->githubAccounts()->count() > 1,
            ],
            'cloudflare' => [
                'oauthAvailable' => (bool) config('services.cloudflare.client_id'),
                'localRunner' => config('proofrun.runner.driver') === 'local',
                'connection' => $connection ? [
                    'authType' => $connection->auth_type,
                    'accountId' => $connection->account_id,
                    'accountName' => $connection->account_name,
                    'runnerStatus' => $connection->runner_status,
                    'runnerUrl' => $connection->runner_url,
                    'runnerError' => $connection->runner_error,
                ] : null,
            ],
            'cloudflareAccounts' => Inertia::defer(fn () => $connection ? $cloudflare->accounts($connection->access_token) : []),
            'providers' => AiProvider::options(),
            'aiConnections' => ConnectionPresenter::aiConnections($user),
        ]);
    }
}
