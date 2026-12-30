<?php

namespace App\Data\Integrations;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\Hidden;

#[Hidden]
class FixJobData extends Data
{
    /** @param array<string, string> $env */
    public function __construct(
        public string $model,
        public array $env,
        public string $systemPrompt,
        public string $prompt,
        public string $archiveUrl,
        public string $archiveToken,
        public int $timeoutSeconds,
        public string $kind = 'fix',
    ) {
    }
}
