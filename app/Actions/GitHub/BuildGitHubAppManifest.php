<?php

namespace App\Actions\GitHub;

use App\Data\GitHub\GitHubAppSetupData;
use Illuminate\Support\Str;

readonly class BuildGitHubAppManifest
{
    private const PRIVATE_HOSTS = ['localhost', '127.0.0.1', '[::1]'];

    private const EVENTS = ['pull_request', 'deployment_status'];

    private const PERMISSIONS = [
        'metadata' => 'read',
        'contents' => 'write',
        'pull_requests' => 'write',
        'issues' => 'write',
        'deployments' => 'read',
        'emails' => 'read',
    ];

    public function handle(string $state): GitHubAppSetupData
    {
        $reachable = $this->reachableFromGitHub();

        $manifest = [
            'name' => 'Proofrun '.Str::lower(Str::random(5)),
            'url' => Str::chopEnd(config('app.url'), '/'),
            'redirect_url' => route('github-app.callback'),
            'callback_urls' => [route('github.callback')],
            'setup_url' => route('projects.create'),
            'public' => true,
            'default_permissions' => self::PERMISSIONS,
            ...($reachable ? [
                'hook_attributes' => ['url' => route('webhooks.github'), 'active' => true],
                'default_events' => self::EVENTS,
            ] : []),
        ];

        return new GitHubAppSetupData(
            manifest: json_encode($manifest),
            action: "https://github.com/settings/apps/new?state={$state}",
            webhooks: $reachable,
        );
    }

    private function reachableFromGitHub(): bool
    {
        $host = Str::lower((string) parse_url(config('app.url'), PHP_URL_HOST));

        return ! in_array($host, self::PRIVATE_HOSTS, true)
            && ! Str::startsWith($host, '127.')
            && ! Str::endsWith($host, '.test');
    }
}
