<?php

namespace App\Integrations\Cloudflare;

use App\Contracts\CloudflareApi;
use App\Data\Integrations\CloudflareAccountData;
use App\Exceptions\ConnectionFailed;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;

class HttpCloudflareApi implements CloudflareApi
{
    private const ACCOUNTS = 'https://api.cloudflare.com/client/v4/accounts';

    public function accounts(string $token): Collection
    {
        $response = Http::withToken($token)->acceptJson()->timeout(20)->get(self::ACCOUNTS, ['per_page' => 50]);

        if ($response->failed()) {
            throw new ConnectionFailed('Cloudflare did not accept that sign-in. Check the token and try again.');
        }

        return collect($response->json('result'))
            ->map(fn (array $account) => new CloudflareAccountData($account['id'], $account['name']));
    }
}
