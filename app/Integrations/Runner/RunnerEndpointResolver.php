<?php

namespace App\Integrations\Runner;

use App\Enums\RunnerStatus;
use App\Models\User;
use Illuminate\Support\Str;

class RunnerEndpointResolver
{
    public function for(User $user): ?RunnerEndpoint
    {
        return $this->usesLocalRunner() ? $this->local($user) : $this->deployed($user);
    }

    public function usesLocalRunner(): bool
    {
        return config('proofrun.runner.driver') === 'local';
    }

    public function trusts(string $url): bool
    {
        $host = Str::lower((string) parse_url($url, PHP_URL_HOST));

        return parse_url($url, PHP_URL_SCHEME) === 'https'
            && collect(config('proofrun.runner.hosts'))
                ->contains(fn (string $allowed) => $host === $allowed || Str::endsWith($host, ".{$allowed}"));
    }

    private function local(User $user): ?RunnerEndpoint
    {
        $secret = config('proofrun.runner.secret');

        if (blank($secret) || ! (app()->environment('local', 'testing') || $user->isAdministrator())) {
            return null;
        }

        return new RunnerEndpoint(config('proofrun.runner.url'), $secret);
    }

    private function deployed(User $user): ?RunnerEndpoint
    {
        $connection = $user->cloudConnection;

        if ($connection?->runner_status !== RunnerStatus::Ready || ! $this->trusts((string) $connection->runner_url)) {
            return null;
        }

        return new RunnerEndpoint($connection->runner_url, $connection->runner_secret);
    }
}
