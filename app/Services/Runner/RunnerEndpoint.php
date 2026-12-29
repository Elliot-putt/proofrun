<?php

namespace App\Services\Runner;

use App\Models\User;

class RunnerEndpoint
{
    public function __construct(public readonly string $url, public readonly string $secret)
    {
    }

    public static function for(User $user): ?self
    {
        if (config('proofrun.runner.driver') === 'local') {
            $secret = config('proofrun.runner.secret');

            return $secret ? new self(config('proofrun.runner.url'), $secret) : null;
        }

        $connection = $user->cloudConnection;

        return $connection?->runner_status === 'ready'
            ? new self($connection->runner_url, $connection->runner_secret)
            : null;
    }
}
