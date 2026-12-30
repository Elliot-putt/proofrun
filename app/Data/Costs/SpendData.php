<?php

namespace App\Data\Costs;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class SpendData extends Data
{
    public function __construct(
        public CostData $week,
        public CostData $allTime,
    ) {
    }
}
