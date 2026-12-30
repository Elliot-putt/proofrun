<?php

namespace App\Data\Integrations;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class CloudflareAccountData extends Data
{
    public function __construct(
        public string $id,
        public string $name,
    ) {
    }
}
