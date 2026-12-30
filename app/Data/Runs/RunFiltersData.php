<?php

namespace App\Data\Runs;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class RunFiltersData extends Data
{
    public function __construct(
        public ?string $status = null,
        public ?string $on = null,
        public ?string $since = null,
        public ?string $hour = null,
        public ?string $project = null,
        public ?string $q = null,
        public ?bool $pr = null,
    ) {
    }

    public function column(): string
    {
        return ($this->on ?? 'created').'_at';
    }

    public function sinceTime(): ?CarbonImmutable
    {
        return match ($this->since) {
            '24h' => CarbonImmutable::now()->subDay(),
            '7d' => CarbonImmutable::now()->subWeek(),
            '30d' => CarbonImmutable::now()->subDays(30),
            default => null,
        };
    }
}
