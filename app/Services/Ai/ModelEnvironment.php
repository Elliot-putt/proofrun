<?php

namespace App\Services\Ai;

use App\Enums\AiProvider;
use App\Exceptions\RunCannotStart;
use App\Integrations\Cloudflare\CloudflareTokens;
use App\Models\AiConnection;

class ModelEnvironment
{
    public function __construct(private readonly CloudflareTokens $cloudflare)
    {
    }

    /** @return array<string, string> */
    public function for(AiConnection $connection): array
    {
        if ($connection->provider === AiProvider::CloudflareWorkersAi) {
            $cloud = $connection->user->cloudConnection ?? throw RunCannotStart::cloudflareMissing();

            return [
                'CLOUDFLARE_ACCOUNT_ID' => $cloud->account_id,
                'CLOUDFLARE_API_KEY' => $this->cloudflare->freshAccessToken($cloud),
            ];
        }

        return collect([
            $connection->provider->keyVariable() => $connection->api_key,
            'AWS_REGION' => $connection->provider->needsRegion() ? $connection->region : null,
        ])->filter()->all();
    }
}
