<?php

namespace App\Actions\Connections;

use App\Contracts\CloudflareApi;
use App\Data\Integrations\CloudflareAccountData;
use App\Enums\CloudAuthType;
use App\Models\CloudConnection;
use App\Models\User;
use Illuminate\Validation\ValidationException;

readonly class ConnectCloudflareWithToken
{
    public function __construct(
        private CloudflareApi $cloudflare,
        private ConnectCloudflare $connect,
    ) {
    }

    public function handle(User $user, string $token, ?string $accountId): CloudConnection
    {
        $accounts = $this->cloudflare->accounts($token);

        $account = $accountId
            ? $accounts->firstWhere('id', $accountId) ?? new CloudflareAccountData($accountId, $accountId)
            : $accounts->first();

        if ($account === null) {
            throw ValidationException::withMessages([
                'api_token' => 'Cloudflare did not list any accounts for that token. Check it, or add the account ID.',
            ]);
        }

        return $this->connect->handle($user, CloudAuthType::Token, $account, $token);
    }
}
