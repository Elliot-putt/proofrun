<?php

namespace App\Data\Dashboard;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class ReasonData extends Data
{
    public function __construct(
        public string $reason,
        public int $count,
    ) {
    }
}
