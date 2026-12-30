<?php

namespace App\Actions\Connections;

use App\Contracts\CloudflareApi;
use App\Enums\CloudAuthType;
use App\Exceptions\ConnectionFailed;
use App\Models\CloudConnection;
use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Socialite\Facades\Socialite;
use Throwable;

readonly class ConnectCloudflareWithOAuth
{
    public function __construct(
        private CloudflareApi $cloudflare,
        private ConnectCloudflare $connect,
    ) {
    }

    public function handle(User $user, ?string $refusal): CloudConnection
    {
        if (filled($refusal)) {
            throw new ConnectionFailed('Cloudflare refused the sign-in: '.Str::limit($refusal, 300));
        }

        try {
            $cloudflare = Socialite::driver('cloudflare')->user();
        } catch (Throwable $exception) {
            report($exception);

            throw new ConnectionFailed('Cloudflare sign-in did not complete. Try again.');
        }

        $account = $this->cloudflare->accounts($cloudflare->token)->first()
            ?? throw new ConnectionFailed('That Cloudflare sign-in has no accounts it can use.');

        return $this->connect->handle(
            $user,
            CloudAuthType::OAuth,
            $account,
            $cloudflare->token,
            $cloudflare->refreshToken,
            $cloudflare->expiresIn ? now()->addSeconds($cloudflare->expiresIn) : null,
        );
    }
}
