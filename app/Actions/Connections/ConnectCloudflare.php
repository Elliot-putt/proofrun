<?php

namespace App\Actions\Connections;

use App\Data\Integrations\CloudflareAccountData;
use App\Enums\CloudAuthType;
use App\Enums\RunnerStatus;
use App\Models\CloudConnection;
use App\Models\User;
use Carbon\CarbonInterface;

readonly class ConnectCloudflare
{
    public function handle(
        User $user,
        CloudAuthType $authType,
        CloudflareAccountData $account,
        string $accessToken,
        ?string $refreshToken = null,
        ?CarbonInterface $expiresAt = null,
    ): CloudConnection {
        return $user->cloudConnection()->updateOrCreate([], [
            'auth_type' => $authType,
            'access_token' => $accessToken,
            'refresh_token' => $refreshToken,
            'expires_at' => $expiresAt,
            'account_id' => $account->id,
            'account_name' => $account->name,
            'runner_url' => null,
            'runner_status' => RunnerStatus::NotDeployed,
            'runner_error' => null,
        ]);
    }
}
