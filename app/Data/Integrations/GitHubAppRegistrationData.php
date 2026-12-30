<?php

namespace App\Data\Integrations;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\Hidden;

#[Hidden]
class GitHubAppRegistrationData extends Data
{
    public function __construct(
        public int $appId,
        public string $slug,
        public string $clientId,
        public string $clientSecret,
        public string $privateKey,
        public ?string $webhookSecret,
    ) {
    }

    /** @param array<string, mixed> $app */
    public static function fromGitHub(array $app): self
    {
        return new self(
            appId: (int) data_get($app, 'id'),
            slug: (string) data_get($app, 'slug'),
            clientId: (string) data_get($app, 'client_id'),
            clientSecret: (string) data_get($app, 'client_secret'),
            privateKey: (string) data_get($app, 'pem'),
            webhookSecret: data_get($app, 'webhook_secret'),
        );
    }
}
