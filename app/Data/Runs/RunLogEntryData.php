<?php

namespace App\Data\Runs;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class RunLogEntryData extends Data
{
    public function __construct(
        public string $at,
        public string $type,
        public string $text,
    ) {
    }

    /** @param array<string, mixed> $entry */
    public static function fromSnapshot(array $entry): self
    {
        return new self(
            at: (string) data_get($entry, 'at'),
            type: (string) data_get($entry, 'type'),
            text: (string) data_get($entry, 'text'),
        );
    }
}
