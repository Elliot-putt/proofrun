<?php

namespace App\Actions\Connections;

use App\Contracts\CloudflareApi;
use App\Enums\RunnerStatus;
use App\Exceptions\ConnectionFailed;
use App\Integrations\Cloudflare\CloudflareTokens;
use App\Models\CloudConnection;
use Illuminate\Validation\ValidationException;
use Throwable;

readonly class SwitchCloudflareAccount
{
    public function __construct(private CloudflareApi $cloudflare, private CloudflareTokens $tokens)
    {
    }

    public function handle(CloudConnection $connection, string $accountId): CloudConnection
    {
        try {
            $accounts = $this->cloudflare->accounts($this->tokens->freshAccessToken($connection));
        } catch (Throwable $exception) {
            report($exception);

            throw new ConnectionFailed('Cloudflare did not answer. Try again.');
        }

        $account = $accounts->firstWhere('id', $accountId)
            ?? throw ValidationException::withMessages(['account_id' => 'That account is not available to your Cloudflare sign-in.']);

        $connection->update([
            'account_id' => $account->id,
            'account_name' => $account->name,
            'runner_url' => null,
            'runner_status' => RunnerStatus::NotDeployed,
        ]);

        return $connection;
    }
}
