<?php

namespace App\Data\Projects;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ReadinessCheckData extends Data
{
    public function __construct(
        public string $key,
        public string $label,
        public string $detail,
        public bool $required,
        public bool $done,
    ) {
    }
}
