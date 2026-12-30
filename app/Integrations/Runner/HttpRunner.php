<?php

namespace App\Integrations\Runner;

use App\Contracts\Runner;
use App\Data\Integrations\FixJobData;
use App\Data\Integrations\FixStateData;
use App\Data\Integrations\RunnerJobData;
use App\Data\Integrations\RunnerStateData;
use App\Data\Integrations\TranscriptEventData;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class HttpRunner implements Runner
{
    public function start(RunnerEndpoint $endpoint, string $id, RunnerJobData $job): void
    {
        $response = $this->http($endpoint)->timeout(120)->post("/runs/{$id}", [
            ...$job->toArray(),
            'env' => (object) $job->env,
            'secrets' => (object) $job->secrets,
        ]);

        if ($response->status() !== 409) {
            $response->throw();
        }
    }

    public function startFix(RunnerEndpoint $endpoint, string $id, FixJobData $job): void
    {
        $response = $this->http($endpoint)->timeout(120)->post("/runs/{$id}", [...$job->toArray(), 'env' => (object) $job->env]);

        if ($response->status() !== 409) {
            $response->throw();
        }
    }

    public function fixStatus(RunnerEndpoint $endpoint, string $id): ?FixStateData
    {
        $response = $this->http($endpoint)->get("/runs/{$id}");

        return $response->notFound() ? null : FixStateData::fromRunner((array) $response->throw()->json());
    }

    public function status(RunnerEndpoint $endpoint, string $id): ?RunnerStateData
    {
        $response = $this->http($endpoint)->get("/runs/{$id}");

        return $response->notFound() ? null : RunnerStateData::fromRunner((array) $response->throw()->json());
    }

    public function transcript(RunnerEndpoint $endpoint, string $id, int $after): Collection
    {
        $response = $this->http($endpoint)->get("/runs/{$id}/transcript", ['after' => $after]);

        return collect($response->successful() ? $response->json('events') : [])
            ->filter(fn (mixed $event) => is_array($event) && is_numeric(data_get($event, 'seq')) && is_string(data_get($event, 'at')))
            ->take(config('proofrun.limits.transcript_batch'))
            ->map(fn (array $event) => TranscriptEventData::fromRunner($event))
            ->values();
    }

    public function screenshot(RunnerEndpoint $endpoint, string $id, string $name): ?string
    {
        $response = $this->http($endpoint)->get("/runs/{$id}/screenshots/".rawurlencode($name));

        return $response->successful() ? $response->body() : null;
    }

    public function forget(RunnerEndpoint $endpoint, string $id): void
    {
        rescue(fn () => $this->http($endpoint)->delete("/runs/{$id}"));
    }

    private function http(RunnerEndpoint $endpoint): PendingRequest
    {
        return Http::baseUrl(rtrim($endpoint->url, '/'))
            ->withToken($endpoint->secret)
            ->acceptJson()
            ->withoutRedirecting()
            ->timeout(30);
    }
}
