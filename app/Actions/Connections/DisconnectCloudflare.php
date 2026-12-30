<?php

namespace App\Actions\Connections;

use App\Integrations\Cloudflare\CloudflareTokens;
use App\Models\CloudConnection;

readonly class DisconnectCloudflare
{
    public function __construct(private CloudflareTokens $tokens)
    {
    }

    public function handle(?CloudConnection $connection): void
    {
        if ($connection === null) {
            return;
        }

        $this->tokens->revoke($connection);

        $connection->delete();
    }
}
