<?php

namespace App\Data\Runs;

use App\Enums\FixStatus;
use App\Models\FixAttempt;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class FixData extends Data
{
    /** @param string[] $files */
    public function __construct(
        public FixStatus $status,
        public ?string $summary,
        public ?string $error,
        public ?string $pullRequestUrl,
        public array $files,
    ) {
    }

    public static function fromModel(FixAttempt $attempt): self
    {
        return new self(
            status: $attempt->status,
            summary: $attempt->summary,
            error: $attempt->error,
            pullRequestUrl: $attempt->pull_request_url,
            files: array_column($attempt->changes ?? [], 'path'),
        );
    }
}
