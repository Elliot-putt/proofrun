<?php

namespace App\Data\Integrations;

use Spatie\LaravelData\Attributes\MapOutputName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[MapOutputName(SnakeCaseMapper::class)]
class RepositoryData extends Data
{
    public function __construct(
        public string $fullName,
        public string $defaultBranch,
        public int $installationId,
        public bool $private,
    ) {
    }
}
