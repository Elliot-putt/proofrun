<?php

namespace App\Data\Runs;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class RunStepData extends Data
{
    public function __construct(
        public string $title,
        public string $status,
        public string $detail,
        public ?string $screenshot,
    ) {
    }

    /** @param array<string, mixed> $step */
    public static function fromSnapshot(array $step): self
    {
        return new self(
            title: (string) data_get($step, 'title'),
            status: (string) data_get($step, 'status'),
            detail: (string) data_get($step, 'detail'),
            screenshot: data_get($step, 'screenshot'),
        );
    }
}
