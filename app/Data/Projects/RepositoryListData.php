<?php

namespace App\Data\Projects;

use App\Data\Integrations\RepositoryData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class RepositoryListData extends Data
{
    /** @param RepositoryData[] $items */
    public function __construct(
        public array $items,
        public ?string $error,
    ) {
    }
}
