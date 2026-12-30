<?php

namespace App\Data\Costs;

use App\Models\AiCharge;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class CostData extends Data
{
    public function __construct(
        public ?float $pounds,
        public int $sessions,
        public int $unknown,
    ) {
    }

    public static function fromCharge(AiCharge $charge): self
    {
        return new self(pounds: $charge->pounds(), sessions: 1, unknown: $charge->cost_usd === null ? 1 : 0);
    }
}
