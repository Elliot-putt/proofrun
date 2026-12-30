<?php

namespace App\Data\Integrations;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\Hidden;

#[Hidden]
class PullRequestFileData extends Data
{
    public function __construct(
        public string $filename,
        public string $status,
        public ?string $patch,
    ) {
    }

    /** @param array<string, mixed> $file */
    public static function fromGitHub(array $file): self
    {
        return new self(
            filename: (string) data_get($file, 'filename'),
            status: (string) data_get($file, 'status', 'modified'),
            patch: data_get($file, 'patch'),
        );
    }
}
