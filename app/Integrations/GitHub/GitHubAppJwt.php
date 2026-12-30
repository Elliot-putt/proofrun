<?php

namespace App\Integrations\GitHub;

use App\Exceptions\ConnectionFailed;
use App\Models\GitHubApp;

class GitHubAppJwt
{
    public function for(GitHubApp $app): string
    {
        $payload = $this->encode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']))
            .'.'.$this->encode(json_encode([
                'iat' => now()->subMinute()->timestamp,
                'exp' => now()->addMinutes(9)->timestamp,
                'iss' => (string) $app->app_id,
            ]));

        if (! openssl_sign($payload, $signature, $app->private_key, OPENSSL_ALGO_SHA256)) {
            throw new ConnectionFailed('The GitHub App private key could not sign a request.');
        }

        return $payload.'.'.$this->encode($signature);
    }

    private function encode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
