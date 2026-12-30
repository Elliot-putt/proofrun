<?php

namespace App\Actions\Costs;

use App\Data\Integrations\TokenUsageData;
use App\Models\AiCharge;
use App\Services\Ai\ModelPricing;
use Illuminate\Support\Collection;

readonly class RecordUsage
{
    public function __construct(private ModelPricing $pricing)
    {
    }

    /** @param list<TokenUsageData> $steps Every step of the session so far, not only the new ones. */
    public function handle(?AiCharge $charge, array $steps): void
    {
        if ($charge === null || $steps === []) {
            return;
        }

        $totals = Collection::make($steps);

        $charge->update([
            'input_tokens' => $totals->sum('input'),
            'output_tokens' => $totals->sum('output'),
            'reasoning_tokens' => $totals->sum('reasoning'),
            'cache_read_tokens' => $totals->sum('cacheRead'),
            'cache_write_tokens' => $totals->sum('cacheWrite'),
            'cost_usd' => $this->pricing->usd($charge->model, $steps),
        ]);
    }
}
