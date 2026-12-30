<?php

namespace App\Integrations\Slack;

use App\Contracts\SlackApi;
use App\Exceptions\ConnectionFailed;
use Illuminate\Support\Facades\Http;

class HttpSlackApi implements SlackApi
{
    private const MAXIMUM_PAGES = 5;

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
        return $this->list($token, 'public_channel,private_channel') ?? $this->list($token, 'public_channel') ?? [];
    }

    /** @return list<string>|null null when the token may not list these kinds of channel */
    private function list(string $token, string $types): ?array
    {
        $names = collect();
        $cursor = null;

        for ($page = 0; $page < self::MAXIMUM_PAGES; $page++) {
            $response = $this->call($token, 'conversations.list', array_filter(['exclude_archived' => 'true', 'limit' => 1000, 'types' => $types, 'cursor' => $cursor]));

            if (! ($response['ok'] ?? false)) {
                return null;
            }

            $names = $names->merge(collect($response['channels'] ?? [])->pluck('name'));
            $cursor = data_get($response, 'response_metadata.next_cursor');

            if (blank($cursor)) {
                break;
            }
        }

        return $names->sort()->values()->all();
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
