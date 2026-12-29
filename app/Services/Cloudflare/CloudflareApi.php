<?php

namespace App\Services\Cloudflare;

use Illuminate\Support\Facades\Http;

class CloudflareApi
{
    /** @return list<array{id: string, name: string}> */
    public function accounts(string $token): array
    {
        $response = Http::withToken($token)->acceptJson()->timeout(20)
            ->get('https://api.cloudflare.com/client/v4/accounts', ['per_page' => 50]);

        if (! $response->successful()) {
            return [];
        }

        return collect($response->json('result', []))
            ->map(fn (array $account) => ['id' => $account['id'], 'name' => $account['name']])
            ->all();
    }
}
