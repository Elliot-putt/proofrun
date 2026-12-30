<?php

namespace App\Services\Ai;

use App\Data\Integrations\TokenUsageData;
use Illuminate\Support\Collection;

class ModelPricing
{
    /**
     * Null means the cost is unknown, which is not the same as free.
     *
     * @param  list<TokenUsageData>  $steps
     */
    public function usd(string $model, array $steps): ?float
    {
        $steps = Collection::make($steps);
        $price = $this->price($model);

        if ($price !== null && $steps->sum(fn (TokenUsageData $step) => $step->totalTokens()) > 0) {
            return $steps->sum(fn (TokenUsageData $step) => $this->priceStep($price, $step));
        }

        $reported = $steps->sum(fn (TokenUsageData $step) => $step->cost);

        return $reported > 0 ? $reported : null;
    }

    /** @return array<string, mixed>|null */
    private function price(string $model): ?array
    {
        $prices = config('proofrun.costs.prices');

        return $prices[$model] ?? $prices[preg_replace('/-\d{8}$/', '', $model)] ?? null;
    }

    /** @param array<string, mixed> $price */
    private function priceStep(array $price, TokenUsageData $step): float
    {
        if (isset($price['long']) && $step->promptTokens() > $price['long']['above']) {
            $price = $price['long'];
        }

        return ($step->input * $price['input']
            + ($step->output + $step->reasoning) * $price['output']
            + $step->cacheRead * $price['cache_read']
            + $step->cacheWrite * $price['cache_write']) / 1_000_000;
    }
}
