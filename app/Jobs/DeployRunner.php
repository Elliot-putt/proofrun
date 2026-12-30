<?php

namespace App\Jobs;

use App\Actions\Connections\DeployRunnerToCloudflare;
use App\Models\CloudConnection;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Attributes\Timeout;
use Illuminate\Queue\Attributes\Tries;
use Illuminate\Queue\Attributes\UniqueFor;
use Throwable;

#[Tries(1)]
#[Timeout(900)]
#[UniqueFor(1000)]
class DeployRunner implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public function __construct(public readonly CloudConnection $cloudConnection)
    {
    }

    public function uniqueId(): string
    {
        return (string) $this->cloudConnection->user_id;
    }

    public function handle(DeployRunnerToCloudflare $deploy): void
    {
        $deploy->handle($this->cloudConnection);
    }

    public function failed(?Throwable $exception): void
    {
        $this->cloudConnection->markDeploymentFailed($exception?->getMessage());
    }
}
