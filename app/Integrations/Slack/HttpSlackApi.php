<?php

namespace App\Integrations\Slack;

use App\Contracts\SlackApi;
use App\Exceptions\ConnectionFailed;
use Illuminate\Support\Facades\Http;

class HttpSlackApi implements SlackApi
{
    public function workspace(string $token): string
    {
        $response = $this->call($token, 'auth.test');

        if (! ($response['ok'] ?? false)) {
            throw new ConnectionFailed('Slack did not accept that token.');
        }

        return (string) $response['team'];
    }

    public function channels(string $token): array
    {
        $response = $this->call($token, 'conversations.list', ['exclude_archived' => 'true', 'limit' => 1000, 'types' => 'public_channel']);

        return collect($response['channels'] ?? [])->pluck('name')->sort()->values()->all();
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed>
     */
    private function call(string $token, string $method, array $query = []): array
    {
        return (array) Http::withToken($token)->acceptJson()->timeout(20)->get("https://slack.com/api/{$method}", $query)->throw()->json();
    }
}
