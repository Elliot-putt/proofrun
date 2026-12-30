<?php

namespace App\Actions\Connections;

use App\Enums\RunnerStatus;
use App\Jobs\DeployRunner;
use App\Models\CloudConnection;

readonly class RequestRunnerDeployment
{
    public function handle(CloudConnection $connection): void
    {
        if ($connection->isDeploying()) {
            return;
        }

        $connection->update(['runner_status' => RunnerStatus::Deploying, 'runner_error' => null]);

        DeployRunner::dispatch($connection);
    }
}
