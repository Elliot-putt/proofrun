<?php

namespace App\Data\Integrations;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\Hidden;

#[Hidden]
class RunnerJobData extends Data
{
    /**
     * @param  array<string, string>  $env
     * @param  list<string>  $allowedHosts
     * @param  array<string, string>  $secrets
     */
    public function __construct(
        public string $model,
        public array $env,
        public string $systemPrompt,
        public string $prompt,
        public array $allowedHosts,
        public array $secrets,
        public string $startUrl,
        public int $timeoutSeconds,
    ) {
    }
}
