<?php

namespace App\Services\Cloudflare;

use App\Models\CloudConnection;
use Laravel\Socialite\Facades\Socialite;
use RuntimeException;
use Throwable;

class CloudflareTokens
{
    private const MINIMUM_SECONDS = 1200;

    public function freshAccessToken(CloudConnection $connection): string
    {
        if ($connection->auth_type !== 'oauth' || $connection->expires_at === null || $connection->expires_at->gt(now()->addSeconds(self::MINIMUM_SECONDS))) {
            return $connection->access_token;
        }

        if ($connection->refresh_token === null) {
            throw new RuntimeException('Your Cloudflare sign-in expired. Connect Cloudflare again.');
        }

        try {
            $token = Socialite::driver('cloudflare')->refreshToken($connection->refresh_token);
        } catch (Throwable $exception) {
            report($exception);

            throw new RuntimeException('Cloudflare would not renew your sign-in. Connect Cloudflare again.');
        }

        $connection->update([
            'access_token' => $token->token,
            'refresh_token' => $token->refreshToken ?: $connection->refresh_token,
            'expires_at' => now()->addSeconds($token->expiresIn),
        ]);

        return $token->token;
    }
}
