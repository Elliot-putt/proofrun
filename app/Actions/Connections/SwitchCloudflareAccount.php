<?php

namespace App\Actions\Connections;

use App\Enums\RunnerStatus;
use App\Models\CloudConnection;
use Illuminate\Validation\ValidationException;

readonly class SwitchCloudflareAccount
{
    public function __construct(private ListCloudflareAccounts $accounts)
    {
    }

    public function handle(CloudConnection $connection, string $accountId): CloudConnection
    {
        $account = $this->accounts->handle($connection)->firstWhere('id', $accountId)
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
