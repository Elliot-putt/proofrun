<?php

namespace App\Data\Dashboard;

use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class MetricsData extends Data
{
    /** @param ReasonData[] $reasons */
    public function __construct(
        public ?int $median,
        public ?int $p95,
        public int $runs,
        public ?int $passRate,
        public array $reasons,
    ) {
    }
}
