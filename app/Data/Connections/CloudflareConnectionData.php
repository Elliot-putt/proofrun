<?php

namespace App\Data\Connections;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class CloudflareConnectionData extends Data
{
    public function __construct(
        public bool $oauthAvailable,
        public bool $localRunner,
        public ?CloudConnectionData $connection,
    ) {
    }
}
