<?php

namespace App\Services\Runner;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

class RunnerClient
{
    /** @param array<string, mixed> $job */
    public function start(RunnerEndpoint $endpoint, string $id, array $job): void
    {
        $response = $this->http($endpoint)->timeout(120)->post("/runs/{$id}", $job);

        if ($response->status() !== 409) {
            $response->throw();
        }
    }

    /** @return array<string, mixed>|null */
    public function status(RunnerEndpoint $endpoint, string $id): ?array
    {
        $response = $this->http($endpoint)->get("/runs/{$id}");

        return $response->status() === 404 ? null : $response->throw()->json();
    }

    /** @return list<array<string, mixed>> */
    public function transcript(RunnerEndpoint $endpoint, string $id, int $after): array
    {
        $response = $this->http($endpoint)->get("/runs/{$id}/transcript", ['after' => $after]);

        return $response->successful() ? $response->json('events', []) : [];
    }

    public function screenshot(RunnerEndpoint $endpoint, string $id, string $name): ?string
    {
        $response = $this->http($endpoint)->get("/runs/{$id}/screenshots/".rawurlencode($name));

        return $response->successful() ? $response->body() : null;
    }

    public function delete(RunnerEndpoint $endpoint, string $id): void
    {
        $this->http($endpoint)->delete("/runs/{$id}");
    }

    private function http(RunnerEndpoint $endpoint): PendingRequest
    {
        return Http::baseUrl(rtrim($endpoint->url, '/'))->withToken($endpoint->secret)->acceptJson()->timeout(30);
    }
}
