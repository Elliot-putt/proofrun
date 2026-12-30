<?php

namespace App\Data\Integrations;

use Illuminate\Support\Collection;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\Hidden;

/**
 * One model request. Input excludes cached tokens and output excludes reasoning tokens.
 */
#[Hidden]
class TokenUsageData extends Data
{
    private const MAX_STEPS = 5000;

    private const MAX_TOKENS = 100_000_000;

    private const MAX_COST = 1000;

    public function __construct(
        public int $input = 0,
        public int $output = 0,
        public int $reasoning = 0,
        public int $cacheRead = 0,
        public int $cacheWrite = 0,
        public float $cost = 0,
    ) {
    }

    /**
     * The runner is not trusted, so every number is bounded.
     *
     * @return list<self>
     */
    public static function listFromRunner(mixed $steps): array
    {
        return Collection::wrap($steps)
            ->filter(fn (mixed $step) => is_array($step))
            ->take(self::MAX_STEPS)
            ->map(fn (array $step) => new self(
                input: self::count($step, 'input'),
                output: self::count($step, 'output'),
                reasoning: self::count($step, 'reasoning'),
                cacheRead: self::count($step, 'cacheRead'),
                cacheWrite: self::count($step, 'cacheWrite'),
                cost: is_numeric($cost = data_get($step, 'cost')) ? (float) max(0, min(self::MAX_COST, $cost)) : 0,
            ))
            ->values()
            ->all();
    }

    public function promptTokens(): int
    {
        return $this->input + $this->cacheRead + $this->cacheWrite;
    }

    public function totalTokens(): int
    {
        return $this->promptTokens() + $this->output + $this->reasoning;
    }

    /** @param array<string, mixed> $step */
    private static function count(array $step, string $key): int
    {
        $value = data_get($step, $key);

        return is_numeric($value) ? (int) max(0, min(self::MAX_TOKENS, $value)) : 0;
    }
}
