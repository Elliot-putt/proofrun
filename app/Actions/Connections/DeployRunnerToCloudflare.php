<?php

namespace App\Actions\Connections;

use App\Enums\RunnerStatus;
use App\Exceptions\ConnectionFailed;
use App\Integrations\Cloudflare\CloudflareTokens;
use App\Integrations\Runner\RunnerEndpointResolver;
use App\Models\CloudConnection;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

readonly class DeployRunnerToCloudflare
{
    private const PROCESS_TIMEOUT = 840;

    private const ERROR_LENGTH = 1500;

    public function __construct(
        private CloudflareTokens $tokens,
        private RunnerEndpointResolver $endpoints,
    ) {
    }

    public function handle(CloudConnection $connection): void
    {
        $secret = $connection->runner_secret ?: Str::random(48);
        $token = $this->tokens->freshAccessToken($connection);

        $result = Process::path(base_path('runner'))
            ->timeout(self::PROCESS_TIMEOUT)
            ->env([
                'CLOUDFLARE_API_TOKEN' => $token,
                'CLOUDFLARE_ACCOUNT_ID' => $connection->account_id,
                'RUNNER_SECRET' => $secret,
                'RUNNER_IMAGE' => (string) config('proofrun.runner.image'),
            ])
            ->run(['./deploy.sh']);

        $url = Str::of($result->output())->trim()->afterLast("\n")->trim()->value();

        if ($result->failed() || ! $this->endpoints->trusts($url)) {
            throw new ConnectionFailed(
                Str::of($result->errorOutput() ?: $result->output())
                    ->replace([$secret, $token], '[hidden]')
                    ->substr(-self::ERROR_LENGTH)
                    ->value()
            );
        }

        $connection->update([
            'runner_url' => $url,
            'runner_secret' => $secret,
            'runner_status' => RunnerStatus::Ready,
            'runner_error' => null,
            'deployed_at' => now(),
        ]);
    }
}
