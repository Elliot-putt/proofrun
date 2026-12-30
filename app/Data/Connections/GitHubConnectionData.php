<?php

namespace App\Data\Connections;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class GitHubConnectionData extends Data
{
    /** @param GitHubAccountData[] $accounts */
    public function __construct(
        public bool $configured,
        public array $accounts,
        public ?string $installUrl,
        public bool $canDisconnect,
    ) {
    }
}
