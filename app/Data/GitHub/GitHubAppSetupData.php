<?php

namespace App\Data\GitHub;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class GitHubAppSetupData extends Data
{
    public function __construct(
        public string $manifest,
        public string $action,
        public bool $webhooks,
    ) {
    }
}
