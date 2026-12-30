<?php

namespace App\Services\Ai;

use App\Enums\AiProvider;
use App\Exceptions\RunCannotStart;
use App\Integrations\Cloudflare\CloudflareTokens;
use App\Models\AiConnection;
use Illuminate\Support\Str;
use Laravel\Ai\Ai;

class ModelProvider
{
    public function __construct(private readonly CloudflareTokens $cloudflare)
    {
    }

    /** Registers the user's own key as a provider and returns the name to prompt it by. */
    public function register(AiConnection $connection): string
    {
        $config = match ($connection->provider) {
            AiProvider::CloudflareWorkersAi => $this->workersAi($connection),
            AiProvider::Google => ['driver' => 'gemini', 'key' => $connection->api_key],
            AiProvider::Bedrock => ['driver' => 'bedrock', 'key' => $connection->api_key, 'region' => $connection->region, 'use_default_credential_provider' => false],
            default => ['driver' => $connection->provider->value, 'key' => $connection->api_key],
        };

        $name = 'connection_'.Str::lower(Str::random(12));

        return Ai::build(['name' => $name, ...$config])->name();
    }

    /** @return array<string, string> */
    private function workersAi(AiConnection $connection): array
    {
        $cloud = $connection->user->cloudConnection ?? throw RunCannotStart::cloudflareMissing();

        return [
            'driver' => 'openai-compatible',
            'url' => "https://api.cloudflare.com/client/v4/accounts/{$cloud->account_id}/ai/v1",
            'key' => $this->cloudflare->freshAccessToken($cloud),
        ];
    }
}
