<?php

namespace App\Actions\Connections;

use App\Contracts\CloudflareApi;
use App\Data\Integrations\CloudflareAccountData;
use App\Integrations\Cloudflare\CloudflareTokens;
use App\Models\CloudConnection;
use Illuminate\Support\Collection;

readonly class ListCloudflareAccounts
{
    public function __construct(
        private CloudflareApi $cloudflare,
        private CloudflareTokens $tokens,
    ) {
    }

    /** @return Collection<int, CloudflareAccountData> */
    public function handle(?CloudConnection $connection): Collection
    {
        if ($connection === null) {
            return collect();
        }

        return rescue(fn () => $this->cloudflare->accounts($this->tokens->freshAccessToken($connection)), collect(), report: false);
    }
}
