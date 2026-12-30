<?php

namespace App\Data\Runs;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ScreenshotData extends Data
{
    public function __construct(
        public string $name,
        public string $url,
    ) {
    }
}
