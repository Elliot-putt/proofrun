<?php

namespace App\Jobs;

use App\Models\CloudConnection;
use App\Services\Cloudflare\CloudflareTokens;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

class DeployRunner implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 900;

    public int $uniqueFor = 1000;

    public function __construct(public readonly CloudConnection $connection)
    {
    }

    public function uniqueId(): string
    {
        return (string) $this->connection->user_id;
    }

    public function handle(CloudflareTokens $tokens): void
    {
        $connection = $this->connection;
        $secret = $connection->runner_secret ?: Str::random(48);

        $result = Process::path(base_path('runner'))
            ->timeout(840)
            ->env([
                'CLOUDFLARE_API_TOKEN' => $tokens->freshAccessToken($connection),
                'CLOUDFLARE_ACCOUNT_ID' => $connection->account_id,
                'RUNNER_SECRET' => $secret,
                'RUNNER_IMAGE' => (string) config('proofrun.runner.image'),
            ])
            ->run(['./deploy.sh']);

        $url = trim(Str::afterLast(trim($result->output()), "\n"));

        if ($result->failed() || ! str_starts_with($url, 'https://')) {
            throw new RuntimeException(mb_substr(str_replace($secret, '[hidden]', $result->errorOutput() ?: $result->output()), -1500));
        }

        $connection->update([
            'runner_url' => $url,
            'runner_secret' => $secret,
            'runner_status' => 'ready',
            'runner_error' => null,
            'deployed_at' => now(),
        ]);
    }

    public function failed(?Throwable $exception): void
    {
        $this->connection->update(['runner_status' => 'failed', 'runner_error' => $exception?->getMessage()]);
    }
}
