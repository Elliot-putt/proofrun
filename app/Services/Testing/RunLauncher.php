<?php

namespace App\Services\Testing;

use App\Enums\AiProvider;
use App\Models\AiConnection;
use App\Models\Project;
use App\Services\Cloudflare\CloudflareTokens;
use RuntimeException;

class RunLauncher
{
    public function __construct(private readonly CloudflareTokens $cloudflare)
    {
    }

    /** @return array{model: string, env: array<string, string>} */
    public function modelSettings(Project $project): array
    {
        $connection = $project->aiConnection ?? $project->user->aiConnections()->latest('id')->first();

        if (! $connection instanceof AiConnection) {
            throw new RuntimeException('Add an AI model under Connections before running tests.');
        }

        return ['model' => $connection->modelId(), 'env' => $this->environment($connection)];
    }

    /** @return array<string, string> */
    public function secrets(Project $project): array
    {
        $secrets = [];

        foreach ($project->credentials as $credential) {
            $secrets[$credential->secretPrefix().'_USERNAME'] = $credential->username;
            $secrets[$credential->secretPrefix().'_PASSWORD'] = $credential->password;
        }

        return $secrets;
    }

    /** @return array<string, string> */
    private function environment(AiConnection $connection): array
    {
        if ($connection->provider === AiProvider::CloudflareWorkersAi) {
            $cloud = $connection->user->cloudConnection
                ?? throw new RuntimeException('Workers AI needs a Cloudflare connection.');

            return [
                'CLOUDFLARE_ACCOUNT_ID' => $cloud->account_id,
                'CLOUDFLARE_API_KEY' => $this->cloudflare->freshAccessToken($cloud),
            ];
        }

        $environment = [];

        if ($variable = $connection->provider->keyVariable()) {
            $environment[$variable] = $connection->api_key;
        }

        if ($connection->provider->needsRegion()) {
            $environment['AWS_REGION'] = $connection->region;
        }

        return $environment;
    }
}
