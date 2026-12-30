<?php

namespace App\Actions\Connections;

use App\Data\Connections\CloudConnectionData;
use App\Data\Connections\CloudflareConnectionData;
use App\Integrations\Runner\RunnerEndpointResolver;
use App\Models\User;

readonly class DescribeCloudflareConnection
{
    public function __construct(private RunnerEndpointResolver $endpoints)
    {
    }

    public function handle(User $user): CloudflareConnectionData
    {
        return new CloudflareConnectionData(
            oauthAvailable: filled(config('services.cloudflare.client_id')),
            localRunner: $this->endpoints->usesLocalRunner(),
            connection: $user->cloudConnection ? CloudConnectionData::fromModel($user->cloudConnection) : null,
        );
    }
}
